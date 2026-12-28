<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Enums\SupportDutyType;
use App\Http\Controllers\Concerns\UsesBackendPanel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Admin\SupportVisit\CompleteSupportDutyRequest;
use App\Http\Requests\Backend\Admin\SupportVisit\UpdateSupportSetupRequest;
use App\Models\Staff;
use App\Models\Tenancy;
use App\Services\Admin\TenancyService;
use App\Services\Support\SupportDutyService;
use App\Services\Support\SupportSessionVisitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SupportVisitController extends Controller
{
    use UsesBackendPanel;

    public function __construct(
        private readonly SupportDutyService $duties,
        private readonly TenancyService $tenancies,
    ) {}

    public function index(Request $request): View
    {
        $type = SupportDutyType::tryFrom((string) $request->query('type', ''));

        return view('backend::admin.support-visits.index', [
            'dueItems' => $this->duties->dueItems(type: $type),
            'upcomingItems' => $this->duties->upcomingItems(type: $type),
            'dueCounts' => $this->duties->dueCounts(),
            'weekStart' => SupportSessionVisitService::weekStart(),
            'filterType' => $type,
            'pageTitle' => 'Support work due',
            'pageSubtitle' => 'Upload the matching RH document and mark it saved. The notification clears once the required work is saved.',
        ]);
    }

    public function mine(Request $request): View
    {
        $user = Auth::guard(backend_panel())->user();
        $staffId = $user instanceof Staff ? (int) $user->id : null;
        $unassignedOnly = $staffId === null;
        $type = SupportDutyType::tryFrom((string) $request->query('type', ''));

        return view('backend::admin.support-visits.index', [
            'dueItems' => $this->duties->dueItems($staffId, $unassignedOnly, $type),
            'upcomingItems' => $this->duties->upcomingItems($staffId, $unassignedOnly, $type),
            'dueCounts' => $this->duties->dueCounts($staffId, $unassignedOnly),
            'weekStart' => SupportSessionVisitService::weekStart(),
            'filterType' => $type,
            'pageTitle' => 'My support visits',
            'pageSubtitle' => $unassignedOnly
                ? 'Residents with no support worker yet. Upload the matching document and mark it saved so the notification comes off.'
                : 'Everything due for your own residents: support sessions, housing management checks, support plan reviews, and risk assessment reviews.',
        ]);
    }

    public function company(): View
    {
        return view('backend::admin.support-visits.company', [
            'workers' => $this->duties->activeStaff(),
            'hasUnassigned' => $this->duties->hasUnassignedResidents(),
            'dueCounts' => $this->duties->dueCounts(),
        ]);
    }

    public function worker(Request $request, Staff $staff): View
    {
        $type = SupportDutyType::tryFrom((string) $request->query('type', ''));

        return view('backend::admin.support-visits.index', [
            'dueItems' => $this->duties->dueItems((int) $staff->id, false, $type),
            'upcomingItems' => $this->duties->upcomingItems((int) $staff->id, false, $type),
            'dueCounts' => $this->duties->dueCounts((int) $staff->id),
            'weekStart' => SupportSessionVisitService::weekStart(),
            'filterType' => $type,
            'pageTitle' => $staff->name.' support visits',
            'pageSubtitle' => 'Everything due for this worker’s residents: support sessions, housing management checks, support plan reviews, and risk assessment reviews.',
        ]);
    }

    public function unassigned(Request $request): View
    {
        $type = SupportDutyType::tryFrom((string) $request->query('type', ''));

        return view('backend::admin.support-visits.index', [
            'dueItems' => $this->duties->dueItems(null, true, $type),
            'upcomingItems' => $this->duties->upcomingItems(null, true, $type),
            'dueCounts' => $this->duties->dueCounts(null, true),
            'weekStart' => SupportSessionVisitService::weekStart(),
            'filterType' => $type,
            'pageTitle' => 'Unassigned support visits',
            'pageSubtitle' => 'Residents with no support worker. Anyone can pick this work up if a worker is sick or absent.',
        ]);
    }

    public function completeForm(Tenancy $tenancy, string $duty): View|RedirectResponse
    {
        $type = SupportDutyType::tryFrom($duty);
        abort_if($type === null, 404);

        try {
            $form = $this->duties->completeForm($tenancy, $type);
        } catch (ValidationException $exception) {
            return redirect()
                ->route($this->panelRouteName('support-visits.index'))
                ->with('error', $exception->validator->errors()->first());
        }

        return view('backend::admin.support-visits.complete', $form);
    }

    public function complete(CompleteSupportDutyRequest $request, Tenancy $tenancy, string $duty): RedirectResponse
    {
        $type = SupportDutyType::tryFrom($duty);
        abort_if($type === null, 404);

        try {
            $this->duties->complete(
                $tenancy,
                $type,
                array_merge($request->validated(), $request->allFiles()),
                Auth::guard(backend_panel())->user(),
            );
        } catch (ValidationException $exception) {
            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', $exception->validator->errors()->first());
        }

        return redirect()
            ->route($this->panelRouteName('support-visits.index'))
            ->with('success', $type->label().' saved. The notification has been updated.');
    }

    public function updateFrequency(UpdateSupportSetupRequest $request, Tenancy $tenancy): RedirectResponse
    {
        try {
            $this->tenancies->updateSupportSetup($tenancy, $request->validated());
        } catch (ValidationException $exception) {
            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', $exception->validator->errors()->first());
        }

        return back()->with('success', 'Support tracking updated.');
    }
}
