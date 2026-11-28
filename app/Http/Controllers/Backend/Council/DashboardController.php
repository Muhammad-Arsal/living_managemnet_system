<?php

namespace App\Http\Controllers\Backend\Council;

use App\Http\Controllers\Controller;
use App\Services\Council\CouncilDashboardService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly CouncilDashboardService $dashboard,
    ) {}

    public function __invoke(): View
    {
        $summary = $this->dashboard->summary(Auth::guard('council')->user());

        return view('backend::council.dashboard', compact('summary'));
    }
}
