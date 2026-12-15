<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Http\Controllers\Concerns\UsesBackendPanel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Admin\SupportVisit\RecordSupportVisitRequest;
use App\Http\Requests\Backend\Admin\SupportVisit\UpdateVisitsPerWeekRequest;
use App\Models\Tenancy;
use App\Services\Admin\TenancyService;
use App\Services\Support\SupportSessionVisitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SupportVisitController extends Controller
{
    use UsesBackendPanel;

    public function __construct(
        private readonly SupportSessionVisitService $visits,
        private readonly TenancyService $tenancies,
    ) {}

    public function index(): View
    {
        return view('backend::admin.support-visits.index', [
            'dueTenancies' => $this->visits->dueTenancies(),
            'weekStart' => SupportSessionVisitService::weekStart(),
        ]);
    }

    public function store(RecordSupportVisitRequest $request, Tenancy $tenancy): RedirectResponse
    {
        try {
            $this->visits->recordVisit(
                $tenancy,
                $request->validated('visited_on'),
                $request->validated('notes'),
                Auth::guard(backend_panel())->user(),
            );
        } catch (ValidationException $exception) {
            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', $exception->validator->errors()->first());
        }

        return back()->with('success', 'Support visit marked as completed for this week.');
    }

    public function updateFrequency(UpdateVisitsPerWeekRequest $request, Tenancy $tenancy): RedirectResponse
    {
        try {
            $this->tenancies->updateVisitsPerWeek($tenancy, (int) $request->validated('visits_per_week'));
        } catch (ValidationException $exception) {
            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', $exception->validator->errors()->first());
        }

        return back()->with('success', 'Weekly support visit frequency updated.');
    }
}
