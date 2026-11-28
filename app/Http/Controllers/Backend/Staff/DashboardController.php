<?php

namespace App\Http\Controllers\Backend\Staff;

use App\Http\Controllers\Controller;
use App\Services\Staff\StaffDashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly StaffDashboardService $dashboard,
    ) {}

    public function __invoke(): View
    {
        $summary = $this->dashboard->summary();

        return view('backend::staff.dashboard', compact('summary'));
    }
}
