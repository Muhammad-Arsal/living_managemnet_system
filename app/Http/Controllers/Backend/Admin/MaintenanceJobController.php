<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Enums\MaintenanceJobType;
use App\Enums\MaintenancePriority;
use App\Http\Controllers\Concerns\UsesBackendPanel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Admin\Maintenance\SaveMaintenanceJobRequest;
use App\Models\Document;
use App\Models\MaintenanceJob;
use App\Models\Property;
use App\Services\Admin\DocumentService;
use App\Services\Maintenance\MaintenanceJobService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaintenanceJobController extends Controller
{
    use UsesBackendPanel;

    public function __construct(
        private readonly MaintenanceJobService $jobs,
        private readonly DocumentService $documents,
    ) {}

    public function index(Request $request): View
    {
        $propertyId = $request->integer('property') ?: null;

        return view('backend::admin.maintenance.index', [
            'jobs' => $this->jobs->paginate(
                $request->string('search')->trim()->toString() ?: null,
                $propertyId,
                $request->string('priority')->toString() ?: null,
                $request->string('status')->toString() ?: null,
            ),
            'properties' => $this->jobs->propertyOptions(),
            'outstandingCount' => $this->jobs->countOutstanding(),
            'priorities' => MaintenancePriority::cases(),
        ]);
    }

    public function start(Request $request): View
    {
        $propertyId = $request->integer('property') ?: (int) old('property_id');
        $property = $propertyId > 0 ? Property::query()->find($propertyId) : null;

        return view('backend::admin.maintenance.create', array_merge($this->formData($property, null), [
            'properties' => $this->jobs->propertyOptions(),
            'reportersByProperty' => $this->jobs->reportersByProperty(),
            'chooseProperty' => true,
        ]));
    }

    public function record(SaveMaintenanceJobRequest $request): RedirectResponse
    {
        $property = Property::query()->findOrFail($request->integer('property_id'));

        return $this->store($request, $property);
    }

    public function create(Property $property): View
    {
        return view('backend::admin.maintenance.create', $this->formData($property, null));
    }

    public function store(SaveMaintenanceJobRequest $request, Property $property): RedirectResponse
    {
        $job = $this->jobs->store(
            $property,
            $request->validated(),
            $this->photos($request),
            $request->file('quote'),
            $this->actor(),
        );

        return redirect()
            ->route($this->panelRouteName('maintenance.show'), [$property, $job])
            ->with('success', 'Maintenance job '.$job->reference.' recorded.');
    }

    public function show(Property $property, MaintenanceJob $maintenanceJob): View
    {
        $this->guard($property, $maintenanceJob);

        return view('backend::admin.maintenance.show', [
            'property' => $property,
            'job' => $this->jobs->present($maintenanceJob),
        ]);
    }

    public function edit(Property $property, MaintenanceJob $maintenanceJob): View
    {
        $this->guard($property, $maintenanceJob);

        return view('backend::admin.maintenance.edit', $this->formData($property, $this->jobs->present($maintenanceJob)));
    }

    public function update(SaveMaintenanceJobRequest $request, Property $property, MaintenanceJob $maintenanceJob): RedirectResponse
    {
        $job = $this->jobs->update(
            $property,
            $maintenanceJob,
            $request->validated(),
            $this->photos($request),
            $request->file('quote'),
            $this->actor(),
        );

        return redirect()
            ->route($this->panelRouteName('maintenance.show'), [$property, $job])
            ->with('success', $job->isOutstanding()
                ? 'Maintenance job '.$job->reference.' updated.'
                : 'Maintenance job '.$job->reference.' marked complete.');
    }

    public function destroy(Property $property, MaintenanceJob $maintenanceJob): RedirectResponse
    {
        $reference = $maintenanceJob->reference;
        $this->jobs->delete($property, $maintenanceJob);

        return redirect()
            ->route($this->panelRouteName('properties.edit'), ['property' => $property, 'tab' => 'maintenance'])
            ->with('success', 'Maintenance job '.$reference.' removed.');
    }

    public function downloadDocument(Property $property, MaintenanceJob $maintenanceJob, Document $document): StreamedResponse
    {
        $this->guard($property, $maintenanceJob);

        return $this->documents->download($maintenanceJob, $document);
    }

    public function inlineDocument(Property $property, MaintenanceJob $maintenanceJob, Document $document): StreamedResponse
    {
        $this->guard($property, $maintenanceJob);

        return $this->documents->inline($maintenanceJob, $document);
    }

    public function destroyDocument(Property $property, MaintenanceJob $maintenanceJob, Document $document): RedirectResponse
    {
        $this->guard($property, $maintenanceJob);
        $this->documents->delete($maintenanceJob, $document);

        return redirect()
            ->route($this->panelRouteName('maintenance.edit'), [$property, $maintenanceJob])
            ->with('success', 'File removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?Property $property, ?MaintenanceJob $job): array
    {
        return [
            'property' => $property,
            'job' => $job,
            'tenants' => $property ? $this->jobs->reporters($property) : collect(),
            'assignees' => $this->jobs->assigneeOptions(),
            'types' => MaintenanceJobType::cases(),
            'priorities' => MaintenancePriority::cases(),
            'chooseProperty' => false,
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private function photos(SaveMaintenanceJobRequest $request): array
    {
        $photos = $request->file('photos', []);

        return is_array($photos) ? $photos : [];
    }

    private function actor(): ?Model
    {
        $user = auth(backend_panel())->user();

        return $user instanceof Model ? $user : null;
    }

    private function guard(Property $property, MaintenanceJob $job): void
    {
        $this->jobs->ensureBelongsToProperty($property, $job);
    }
}
