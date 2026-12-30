<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Http\Controllers\Concerns\UsesBackendPanel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Admin\Tenant\SaveOnboardingStepRequest;
use App\Models\Document;
use App\Models\Tenant;
use App\Services\Admin\TenantOnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TenantOnboardingController extends Controller
{
    use UsesBackendPanel;

    public function __construct(
        private readonly TenantOnboardingService $onboardingService,
    ) {}

    public function start(Tenant $tenant): RedirectResponse
    {
        try {
            $onboarding = $this->onboardingService->startOrResume($tenant);
        } catch (ValidationException $exception) {
            return redirect()
                ->route($this->panelRouteName('tenants.edit'), ['tenant' => $tenant, 'tab' => 'current'])
                ->with('error', $exception->validator->errors()->first());
        }

        return redirect()->route($this->panelRouteName('tenants.onboarding.show'), [
            'tenant' => $tenant,
            'step' => $onboarding->current_step,
        ]);
    }

    public function show(Request $request, Tenant $tenant): View|RedirectResponse
    {
        try {
            $onboarding = $this->onboardingService->startOrResume($tenant);
        } catch (ValidationException $exception) {
            return redirect()
                ->route($this->panelRouteName('tenants.edit'), ['tenant' => $tenant, 'tab' => 'current'])
                ->with('error', $exception->validator->errors()->first());
        }

        $step = $request->integer('step') ?: (int) $onboarding->current_step;

        if ($this->onboardingService->isStepLocked($onboarding, $step)) {
            return redirect()
                ->route($this->panelRouteName('tenants.onboarding.show'), ['tenant' => $tenant, 'step' => 1])
                ->with('error', TenantOnboardingService::STEP_LOCKED_MESSAGE);
        }

        $payload = $this->onboardingService->wizardPayload($tenant, $onboarding, $step);

        return view('backend::admin.tenants.onboarding.wizard', $payload);
    }

    public function save(SaveOnboardingStepRequest $request, Tenant $tenant, int $step): RedirectResponse
    {
        try {
            $onboarding = $this->onboardingService->startOrResume($tenant);
            $intent = $request->validated('intent');
            $onboarding = $this->onboardingService->saveStep(
                $tenant,
                $onboarding,
                $step,
                $intent,
                $request->validated() + [
                    'documents' => $request->input('documents', []),
                    'rh10_concerns' => $request->input('rh10_concerns'),
                    'rh6_no_benefit_month' => $request->input('rh6_no_benefit_month'),
                    'lock_version' => $request->input('lock_version'),
                ],
                ['attachments' => $request->file('attachments', [])],
            );
        } catch (ValidationException $exception) {
            // A locked step would redirect again and drop the flashed errors.
            $locked = isset($onboarding) && $this->onboardingService->isStepLocked($onboarding, $step);

            return redirect()
                ->route($this->panelRouteName('tenants.onboarding.show'), [
                    'tenant' => $tenant,
                    'step' => $locked ? 1 : $step,
                ])
                ->withInput()
                ->withErrors($exception->errors());
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route($this->panelRouteName('tenants.onboarding.show'), [
                    'tenant' => $tenant,
                    'step' => $step,
                ])
                ->withInput()
                ->with('error', 'Progress could not be saved. Please try again.');
        }

        if ($intent === 'exit') {
            return redirect()
                ->route($this->panelRouteName('tenants.show'), $tenant)
                ->with('success', 'Onboarding progress saved.');
        }

        if ($onboarding->isCompleted() && in_array($intent, ['continue', 'complete'], true)) {
            return redirect()
                ->route($this->panelRouteName('tenants.onboarding.complete'), $tenant)
                ->with('success', 'Onboarding completed successfully.');
        }

        $message = match ($intent) {
            'continue' => 'Document completed and saved.',
            'previous' => 'Returned to the previous step. Progress was saved.',
            default => 'Progress saved.',
        };

        $step = $request->integer('redirect_step') ?: (int) $onboarding->current_step;

        return redirect()
            ->route($this->panelRouteName('tenants.onboarding.show'), [
                'tenant' => $tenant,
                'step' => $step,
            ])
            ->with('success', $message);
    }

    public function complete(Tenant $tenant): View|RedirectResponse
    {
        $onboarding = $this->onboardingService->currentForTenant($tenant);

        if (! $onboarding) {
            return redirect()->route($this->panelRouteName('tenants.show'), $tenant);
        }

        if (! $onboarding->isCompleted()) {
            try {
                $onboarding = $this->onboardingService->complete($tenant, $onboarding);
            } catch (ValidationException $exception) {
                return redirect()
                    ->route($this->panelRouteName('tenants.onboarding.show'), [
                        'tenant' => $tenant,
                        'step' => $onboarding->current_step,
                    ])
                    ->with('error', $exception->validator->errors()->first());
            }
        }

        $onboarding->load(['submissions.document', 'tenancy.property', 'tenancy.room', 'property', 'room']);

        return view('backend::admin.tenants.onboarding.complete', [
            'tenant' => $tenant,
            'onboarding' => $onboarding,
        ]);
    }

    public function guidance(Tenant $tenant): BinaryFileResponse
    {
        abort_unless($tenant->exists, 404);

        return response()->file($this->onboardingService->guidancePdf(), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="RH8-Risk-Assessment-Guidance.pdf"',
        ]);
    }

    public function viewAttachment(Tenant $tenant, string $code, string $item): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return $this->onboardingService->attachment($tenant, $code, $item);
    }

    public function downloadAttachment(Tenant $tenant, string $code, string $item): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return $this->onboardingService->attachment($tenant, $code, $item, true);
    }

    public function editDocument(Tenant $tenant, Document $document): View
    {
        $payload = $this->onboardingService->editPayload($tenant, $document);

        return view('backend::admin.tenants.onboarding.edit-document', $payload);
    }

    public function updateDocument(SaveOnboardingStepRequest $request, Tenant $tenant, Document $document): RedirectResponse
    {
        try {
            $this->onboardingService->updateGeneratedDocument(
                $tenant,
                $document,
                $request->validated() + [
                    'documents' => $request->input('documents', []),
                    'fields' => $request->input('fields', []),
                    'lock_version' => $request->input('lock_version'),
                ],
                ['attachments' => $request->file('attachments', [])],
            );
        } catch (ValidationException $exception) {
            return back()->withInput()->withErrors($exception->errors());
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withInput()->with('error', 'The document could not be updated. The previous PDF has been kept.');
        }

        return redirect()
            ->route($this->panelRouteName('tenants.edit'), ['tenant' => $tenant, 'tab' => 'documents'])
            ->with('success', 'Document updated and PDF regenerated.');
    }
}
