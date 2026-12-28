<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Http\Controllers\Concerns\UsesBackendPanel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Admin\Document\UpdateDocumentNameRequest;
use App\Http\Requests\Backend\Admin\Property\AssignTenancyRequest;
use App\Http\Requests\Backend\Admin\Property\EndTenancyRequest;
use App\Http\Requests\Backend\Admin\Property\StorePropertyDocumentsRequest;
use App\Http\Requests\Backend\Admin\Property\StorePropertyImagesRequest;
use App\Http\Requests\Backend\Admin\Property\StorePropertyRequest;
use App\Http\Requests\Backend\Admin\Property\UpdatePropertyRequest;
use App\Models\Document;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\Tenant;
use App\Repositories\Contracts\PropertyRepositoryInterface;
use App\Repositories\Contracts\PropertyTypeRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\Admin\DocumentService;
use App\Services\Admin\OneTimeFormTokenService;
use App\Services\Admin\PropertyDraftUploadService;
use App\Services\Admin\PropertyService;
use App\Services\Admin\TenancyService;
use App\Services\Admin\TenantOnboardingService;
use App\Services\Maintenance\MaintenanceJobService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PropertyController extends Controller
{
    use UsesBackendPanel;

    public function __construct(
        private readonly PropertyService $propertyService,
        private readonly TenancyService $tenancyService,
        private readonly TenantOnboardingService $onboardingService,
        private readonly DocumentService $documentService,
        private readonly PropertyRepositoryInterface $propertyRepository,
        private readonly PropertyTypeRepositoryInterface $propertyTypeRepository,
        private readonly TenantRepositoryInterface $tenantRepository,
        private readonly StaffRepositoryInterface $staffRepository,
        private readonly MaintenanceJobService $maintenance,
        private readonly PropertyDraftUploadService $draftUploads,
        private readonly OneTimeFormTokenService $formTokens,
    ) {}

    public function index(Request $request): View
    {
        $filterColumns = [
            'name' => 'Name',
            'postcode' => 'Postcode',
            'city' => 'City / town',
        ];

        $propertyTypes = $this->propertyTypeRepository->listActive();
        $properties = $this->propertyRepository->paginateFiltered(
            $request->string('column')->toString() ?: null,
            $request->string('search')->trim()->toString() ?: null,
            $request->string('occupancy')->toString() ?: null,
            $request->integer('property_type_id') ?: null,
        );

        return view('backend::admin.properties.index', compact('properties', 'filterColumns', 'propertyTypes'));
    }

    public function create(): View
    {
        $propertyTypes = $this->propertyTypeRepository->listActive();
        $formToken = old('form_token') ?: $this->formTokens->issue('property_create');
        $draftToken = old('draft_token') ?: (string) Str::uuid();
        $draftFiles = $this->draftUploads->get($draftToken);

        return view('backend::admin.properties.create', compact(
            'propertyTypes',
            'formToken',
            'draftToken',
            'draftFiles',
        ));
    }

    public function show(Property $property): View
    {
        $property->load([
            'propertyType',
            'coverImage',
            'images',
            'documents',
            'rooms.currentTenancy.tenant',
            'rooms.currentTenancy.supportStaff',
            'rooms.pendingOnboarding.tenant',
            'currentTenancy.tenant',
            'currentTenancy.supportStaff',
            'pendingOnboarding.tenant',
            'tenancies.tenant',
            'tenancies.room',
        ]);

        $maintenanceJobs = $this->maintenance->forProperty($property);
        $outstandingMaintenance = $this->maintenance->countOutstandingForProperty($property);

        return view('backend::admin.properties.show', compact('property', 'maintenanceJobs', 'outstandingMaintenance'));
    }

    public function store(StorePropertyRequest $request): RedirectResponse
    {
        $formToken = (string) $request->validated('form_token');

        if (! $this->formTokens->consume('property_create', $formToken)) {
            return redirect()
                ->route($this->panelRouteName('properties.index'))
                ->with('info', 'This property was already submitted. Use Add Property if you need to create another.');
        }

        try {
            $this->propertyService->store($request->validated());
        } catch (\Throwable $exception) {
            $this->formTokens->restore('property_create', $formToken);
            throw $exception;
        }

        return redirect()
            ->route($this->panelRouteName('properties.index'))
            ->with('success', 'Property created successfully.');
    }

    public function showDraftFile(string $token, string $type, string $id): BinaryFileResponse
    {
        abort_unless(in_array($type, ['images', 'documents'], true), 404);

        $meta = $this->draftUploads->findMeta($token, $type, $id);
        $path = $this->draftUploads->absolutePath($token, $type, $id);

        abort_unless($meta !== null && $path !== null, 404);

        return response()->file($path, [
            'Content-Type' => $meta['mime_type'] ?? 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.addslashes($meta['original_name'] ?? basename($path)).'"',
        ]);
    }

    public function edit(Property $property): View
    {
        $property->load([
            'propertyType',
            'images',
            'documents',
            'rooms.currentTenancy.tenant',
            'rooms.currentTenancy.supportStaff',
            'rooms.pendingOnboarding.tenant',
            'currentTenancy.tenant',
            'currentTenancy.supportStaff',
            'pendingOnboarding.tenant',
            'tenancies.tenant',
            'tenancies.room',
        ]);

        $propertyTypes = $this->propertyTypeRepository->listForPropertyForm($property->property_type_id);
        $assignableTenants = $this->tenantRepository->listAssignable();
        $maintenanceJobs = $this->maintenance->forProperty($property);
        $outstandingMaintenance = $this->maintenance->countOutstandingForProperty($property);
        $supportStaff = $this->staffRepository->listActive();

        return view('backend::admin.properties.edit', compact(
            'property',
            'propertyTypes',
            'assignableTenants',
            'maintenanceJobs',
            'outstandingMaintenance',
            'supportStaff',
        ));
    }

    public function update(UpdatePropertyRequest $request, Property $property): RedirectResponse
    {
        $this->propertyService->update($property, $request->validated());

        return redirect()
            ->route($this->panelRouteName('properties.edit'), ['property' => $property, 'tab' => 'overview'])
            ->with('success', 'Property updated successfully.');
    }

    public function destroy(Property $property): RedirectResponse
    {
        try {
            $this->propertyService->delete($property);
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->validator->errors()->first());
        }

        return redirect()
            ->route($this->panelRouteName('properties.index'))
            ->with('success', 'Property deleted successfully.');
    }

    public function destroyImage(Property $property, PropertyImage $propertyImage): RedirectResponse
    {
        abort_unless($propertyImage->property_id === $property->id, 404);

        $this->propertyService->deleteImage($property, $propertyImage);

        return redirect()
            ->route($this->panelRouteName('properties.edit'), ['property' => $property, 'tab' => 'images'])
            ->with('success', 'Image removed.');
    }

    public function storeImages(StorePropertyImagesRequest $request, Property $property): RedirectResponse
    {
        $this->propertyService->addImages($property, $request->validated('images') ?? []);

        return redirect()
            ->route($this->panelRouteName('properties.edit'), ['property' => $property, 'tab' => 'images'])
            ->with('success', 'Images uploaded successfully.');
    }

    public function storeDocuments(StorePropertyDocumentsRequest $request, Property $property): RedirectResponse
    {
        $this->propertyService->storeDocuments(
            $property,
            $request->validated('documents') ?? [],
            array_values($request->validated('document_names') ?? []),
        );

        return redirect()
            ->route($this->panelRouteName('properties.edit'), ['property' => $property, 'tab' => 'documents'])
            ->with('success', 'Documents uploaded successfully.');
    }

    public function viewDocument(Property $property, Document $document): StreamedResponse
    {
        return $this->documentService->inline($property, $document);
    }

    public function downloadDocument(Property $property, Document $document): StreamedResponse
    {
        return $this->documentService->download($property, $document);
    }

    public function updateDocument(UpdateDocumentNameRequest $request, Property $property, Document $document): RedirectResponse
    {
        $this->propertyService->renameDocument($property, $document, $request->validated('name'));

        return redirect()
            ->route($this->panelRouteName('properties.edit'), ['property' => $property, 'tab' => 'documents'])
            ->with('success', 'Document name updated.');
    }

    public function destroyDocument(Property $property, Document $document): RedirectResponse
    {
        $this->propertyService->deleteDocument($property, $document);

        return redirect()
            ->route($this->panelRouteName('properties.edit'), ['property' => $property, 'tab' => 'documents'])
            ->with('success', 'Document removed.');
    }

    public function storeTenancy(AssignTenancyRequest $request, Property $property): RedirectResponse
    {
        $tenant = Tenant::query()->findOrFail($request->validated('tenant_id'));

        try {
            $onboarding = $this->onboardingService->beginForPlacement(
                $tenant,
                $property,
                $request->validated('started_on'),
                null,
                (int) ($request->validated('visits_per_week') ?? 0),
                (int) ($request->validated('housing_checks_per_week') ?? 0),
                $request->validated('support_staff_id') !== null ? (int) $request->validated('support_staff_id') : null,
            );
        } catch (ValidationException $exception) {
            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', $exception->validator->errors()->first());
        }

        return redirect()
            ->route($this->panelRouteName('tenants.onboarding.show'), [
                'tenant' => $tenant,
                'step' => $onboarding->current_step,
            ])
            ->with('success', 'Onboarding started. The tenant will be allocated to the property when onboarding is submitted.');
    }

    public function endTenancy(EndTenancyRequest $request, Property $property): RedirectResponse
    {
        try {
            $this->tenancyService->endCurrentWhole($property, $request->validated('ended_on'));
        } catch (ValidationException $exception) {
            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', $exception->validator->errors()->first());
        }

        return redirect()
            ->route($this->panelRouteName('properties.edit'), ['property' => $property, 'tab' => 'current'])
            ->with('success', 'Tenancy ended successfully.');
    }
}
