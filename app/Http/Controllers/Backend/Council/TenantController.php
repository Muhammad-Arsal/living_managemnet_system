<?php

namespace App\Http\Controllers\Backend\Council;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Council\Tenant\IndexTenantRequest;
use App\Models\Document;
use App\Models\Tenant;
use App\Services\Council\CouncilTenantService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantController extends Controller
{
    public function __construct(
        private readonly CouncilTenantService $councilTenantService,
    ) {}

    public function index(IndexTenantRequest $request): View
    {
        $tenants = $this->councilTenantService->list($request->validated('search'));

        return view('backend::council.tenants.index', compact('tenants'));
    }

    public function show(Tenant $tenant): View
    {
        $tenant = $this->councilTenantService->detail($tenant);

        return view('backend::council.tenants.show', compact('tenant'));
    }

    public function viewDocument(Tenant $tenant, Document $document): StreamedResponse
    {
        return $this->councilTenantService->viewDocument($tenant, $document);
    }

    public function downloadDocument(Tenant $tenant, Document $document): StreamedResponse
    {
        return $this->councilTenantService->downloadDocument($tenant, $document);
    }
}
