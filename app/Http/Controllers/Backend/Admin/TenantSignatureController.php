<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Enums\SignatureSource;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Admin\Tenant\StoreTenantSignatureRequest;
use App\Http\Requests\Backend\Admin\Tenant\UpdateTenantSignatureRequest;
use App\Models\Tenant;
use App\Services\Admin\TenantSignatureService;
use Illuminate\Http\JsonResponse;

class TenantSignatureController extends Controller
{
    public function __construct(
        private readonly TenantSignatureService $signatureService,
    ) {}

    public function store(StoreTenantSignatureRequest $request, Tenant $tenant): JsonResponse
    {
        $tenant = $this->signatureService->storeDrawn($tenant, $request->validated('signature'));

        return response()->json($this->signatureService->state($tenant));
    }

    public function update(UpdateTenantSignatureRequest $request, Tenant $tenant): JsonResponse
    {
        $tenant = $this->signatureService->use($tenant, SignatureSource::from($request->validated('source')));

        return response()->json($this->signatureService->state($tenant));
    }
}
