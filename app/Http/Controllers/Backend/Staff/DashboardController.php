<?php

namespace App\Http\Controllers\Backend\Staff;

use App\Http\Controllers\Controller;
use App\Services\Staff\StaffDashboardService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly StaffDashboardService $dashboard,
    ) {}

    public function __invoke(): View
    {
        $summary = $this->dashboard->summary(Auth::guard('staff')->user());

        return view('backend::staff.dashboard', compact('summary'));
    }
}
