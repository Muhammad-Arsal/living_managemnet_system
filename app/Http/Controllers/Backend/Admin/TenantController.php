<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Enums\TenantStatus;
use App\Http\Controllers\Concerns\UsesBackendPanel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Admin\Document\UpdateDocumentNameRequest;
use App\Http\Requests\Backend\Admin\Property\EndTenancyRequest;
use App\Http\Requests\Backend\Admin\Tenant\AssignPropertyRequest;
use App\Http\Requests\Backend\Admin\Tenant\StoreTenantDocumentsRequest;
use App\Http\Requests\Backend\Admin\Tenant\StoreTenantRequest;
use App\Http\Requests\Backend\Admin\Tenant\UpdateTenantRequest;
use App\Models\Document;
use App\Models\Property;
use App\Models\Tenant;
use App\Repositories\Contracts\PropertyRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\Admin\DocumentService;
use App\Services\Admin\TenancyService;
use App\Services\Admin\TenantOnboardingService;
use App\Services\Admin\TenantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantController extends Controller
{
    use UsesBackendPanel;

    public function __construct(
        private readonly TenantService $tenantService,
        private readonly TenancyService $tenancyService,
        private readonly TenantOnboardingService $onboardingService,
        private readonly DocumentService $documentService,
        private readonly TenantRepositoryInterface $tenantRepository,
        private readonly PropertyRepositoryInterface $propertyRepository,
        private readonly StaffRepositoryInterface $staffRepository,
    ) {}

    public function index(Request $request): View
    {
        $filterColumns = [
            'first_name' => 'First name',
            'last_name' => 'Last name',
            'email' => 'Email',
            'postcode' => 'Postcode',
        ];

        $tenants = $this->tenantRepository->paginateFiltered(
            $request->string('column')->toString() ?: null,
            $request->string('search')->trim()->toString() ?: null,
            $request->string('status')->toString() ?: null,
        );

        return view('backend::admin.tenants.index', compact('tenants', 'filterColumns'));
    }

    public function create(): View
    {
        $statuses = TenantStatus::cases();

        return view('backend::admin.tenants.create', compact('statuses'));
    }

    public function store(StoreTenantRequest $request): RedirectResponse
    {
        $this->tenantService->store($request->validated());

        return redirect()
            ->route($this->panelRouteName('tenants.index'))
            ->with('success', 'Tenant created successfully.');
    }

    public function show(Tenant $tenant): View
    {
        $tenant->load([
            'tenancies.property.propertyType',
            'tenancies.room',
            'currentTenancy.property',
            'currentTenancy.room',
            'currentTenancy.supportStaff',
            'currentTenancy.onboarding',
            'pendingOnboarding.property',
            'pendingOnboarding.room',
            'documents.onboardingSubmission',
            'onboardings.tenancy.property',
            'onboardings.property',
            'onboardings.room',
        ]);

        $tenant->setRelation('documents', $tenant->documents->sortByDesc('updated_at')->values());

        return view('backend::admin.tenants.show', compact('tenant'));
    }

    public function edit(Tenant $tenant): View
    {
        $tenant->load([
            'tenancies.property.propertyType',
            'tenancies.room',
            'currentTenancy.property',
            'currentTenancy.room',
            'currentTenancy.supportStaff',
            'currentTenancy.onboarding',
            'pendingOnboarding.property',
            'pendingOnboarding.room',
            'documents.onboardingSubmission',
            'onboardings.tenancy.property',
            'onboardings.property',
            'onboardings.room',
        ]);
        $tenant->setRelation('documents', $tenant->documents->sortByDesc('updated_at')->values());
        $assignableProperties = $this->propertyRepository->listAssignable();
        $statuses = TenantStatus::cases();
        $supportStaff = $this->staffRepository->listActive();

        return view('backend::admin.tenants.edit', compact('tenant', 'assignableProperties', 'statuses', 'supportStaff'));
    }

    public function update(UpdateTenantRequest $request, Tenant $tenant): RedirectResponse
    {
        $this->tenantService->update($tenant, $request->validated());

        return redirect()
            ->route($this->panelRouteName('tenants.edit'), ['tenant' => $tenant, 'tab' => 'overview'])
            ->with('success', 'Tenant updated successfully.');
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        try {
            $this->tenantService->delete($tenant);
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->validator->errors()->first());
        }

        return redirect()
            ->route($this->panelRouteName('tenants.index'))
            ->with('success', 'Tenant deleted successfully.');
    }

    public function storeDocuments(StoreTenantDocumentsRequest $request, Tenant $tenant): RedirectResponse
    {
        $this->tenantService->storeDocuments(
            $tenant,
            $request->validated('documents') ?? [],
            array_values($request->validated('document_names') ?? []),
        );

        return redirect()
            ->route($this->panelRouteName('tenants.edit'), ['tenant' => $tenant, 'tab' => 'documents'])
            ->with('success', 'Documents uploaded successfully.');
    }

    public function viewDocument(Tenant $tenant, Document $document): StreamedResponse
    {
        return $this->documentService->inline($tenant, $document);
    }

    public function downloadDocument(Tenant $tenant, Document $document): StreamedResponse
    {
        return $this->documentService->download($tenant, $document);
    }

    public function updateDocument(UpdateDocumentNameRequest $request, Tenant $tenant, Document $document): RedirectResponse
    {
        $this->tenantService->renameDocument($tenant, $document, $request->validated('name'));

        return redirect()
            ->route($this->panelRouteName('tenants.edit'), ['tenant' => $tenant, 'tab' => 'documents'])
            ->with('success', 'Document name updated.');
    }

    public function destroyDocument(Tenant $tenant, Document $document): RedirectResponse
    {
        $this->tenantService->deleteDocument($tenant, $document);

        return redirect()
            ->route($this->panelRouteName('tenants.edit'), ['tenant' => $tenant, 'tab' => 'documents'])
            ->with('success', 'Document removed.');
    }

    public function storeTenancy(AssignPropertyRequest $request, Tenant $tenant): RedirectResponse
    {
        $property = Property::query()->findOrFail($request->validated('property_id'));
        $roomId = $request->validated('room_id');
        $room = $roomId ? $property->rooms()->whereKey($roomId)->firstOrFail() : null;

        try {
            $onboarding = $this->onboardingService->beginForPlacement(
                $tenant,
                $property,
                $request->validated('started_on'),
                $room,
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

    public function endTenancy(EndTenancyRequest $request, Tenant $tenant): RedirectResponse
    {
        try {
            $this->tenancyService->endCurrentForTenant($tenant, $request->validated('ended_on'));
        } catch (ValidationException $exception) {
            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', $exception->validator->errors()->first());
        }

        return redirect()
            ->route($this->panelRouteName('tenants.edit'), ['tenant' => $tenant, 'tab' => 'current'])
            ->with('success', 'Tenancy ended successfully.');
    }
}
