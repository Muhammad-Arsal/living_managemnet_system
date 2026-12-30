<?php

namespace App\Services\Admin;

use App\Enums\DocumentTemplateKey;
use App\Enums\OnboardingApplicability;
use App\Enums\OnboardingDocumentStatus;
use App\Enums\OnboardingStatus;
use App\Models\Document;
use App\Models\OnboardingDocumentSubmission;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\TenantOnboarding;
use App\Repositories\Contracts\TenantOnboardingRepositoryInterface;
use App\Support\OnboardingActor;
use App\Support\OnboardingCatalog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantOnboardingService
{
    public const STEP_LOCKED_MESSAGE = 'Complete RH22 ID Documents with Save & Continue before opening the later steps.';

    public function __construct(
        private readonly TenantOnboardingRepositoryInterface $onboardingRepository,
        private readonly DocumentGenerationService $documentGenerationService,
        private readonly DocumentService $documentService,
        private readonly OnboardingCatalog $catalog,
        private readonly TenancyService $tenancyService,
    ) {}

    public function currentForTenant(Tenant $tenant): ?TenantOnboarding
    {
        $tenant->loadMissing([
            'currentTenancy.onboarding.submissions.document',
            'currentTenancy.property',
            'currentTenancy.room',
            'pendingOnboarding.property',
            'pendingOnboarding.room',
        ]);

        return $tenant->currentOnboarding();
    }

    public function beginForPlacement(
        Tenant $tenant,
        Property $property,
        string $moveInOn,
        ?Room $room = null,
        int $visitsPerWeek = 0,
        int $housingChecksPerWeek = 0,
        ?int $supportStaffId = null,
    ): TenantOnboarding {
        $existing = $this->onboardingRepository->findActiveForTenant((int) $tenant->id);
        if ($existing) {
            if (
                (int) $existing->property_id === (int) $property->id
                && (int) ($existing->room_id ?? 0) === (int) ($room?->id ?? 0)
            ) {
                return $existing->refresh()->load($this->placementRelations());
            }

            throw ValidationException::withMessages([
                'tenant_id' => 'This tenant already has onboarding in progress for another property or room.',
            ]);
        }

        $this->tenancyService->assertCanAssign($property, $tenant, $moveInOn, $room, $visitsPerWeek, $housingChecksPerWeek, $supportStaffId);

        $reserved = $this->onboardingRepository->findActiveForPlacement((int) $property->id, $room?->id);
        if ($reserved) {
            throw ValidationException::withMessages([
                $room ? 'room_id' : 'property_id' => 'Onboarding is already in progress for this '.($room ? 'room' : 'property').'.',
            ]);
        }

        return $this->createOnboarding($tenant, null, $property, $room, $moveInOn, $visitsPerWeek, $housingChecksPerWeek, $supportStaffId);
    }

    public function startOrResume(Tenant $tenant): TenantOnboarding
    {
        $existing = $this->onboardingRepository->findActiveForTenant((int) $tenant->id);
        if ($existing) {
            $this->syncApplicability($existing);

            return $existing->refresh()->load($this->placementRelations());
        }

        $tenancy = $tenant->currentTenancy()->with(['property', 'room', 'onboarding'])->first();
        if ($tenancy) {
            $forTenancy = $this->onboardingRepository->findForTenancy((int) $tenant->id, (int) $tenancy->id);
            if ($forTenancy) {
                $this->syncApplicability($forTenancy);

                return $forTenancy->refresh()->load($this->placementRelations());
            }

            return $this->createOnboarding(
                $tenant,
                $tenancy,
                $tenancy->property,
                $tenancy->room,
                $tenancy->started_on?->toDateString() ?? now()->toDateString(),
                (int) $tenancy->visits_per_week,
                (int) $tenancy->housing_checks_per_week,
                $tenancy->support_staff_id !== null ? (int) $tenancy->support_staff_id : null,
            );
        }

        throw ValidationException::withMessages([
            'tenant' => 'Choose a property and start Onboard to property before opening the RH1–RH22 forms.',
        ]);
    }

    private function createOnboarding(
        Tenant $tenant,
        ?Tenancy $tenancy,
        ?Property $property,
        ?Room $room,
        string $moveInOn,
        int $visitsPerWeek,
        int $housingChecksPerWeek = 0,
        ?int $supportStaffId = null,
    ): TenantOnboarding {
        $actor = OnboardingActor::current();

        return DB::transaction(function () use ($tenant, $tenancy, $property, $room, $moveInOn, $visitsPerWeek, $housingChecksPerWeek, $supportStaffId, $actor) {
            $locked = $tenancy
                ? $this->onboardingRepository->findForTenancy((int) $tenant->id, (int) $tenancy->id)
                : $this->onboardingRepository->findActiveForTenant((int) $tenant->id);
            if ($locked) {
                return $locked->load($this->placementRelations());
            }

            $onboarding = $this->onboardingRepository->create([
                'tenant_id' => $tenant->id,
                'tenancy_id' => $tenancy?->id,
                'property_id' => $property?->id ?? $tenancy?->property_id,
                'room_id' => $room?->id ?? $tenancy?->room_id,
                'move_in_on' => $moveInOn,
                'visits_per_week' => $visitsPerWeek,
                'housing_checks_per_week' => $housingChecksPerWeek,
                'support_staff_id' => $supportStaffId,
                'status' => OnboardingStatus::InProgress->value,
                'current_step' => 1,
                'progress_percent' => 0,
                'completed_steps' => [],
                'started_at' => now(),
                'last_saved_at' => now(),
                'started_by_type' => $actor['type'],
                'started_by_id' => $actor['id'],
                'started_by_name' => $actor['name'],
                'last_saved_by_type' => $actor['type'],
                'last_saved_by_id' => $actor['id'],
                'last_saved_by_name' => $actor['name'],
                'lock_version' => 1,
            ]);

            foreach ($this->catalog->documents() as $document) {
                $role = (string) ($document['role'] ?? 'form');
                $applicability = match ($role) {
                    'guidance' => OnboardingApplicability::Guidance->value,
                    'conditional' => OnboardingApplicability::PendingDecision->value,
                    default => OnboardingApplicability::Applicable->value,
                };

                $this->onboardingRepository->createSubmission($onboarding, [
                    'document_code' => $document['code'],
                    'template_key' => $document['key'],
                    'template_version' => $this->catalog->templateVersion(),
                    'step_number' => $document['step_number'],
                    'status' => $role === 'guidance'
                        ? OnboardingDocumentStatus::NotApplicable->value
                        : OnboardingDocumentStatus::NotStarted->value,
                    'applicability' => $applicability,
                    'form_data' => [],
                    'attachments' => [],
                    'created_by_type' => $actor['type'],
                    'created_by_id' => $actor['id'],
                    'updated_by_type' => $actor['type'],
                    'updated_by_id' => $actor['id'],
                    'updated_by_name' => $actor['name'],
                ]);
            }

            $this->refreshProgress($onboarding);

            return $onboarding->refresh()->load($this->placementRelations());
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function wizardPayload(Tenant $tenant, TenantOnboarding $onboarding, ?int $step = null, bool $editDocument = false): array
    {
        $this->reopenRh22WithoutRequiredIds($onboarding);
        $onboarding->loadMissing($this->placementRelations());
        $placement = $onboarding->placementTenancy();
        $stepNumber = $step ?: (int) $onboarding->current_step;
        $stepNumber = max(1, min($this->catalog->stepCount(), $stepNumber));
        $stepConfig = $this->catalog->step($stepNumber);

        if ($stepConfig === null) {
            abort(404);
        }

        $forms = [];
        foreach ($stepConfig['documents'] as $document) {
            $forms[] = $this->formState($tenant, $onboarding, (string) $document['code'], $editDocument);
        }

        $guidanceDefinitions = [];
        $guidanceFields = [];

        if ($stepNumber === 4) {
            $guidanceDefinitions = $this->documentGenerationService->fieldDefinitions(DocumentTemplateKey::RiskAssessmentGuidance);
            $guidanceFields = $this->documentGenerationService->resolveFields(
                DocumentTemplateKey::RiskAssessmentGuidance,
                $tenant,
                $onboarding->placementProperty(),
                $placement,
            )['values'];
        }

        return [
            'tenant' => $tenant,
            'onboarding' => $onboarding,
            'tenancy' => $placement,
            'property' => $onboarding->placementProperty(),
            'step' => $stepConfig,
            'stepNumber' => $stepNumber,
            'steps' => $this->stepper($onboarding),
            'forms' => $forms,
            'readOnly' => $onboarding->isCompleted() && ! $editDocument,
            'canComplete' => $this->canComplete($onboarding),
            'history' => $this->onboardingRepository->historyForTenant($tenant),
            'guidanceDefinitions' => $guidanceDefinitions,
            'guidanceFields' => $guidanceFields,
        ];
    }

    /**
     * Every step after the first stays locked until RH22 is completed.
     */
    public function isStepLocked(TenantOnboarding $onboarding, int $stepNumber): bool
    {
        if ($stepNumber <= 1 || $onboarding->isCompleted()) {
            return false;
        }

        $this->reopenRh22WithoutRequiredIds($onboarding);
        $onboarding->loadMissing('submissions');

        return $onboarding->submissions->firstWhere('document_code', 'RH22')?->status !== OnboardingDocumentStatus::Completed;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $files
     */
    public function saveStep(
        Tenant $tenant,
        TenantOnboarding $onboarding,
        int $stepNumber,
        string $intent,
        array $input,
        array $files = [],
    ): TenantOnboarding {
        $this->assertOwned($tenant, $onboarding);
        $this->requirePlacement($onboarding);

        if ($onboarding->isCompleted()) {
            throw ValidationException::withMessages([
                'onboarding' => 'This onboarding is complete. Edit a generated document from the Documents section instead.',
            ]);
        }

        if ($this->isStepLocked($onboarding, $stepNumber)) {
            throw ValidationException::withMessages([
                'onboarding' => self::STEP_LOCKED_MESSAGE,
            ]);
        }

        $complete = in_array($intent, ['continue', 'complete'], true);

        $saved = DB::transaction(function () use ($tenant, $onboarding, $stepNumber, $intent, $input, $files) {
            $locked = $this->onboardingRepository->lock((int) $onboarding->id);
            $this->assertLockVersion($locked, $input['lock_version'] ?? null);
            $locked->load($this->placementRelations());

            $this->persistDecisions($locked, $input);
            $this->syncApplicability($locked);
            $locked->load('submissions.document');

            $step = $this->catalog->step($stepNumber);
            if ($step === null) {
                abort(404);
            }

            foreach ($step['documents'] as $document) {
                $this->persistDocument(
                    $tenant,
                    $locked,
                    (string) $document['code'],
                    $input['documents'][$document['code']] ?? [],
                    $files['attachments'][$document['code']] ?? [],
                    false,
                );
            }

            $nextStep = $stepNumber;
            if ($intent === 'previous') {
                $nextStep = max(1, $stepNumber - 1);
            }

            $actor = OnboardingActor::current();
            $this->onboardingRepository->update($locked, [
                'current_step' => $intent === 'previous' ? $nextStep : $stepNumber,
                'last_saved_at' => now(),
                'last_saved_by_type' => $actor['type'],
                'last_saved_by_id' => $actor['id'],
                'last_saved_by_name' => $actor['name'],
                'lock_version' => ((int) $locked->lock_version) + 1,
                'status' => OnboardingStatus::InProgress->value,
            ]);

            $this->refreshProgress($locked->refresh()->load('submissions.document'));

            return $locked->refresh()->load($this->placementRelations());
        });

        if (! $complete) {
            return $saved;
        }

        $stepped = DB::transaction(function () use ($tenant, $saved, $stepNumber, $intent, $input, $files) {
            $locked = $this->onboardingRepository->lock((int) $saved->id);
            $locked->load($this->placementRelations());

            $step = $this->catalog->step($stepNumber);
            if ($step === null) {
                abort(404);
            }

            foreach ($step['documents'] as $document) {
                $this->persistDocument(
                    $tenant,
                    $locked,
                    (string) $document['code'],
                    $input['documents'][$document['code']] ?? [],
                    $files['attachments'][$document['code']] ?? [],
                    true,
                );
            }

            $this->assertStepComplete($locked->refresh()->load('submissions.document'), $stepNumber);

            $nextStep = $intent === 'continue'
                ? $this->nextApplicableStep($locked, $stepNumber)
                : $stepNumber;

            $actor = OnboardingActor::current();
            $this->onboardingRepository->update($locked, [
                'current_step' => $nextStep,
                'last_saved_at' => now(),
                'last_saved_by_type' => $actor['type'],
                'last_saved_by_id' => $actor['id'],
                'last_saved_by_name' => $actor['name'],
                'lock_version' => ((int) $locked->lock_version) + 1,
            ]);

            $this->refreshProgress($locked->refresh()->load('submissions.document'));

            return $locked->refresh()->load($this->placementRelations());
        });

        if ($intent === 'complete' || ($intent === 'continue' && $this->canComplete($stepped->load('submissions')))) {
            $this->complete($tenant, $stepped->load('submissions.document'));
        }

        return $stepped->refresh()->load($this->placementRelations());
    }

    public function complete(Tenant $tenant, TenantOnboarding $onboarding): TenantOnboarding
    {
        $this->assertOwned($tenant, $onboarding);
        $this->requirePlacement($onboarding);
        $onboarding->loadMissing('submissions.document');
        $this->syncApplicability($onboarding);
        $onboarding->load('submissions.document');

        $missing = $this->missingForCompletion($onboarding);
        if ($missing !== []) {
            throw ValidationException::withMessages($missing);
        }

        if ($onboarding->isCompleted() && $onboarding->tenancy_id) {
            return $onboarding->refresh()->load($this->placementRelations());
        }

        return DB::transaction(function () use ($tenant, $onboarding) {
            $locked = $this->onboardingRepository->lock((int) $onboarding->id);
            $locked->load($this->placementRelations());

            if (! $locked->tenancy_id) {
                $property = $locked->property;
                if (! $property) {
                    throw ValidationException::withMessages([
                        'property_id' => 'Select a property before submitting onboarding.',
                    ]);
                }

                $tenancy = $this->tenancyService->assign(
                    $property,
                    $tenant,
                    $locked->move_in_on?->toDateString() ?? now()->toDateString(),
                    $locked->room,
                    (int) $locked->visits_per_week,
                    (int) $locked->housing_checks_per_week,
                    $locked->support_staff_id !== null ? (int) $locked->support_staff_id : null,
                );

                $this->onboardingRepository->update($locked, [
                    'tenancy_id' => $tenancy->id,
                ]);
                $locked->refresh();
            }

            if (! $locked->isCompleted()) {
                $actor = OnboardingActor::current();
                $this->onboardingRepository->update($locked, [
                    'status' => OnboardingStatus::Completed->value,
                    'completed_at' => $locked->completed_at ?? now(),
                    'completed_by_type' => $locked->completed_by_type ?: $actor['type'],
                    'completed_by_id' => $locked->completed_by_id ?: $actor['id'],
                    'completed_by_name' => $locked->completed_by_name ?: $actor['name'],
                    'progress_percent' => 100,
                    'last_saved_at' => now(),
                    'last_saved_by_type' => $actor['type'],
                    'last_saved_by_id' => $actor['id'],
                    'last_saved_by_name' => $actor['name'],
                ]);
            }

            return $locked->refresh()->load($this->placementRelations());
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function editPayload(Tenant $tenant, Document $document): array
    {
        $submission = $this->requireEditableSubmission($tenant, $document);
        $onboarding = $submission->onboarding;
        $payload = $this->wizardPayload($tenant, $onboarding, (int) $submission->step_number, true);
        $payload['editingDocument'] = $document;
        $payload['editingSubmission'] = $submission;
        $payload['readOnly'] = false;

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $files
     */
    public function updateGeneratedDocument(Tenant $tenant, Document $document, array $input, array $files = []): Document
    {
        $submission = $this->requireEditableSubmission($tenant, $document);
        $onboarding = $submission->onboarding;
        $code = (string) $submission->document_code;

        $fields = $input['documents'][$code] ?? ($input['fields'] ?? []);
        $attachments = $files['attachments'][$code] ?? ($files['attachments'] ?? []);

        DB::transaction(function () use ($tenant, $onboarding, $code, $fields, $attachments, $input) {
            $locked = $this->onboardingRepository->lock((int) $onboarding->id);
            $this->assertLockVersion($locked, $input['lock_version'] ?? null);
            $locked->load($this->placementRelations());

            $this->persistDocument($tenant, $locked, $code, $fields, $attachments, false);

            $actor = OnboardingActor::current();
            $this->onboardingRepository->update($locked, [
                'last_saved_at' => now(),
                'last_saved_by_type' => $actor['type'],
                'last_saved_by_id' => $actor['id'],
                'last_saved_by_name' => $actor['name'],
                'lock_version' => ((int) $locked->lock_version) + 1,
            ]);
        });

        return DB::transaction(function () use ($tenant, $document, $onboarding, $code, $fields, $attachments) {
            $locked = $this->onboardingRepository->lock((int) $onboarding->id);
            $locked->load($this->placementRelations());

            $this->persistDocument($tenant, $locked, $code, $fields, $attachments, true, $document);
            $this->refreshProgress($locked->refresh()->load('submissions.document'));

            return $document->refresh();
        });
    }

    public function handleDocumentDeleted(Document $document): void
    {
        $submission = $this->onboardingRepository->submissionByDocumentId((int) $document->id);
        if (! $submission) {
            return;
        }

        $this->onboardingRepository->updateSubmission($submission, [
            'document_id' => null,
            'status' => OnboardingDocumentStatus::RequiresAttention->value,
            'completed_at' => null,
        ]);

        $onboarding = $submission->onboarding;
        if ($onboarding) {
            $this->onboardingRepository->update($onboarding, [
                'status' => OnboardingStatus::InProgress->value,
                'progress_percent' => min(99, (int) $onboarding->progress_percent),
            ]);
            $this->refreshProgress($onboarding->refresh()->load('submissions'));
        }
    }

    public function guidancePdf(): string
    {
        $path = $this->catalog->guidancePdfPath();
        abort_unless(is_file($path), 404);

        return $path;
    }

    public function missingPersonPhotoDataUri(Tenant $tenant): ?string
    {
        $rh5 = $this->onboardingRepository->submissionForTenant($tenant, 'RH5');
        $photo = is_array($rh5?->attachments) ? ($rh5->attachments['resident_photo'] ?? null) : null;

        if (is_array($photo) && ! empty($photo['path'])) {
            return $this->documentGenerationService->storedImageDataUri((string) $photo['path']);
        }

        $rh22 = $this->onboardingRepository->submissionForTenant($tenant, 'RH22');
        $idPhoto = is_array($rh22?->attachments) ? ($rh22->attachments['ID-6'] ?? null) : null;

        if (! is_array($idPhoto) || empty($idPhoto['path'])) {
            return null;
        }

        $mime = strtolower((string) ($idPhoto['mime_type'] ?? ''));
        if ($mime !== '' && ! str_starts_with($mime, 'image/')) {
            return null;
        }

        return $this->documentGenerationService->storedImageDataUri((string) $idPhoto['path']);
    }

    public function attachment(Tenant $tenant, string $code, string $item, bool $download = false): StreamedResponse
    {
        $submission = $this->onboardingRepository->submissionForTenant($tenant, $code);
        abort_unless($submission !== null, 404);

        $attachments = is_array($submission->attachments) ? $submission->attachments : [];
        $file = $attachments[$item] ?? null;
        abort_unless(is_array($file) && isset($file['path']), 404);

        $disk = Storage::disk((string) config('documents.disk', 'local'));
        abort_unless($disk->exists((string) $file['path']), 404);

        $name = (string) ($file['original_name'] ?? $item);
        $headers = [
            'Content-Type' => (string) ($file['mime_type'] ?? 'application/octet-stream'),
        ];

        return $download
            ? $disk->download((string) $file['path'], $name, $headers)
            : $disk->response((string) $file['path'], $name, $headers + [
                'Content-Disposition' => 'inline; filename="'.$name.'"',
            ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function stepper(TenantOnboarding $onboarding): array
    {
        $onboarding->loadMissing('submissions');
        $items = [];

        foreach ($this->catalog->steps() as $step) {
            $items[] = [
                'number' => (int) $step['number'],
                'code' => (string) $step['code'],
                'name' => (string) $step['name'],
                'status' => $this->stepStatus($onboarding, (int) $step['number']),
                'locked' => $this->isStepLocked($onboarding, (int) $step['number']),
            ];
        }

        return $items;
    }

    public function canComplete(TenantOnboarding $onboarding): bool
    {
        return $this->missingForCompletion($onboarding) === [];
    }

    /**
     * What still stops completion, in step order. Keys are "missing.{step}.{code}".
     *
     * @return array<string, string>
     */
    private function missingForCompletion(TenantOnboarding $onboarding): array
    {
        $onboarding->loadMissing('submissions.document');
        $missing = [];
        $undecided = [];

        foreach (['rh10_concerns' => [4, 'RH9', 'Risk Assessment'], 'rh6_no_benefit_month' => [9, 'RH6', 'Income Form']] as $decision => [$step, $code, $name]) {
            if ($onboarding->decision($decision) === null) {
                $missing["missing.{$step}.{$decision}"] = "{$code} {$name}: the Yes / No question is not answered.";
                $undecided[] = $decision;
            }
        }

        foreach ($onboarding->submissions->sortBy('step_number') as $submission) {
            if (! $this->countsTowardProgress($submission)) {
                continue;
            }

            if ($submission->status === OnboardingDocumentStatus::Completed && $submission->document_id !== null) {
                continue;
            }

            $code = (string) $submission->document_code;
            $catalog = $this->catalog->documentByCode($code) ?? [];
            if (in_array($catalog['decision'] ?? null, $undecided, true)) {
                continue;
            }

            $missing["missing.{$submission->step_number}.{$code}"] = trim($code.' '.($catalog['name'] ?? '')).' is not completed.';
        }

        uksort($missing, static fn (string $a, string $b): int => (int) explode('.', $a)[1] <=> (int) explode('.', $b)[1]);

        return $missing;
    }

    private function persistDecisions(TenantOnboarding $onboarding, array $input): void
    {
        $updates = [];

        foreach (['rh10_concerns', 'rh6_no_benefit_month'] as $key) {
            if (! array_key_exists($key, $input)) {
                continue;
            }

            $value = $input[$key];
            if ($value === null || $value === '') {
                continue;
            }

            if (! in_array($value, ['yes', 'no'], true)) {
                throw ValidationException::withMessages([
                    $key => 'Select Yes or No.',
                ]);
            }

            $updates[$key] = $value;
        }

        if ($updates !== []) {
            $this->onboardingRepository->update($onboarding, $updates);
            $onboarding->fill($updates);
        }
    }

    private function persistDocument(
        Tenant $tenant,
        TenantOnboarding $onboarding,
        string $code,
        mixed $rawFields,
        mixed $rawFiles,
        bool $complete,
        ?Document $existingDocument = null,
    ): void {
        $submission = $this->onboardingRepository->submissionByCode($onboarding, $code);
        $catalog = $this->catalog->documentByCode($code);

        if (! $submission || ! is_array($catalog)) {
            return;
        }

        if (($catalog['role'] ?? '') === 'guidance') {
            return;
        }

        if ($submission->applicability === OnboardingApplicability::NotApplicable->value
            || $submission->applicability === OnboardingApplicability::PendingDecision->value) {
            if ($complete && $submission->applicability === OnboardingApplicability::PendingDecision->value) {
                throw ValidationException::withMessages([
                    ($catalog['decision'] ?? 'decision') => 'Answer this question before continuing.',
                ]);
            }

            return;
        }

        $template = DocumentTemplateKey::from((string) $submission->template_key);
        $incoming = is_array($rawFields) ? $rawFields : [];
        if (isset($incoming['fields']) && is_array($incoming['fields'])) {
            $incoming = $incoming['fields'];
        }
        $merged = $this->documentGenerationService->mergeFieldValues($template, $incoming);
        $existingData = is_array($submission->form_data) ? $submission->form_data : [];
        $formData = $existingData;
        $posted = $incoming !== [];

        foreach ($this->documentDefinitions($template, $code) as $key => $definition) {
            $type = (string) ($definition['type'] ?? 'text');

            if ($type === 'file') {
                if (! array_key_exists($key, $formData)) {
                    $formData[$key] = $existingData[$key] ?? '';
                }

                continue;
            }

            if (array_key_exists($key, $incoming) || ($complete && $posted && $type === 'checkboxes')) {
                if (array_key_exists($key, $merged)) {
                    $formData[$key] = $merged[$key];
                } else {
                    $raw = $incoming[$key] ?? '';
                    $formData[$key] = is_scalar($raw) ? trim((string) $raw) : '';
                }
            } elseif (! array_key_exists($key, $formData)) {
                $formData[$key] = $merged[$key] ?? '';
            }

            if ($this->documentGenerationService->isSignatureFieldKey((string) $key)
                && (! is_string($formData[$key] ?? null) || $formData[$key] === '')
                && ! $complete) {
                $formData[$key] = $existingData[$key] ?? '';
            }
        }

        foreach ($formData as $key => $value) {
            if ($value === '') {
                $formData[$key] = null;
            }
        }

        $formData = $this->clearDrawnSignatures($template, $code, $formData);
        $formData['include_signature'] = $this->includeSignatureRequested($tenant, $incoming, $existingData, $posted);

        $attachments = $this->storeAttachments($tenant, $onboarding, $submission, $rawFiles);
        if ($code === 'RH5' && isset($attachments['resident_photo']['path'])) {
            $formData['resident_photo'] = (string) $attachments['resident_photo']['path'];
        }
        $this->validateFields($tenant, $template, $formData, $complete, $code, $attachments);

        $actor = OnboardingActor::current();
        $hasContent = $this->hasAnyContent($formData) || $attachments !== [];
        $status = $hasContent ? OnboardingDocumentStatus::InProgress : OnboardingDocumentStatus::NotStarted;
        $completedAt = null;
        $existingAttachments = is_array($submission->attachments) ? $submission->attachments : [];

        if (! $complete
            && $submission->status === OnboardingDocumentStatus::Completed
            && $this->sameStoredState($existingData, $formData)
            && $this->sameStoredState($existingAttachments, $attachments)
        ) {
            $status = OnboardingDocumentStatus::Completed;
            $completedAt = $submission->completed_at;
        }

        $payload = [
            'form_data' => $formData,
            'attachments' => $attachments,
            'status' => $status->value,
            'completed_at' => $completedAt,
            'last_saved_at' => now(),
            'updated_by_type' => $actor['type'],
            'updated_by_id' => $actor['id'],
            'updated_by_name' => $actor['name'],
        ];

        $this->onboardingRepository->updateSubmission($submission, $payload);

        if ($complete) {
            try {
                $document = $this->generateOrReplacePdf($tenant, $onboarding, $submission->refresh(), $template, $formData, $existingDocument);
            } catch (\Throwable $exception) {
                $this->onboardingRepository->updateSubmission($submission, [
                    'status' => OnboardingDocumentStatus::RequiresAttention->value,
                    'completed_at' => null,
                ]);

                throw $exception;
            }

            $this->onboardingRepository->updateSubmission($submission, [
                'document_id' => $document->id,
                'status' => OnboardingDocumentStatus::Completed->value,
                'completed_at' => now(),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $formData
     */
    private function generateOrReplacePdf(
        Tenant $tenant,
        TenantOnboarding $onboarding,
        OnboardingDocumentSubmission $submission,
        DocumentTemplateKey $template,
        array $formData,
        ?Document $existingDocument = null,
    ): Document {
        $includeSignature = ! empty($formData['include_signature']) && $tenant->hasSignature();
        $attachments = is_array($submission->attachments) ? $submission->attachments : [];
        if ($submission->document_code === 'RH5' && isset($attachments['resident_photo']['path'])) {
            $formData['resident_photo'] = (string) $attachments['resident_photo']['path'];
        }
        $pdf = $this->documentGenerationService->generatePdf($template, $formData, $tenant, $includeSignature);
        if (! is_string($pdf) || ! str_starts_with($pdf, '%PDF')) {
            throw new \RuntimeException('PDF generation failed.');
        }
        $document = $existingDocument ?? $submission->document;

        if ($document) {
            $updated = $this->documentService->replaceGenerated($document, $pdf);
            $updated->forceFill([
                'template_key' => $template->value,
                'reference_code' => $submission->document_code,
                'onboarding_submission_id' => $submission->id,
            ])->save();

            return $updated->refresh();
        }

        return $this->documentService->storeGenerated(
            $tenant,
            $pdf,
            $this->documentGenerationService->filenameFor($template, $tenant),
            'application/pdf',
            [
                'template_key' => $template->value,
                'reference_code' => $submission->document_code,
                'onboarding_submission_id' => $submission->id,
                'name' => $template->filenamePrefix(),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $formData
     * @param  array<string, mixed>  $attachments
     */
    private function validateFields(Tenant $tenant, DocumentTemplateKey $template, array $formData, bool $complete, string $code, array $attachments = []): void
    {
        $rules = [];
        $attributes = [];

        foreach ($this->documentDefinitions($template, $code) as $key => $definition) {
            $type = (string) ($definition['type'] ?? 'text');
            $required = $complete && $type !== 'signature' && (bool) ($definition['required'] ?? false);
            $attributes[$key] = (string) $definition['label'];

            if ($type === 'checkboxes') {
                $rules[$key] = [$required ? 'required' : 'nullable', 'array'];
                $allowed = array_values(array_unique(array_merge(
                    array_map('strval', array_keys($definition['options'] ?? [])),
                    array_map('strval', array_values($definition['options'] ?? []))
                )));
                $rules[$key.'.*'] = ['string', Rule::in($allowed)];

                continue;
            }

            if ($type === 'score_row') {
                $rules[$key] = ['nullable', 'array'];
                $rules[$key.'.*'] = ['nullable', 'string', 'max:255'];

                continue;
            }

            if ($type === 'signature') {
                $rules[$key] = ['nullable', 'string', 'max:400000'];

                continue;
            }

            if ($type === 'file') {
                $rules[$key] = ['nullable', 'string', 'max:500'];

                continue;
            }

            $fieldRules = [$required ? 'required' : 'nullable', 'string'];
            if ($type === 'textarea') {
                $fieldRules[] = 'max:10000';
            } elseif (in_array($type, ['select', 'radio'], true) && ! empty($definition['options'])) {
                $fieldRules[] = Rule::in(array_map('strval', array_keys($definition['options'])));
            } elseif ($type === 'date') {
                $fieldRules[] = 'date';
            } else {
                $fieldRules[] = 'max:500';
            }
            $rules[$key] = $fieldRules;
        }

        $validator = Validator::make($formData, $rules, [], $attributes);

        if ($complete) {
            $validator->after(function ($validator) use ($tenant, $formData, $template, $code, $attachments, $attributes): void {
                if ($code === 'RH9') {
                    foreach (config('onboarding.rh9_required_initial_scores', []) as $scoreKey) {
                        $initial = is_array($formData[$scoreKey] ?? null) ? ($formData[$scoreKey]['initial'] ?? '') : '';
                        if (! is_string($initial) || trim($initial) === '') {
                            $validator->errors()->add($scoreKey.'.initial', 'Enter the initial score for '.($attributes[$scoreKey] ?? $scoreKey).'.');
                        }
                    }
                }

                if (! empty($formData['include_signature']) && ! $tenant->hasSignature()) {
                    $validator->errors()->add(
                        'include_signature',
                        TenantSignatureService::MISSING_MESSAGE
                    );
                }

                if ($code === 'RH22') {
                    foreach ($this->rh22CompletionErrors($formData, $attachments) as $field => $message) {
                        $validator->errors()->add($field, $message);
                    }
                }
            });
        } elseif (! empty($formData['include_signature']) && ! $tenant->hasSignature()) {
            $validator->after(function ($validator): void {
                $validator->errors()->add(
                    'include_signature',
                    TenantSignatureService::MISSING_MESSAGE
                );
            });
        }

        if ($validator->fails()) {
            $messages = [];
            foreach ($validator->errors()->messages() as $field => $errors) {
                $errors = array_map(static fn (string $error): string => $code.': '.$error, $errors);

                if (str_starts_with((string) $field, 'attachments.')) {
                    $messages['attachments.'.$code.'.'.substr((string) $field, strlen('attachments.'))] = $errors;

                    continue;
                }

                $messages['documents.'.$code.'.'.$field] = $errors;
            }

            throw ValidationException::withMessages($messages);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function storeAttachments(
        Tenant $tenant,
        TenantOnboarding $onboarding,
        OnboardingDocumentSubmission $submission,
        mixed $rawFiles,
    ): array {
        $existing = is_array($submission->attachments) ? $submission->attachments : [];
        $rawFiles = is_array($rawFiles) ? $rawFiles : [];

        if ($submission->document_code === 'RH22') {
            $existing = $this->storeNamedAttachments(
                $tenant,
                $submission,
                $rawFiles,
                $this->catalog->idDocumentItems(),
                ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
                'Upload a PDF or image up to 10MB for ',
            );
        }

        if ($submission->document_code === 'RH5') {
            $existing = $this->storeNamedAttachments(
                $tenant,
                $submission,
                $rawFiles,
                ['resident_photo' => 'Photo of Resident'],
                ['jpg', 'jpeg', 'png', 'webp'],
                'Upload a passport-style photo (JPG, PNG or WEBP up to 10MB) for ',
            );

            if (! isset($existing['resident_photo']['path'])) {
                $copied = $this->copyRh22Photo($tenant, $onboarding, $submission);
                if ($copied !== null) {
                    $existing['resident_photo'] = $copied;
                }
            }
        }

        return $existing;
    }

    /**
     * @param  array<string, mixed>  $rawFiles
     * @param  array<string, string>  $items
     * @param  list<string>  $allowed
     * @return array<string, mixed>
     */
    private function storeNamedAttachments(
        Tenant $tenant,
        OnboardingDocumentSubmission $submission,
        array $rawFiles,
        array $items,
        array $allowed,
        string $errorPrefix,
    ): array {
        $existing = is_array($submission->attachments) ? $submission->attachments : [];
        $disk = (string) config('documents.disk', 'local');

        foreach ($items as $item => $label) {
            $file = $rawFiles[$item] ?? null;
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $extension = strtolower((string) $file->getClientOriginalExtension());
            if (! in_array($extension, $allowed, true) || $file->getSize() > 10240 * 1024) {
                throw ValidationException::withMessages([
                    'attachments.'.$submission->document_code.'.'.$item => $errorPrefix.$label.'.',
                ]);
            }

            if (isset($existing[$item]['path'])) {
                Storage::disk($disk)->delete((string) $existing[$item]['path']);
            }

            $path = $file->store('documents/tenant/'.$tenant->id.'/onboarding/'.$submission->id, $disk);
            $existing[$item] = [
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                'size' => $file->getSize() ?: 0,
            ];
        }

        return $existing;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function copyRh22Photo(Tenant $tenant, TenantOnboarding $onboarding, OnboardingDocumentSubmission $submission): ?array
    {
        $rh22 = $this->onboardingRepository->submissionByCode($onboarding, 'RH22');
        $photo = is_array($rh22?->attachments) ? ($rh22->attachments['ID-6'] ?? null) : null;

        if (! is_array($photo) || empty($photo['path'])) {
            return null;
        }

        $mime = strtolower((string) ($photo['mime_type'] ?? ''));
        $extension = strtolower(pathinfo((string) ($photo['original_name'] ?? $photo['path']), PATHINFO_EXTENSION));
        if (! str_starts_with($mime, 'image/') && ! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }

        $disk = (string) config('documents.disk', 'local');
        $storage = Storage::disk($disk);
        if (! $storage->exists((string) $photo['path'])) {
            return null;
        }

        $target = 'documents/tenant/'.$tenant->id.'/onboarding/'.$submission->id.'/resident-photo.'.$extension;
        $storage->copy((string) $photo['path'], $target);

        return [
            'path' => $target,
            'original_name' => (string) ($photo['original_name'] ?? 'ID-6 Photo of Tenant'),
            'mime_type' => (string) ($photo['mime_type'] ?? 'image/jpeg'),
            'size' => (int) ($photo['size'] ?? 0),
            'source' => 'RH22 ID-6',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formState(Tenant $tenant, TenantOnboarding $onboarding, string $code, bool $editDocument): array
    {
        $catalog = $this->catalog->documentByCode($code) ?? [];
        $submission = $onboarding->submissions->firstWhere('document_code', $code);
        $template = DocumentTemplateKey::tryFrom((string) ($catalog['key'] ?? ''));
        $role = (string) ($catalog['role'] ?? 'form');

        $values = [];
        $meta = [];

        if ($template && $role !== 'guidance') {
            $resolved = $this->documentGenerationService->resolveFields(
                $template,
                $tenant,
                $onboarding->placementProperty(),
                $onboarding->placementTenancy(),
            );
            $values = $this->applyTenantPrefill($resolved['values'], $resolved['meta'], $tenant);
            $meta = $resolved['meta'];
            foreach ($this->catalog->signatureFields($code) as $key => $definition) {
                $meta[$key] = $definition;
                $values[$key] = $values[$key] ?? '';
            }
            $saved = is_array($submission?->form_data) ? $submission->form_data : [];

            foreach ($saved as $key => $value) {
                if (! array_key_exists($key, $meta) && ! array_key_exists($key, $values)) {
                    continue;
                }

                // Drafts saved before the bank details were set keep picking them up.
                if (in_array($key, ['account_name', 'sort_code', 'account_number'], true) && blank($value)) {
                    continue;
                }

                $values[$key] = $value ?? (in_array(($meta[$key]['type'] ?? ''), ['checkboxes', 'score_row'], true) ? [] : '');
                if (isset($meta[$key])) {
                    $meta[$key]['status'] = 'editable';
                }
            }

            $values = $this->applyStaffPrefill($values, $meta, $saved);
            $values['include_signature'] = $this->includeSignatureDefault($tenant, $template, $submission, $saved['include_signature'] ?? null);

            $old = old('documents.'.$code);
            if (is_array($old)) {
                $values = array_merge($values, $old, ['include_signature' => ! empty($old['include_signature'])]);
            }
        }

        return [
            'catalog' => $catalog,
            'submission' => $submission,
            'template' => $template,
            'role' => $role,
            'values' => $values,
            'meta' => $meta,
            'include_signature' => (bool) ($values['include_signature'] ?? false),
            'decision_key' => $catalog['decision'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, array<string, mixed>>  $meta
     * @return array<string, mixed>
     */
    private function applyTenantPrefill(array $values, array $meta, Tenant $tenant): array
    {
        $dob = $tenant->date_of_birth?->format('Y-m-d') ?? '';
        $ni = (string) ($tenant->national_insurance_number ?? '');

        foreach ($meta as $key => $definition) {
            $current = $values[$key] ?? '';
            if ($this->isFilled($current)) {
                continue;
            }

            $label = strtolower((string) ($definition['label'] ?? $key));
            if (($key === 'date_of_birth' || str_contains($label, 'date of birth')) && $dob !== '') {
                $values[$key] = $dob;
            } elseif ((in_array($key, ['ni_number', 'national_insurance_number'], true) || str_contains($label, 'national insurance')) && $ni !== '') {
                $values[$key] = $ni;
            }
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, array<string, mixed>>  $meta
     * @param  array<string, mixed>  $saved
     * @return array<string, mixed>
     */
    private function applyStaffPrefill(array $values, array &$meta, array $saved = []): array
    {
        $actor = OnboardingActor::current();
        $staffKeys = [
            'support_worker_name',
            'support_worker',
            'completed_by',
            'staff_name',
            'name_of_support_worker',
        ];

        foreach ($staffKeys as $key) {
            if (array_key_exists($key, $saved)) {
                continue;
            }

            if (isset($meta[$key]) && (! isset($values[$key]) || $values[$key] === '')) {
                $values[$key] = $actor['name'];
                $meta[$key]['status'] = 'prefilled';
            }
        }

        return $values;
    }

    private function syncApplicability(TenantOnboarding $onboarding): void
    {
        $onboarding->loadMissing('submissions');

        foreach ($onboarding->submissions as $submission) {
            $catalog = $this->catalog->documentByCode((string) $submission->document_code);
            $role = (string) ($catalog['role'] ?? 'form');

            if ($role === 'guidance') {
                $this->onboardingRepository->updateSubmission($submission, [
                    'applicability' => OnboardingApplicability::Guidance->value,
                    'status' => OnboardingDocumentStatus::NotApplicable->value,
                ]);

                continue;
            }

            if ($role !== 'conditional') {
                continue;
            }

            $decisionKey = (string) ($catalog['decision'] ?? '');
            $decision = $onboarding->decision($decisionKey);

            if ($decision === null) {
                $status = $submission->status === OnboardingDocumentStatus::Completed
                    ? OnboardingDocumentStatus::RequiresAttention
                    : $submission->status;
                $this->onboardingRepository->updateSubmission($submission, [
                    'applicability' => OnboardingApplicability::PendingDecision->value,
                    'status' => $status->value,
                ]);

                continue;
            }

            if ($decision === 'yes') {
                $status = $submission->status === OnboardingDocumentStatus::NotApplicable
                    ? ($this->hasAnyContent(is_array($submission->form_data) ? $submission->form_data : [])
                        ? OnboardingDocumentStatus::InProgress
                        : OnboardingDocumentStatus::NotStarted)
                    : $submission->status;
                $this->onboardingRepository->updateSubmission($submission, [
                    'applicability' => OnboardingApplicability::Applicable->value,
                    'status' => $status->value,
                ]);

                continue;
            }

            $this->onboardingRepository->updateSubmission($submission, [
                'applicability' => OnboardingApplicability::NotApplicable->value,
                'status' => OnboardingDocumentStatus::NotApplicable->value,
            ]);
        }
    }

    private function refreshProgress(TenantOnboarding $onboarding): void
    {
        $this->reopenRh22WithoutRequiredIds($onboarding);
        $onboarding->load('submissions');
        $applicable = 0;
        $completed = 0;
        $completedSteps = [];

        foreach ($onboarding->submissions as $submission) {
            if (! $this->countsTowardProgress($submission)) {
                continue;
            }
            $applicable++;
            if ($submission->status === OnboardingDocumentStatus::Completed) {
                $completed++;
            }
        }

        foreach ($this->catalog->steps() as $step) {
            if ($this->stepStatus($onboarding, (int) $step['number']) === OnboardingDocumentStatus::Completed) {
                $completedSteps[] = (int) $step['number'];
            }
        }

        $percent = $applicable > 0 ? (int) round(($completed / $applicable) * 100) : 0;
        $ready = $this->canComplete($onboarding->refresh()->load('submissions'));

        $updates = [
            'progress_percent' => $ready ? 100 : min(99, $percent),
            'completed_steps' => $completedSteps,
        ];

        if ($onboarding->isCompleted() && ! $ready) {
            $updates['status'] = OnboardingStatus::InProgress->value;
        }

        if (! $onboarding->isCompleted() && $ready) {
            $updates['progress_percent'] = 100;
        }

        $this->onboardingRepository->update($onboarding, $updates);
    }

    private function stepStatus(TenantOnboarding $onboarding, int $stepNumber): OnboardingDocumentStatus
    {
        $onboarding->loadMissing('submissions');
        $step = $this->catalog->step($stepNumber);
        if ($step === null) {
            return OnboardingDocumentStatus::NotStarted;
        }

        if (! empty($step['decision']) && $onboarding->decision((string) $step['decision']) === null && (int) $step['number'] === 9) {
            return OnboardingDocumentStatus::NotStarted;
        }

        $relevant = [];
        foreach ($onboarding->submissions as $submission) {
            if ((int) $submission->step_number !== $stepNumber) {
                continue;
            }
            if ($submission->applicability === OnboardingApplicability::Guidance->value) {
                continue;
            }
            $relevant[] = $submission;
        }

        if ($relevant === []) {
            return OnboardingDocumentStatus::NotApplicable;
        }

        $statuses = array_map(fn (OnboardingDocumentSubmission $item) => $item->status, $relevant);

        if (in_array(OnboardingDocumentStatus::RequiresAttention, $statuses, true)) {
            return OnboardingDocumentStatus::RequiresAttention;
        }

        $pending = collect($relevant)->contains(
            fn (OnboardingDocumentSubmission $item) => $item->applicability === OnboardingApplicability::PendingDecision->value
        );
        if ($pending) {
            $started = collect($relevant)->contains(
                fn (OnboardingDocumentSubmission $item) => in_array($item->status, [
                    OnboardingDocumentStatus::InProgress,
                    OnboardingDocumentStatus::Completed,
                ], true)
            );

            return $started ? OnboardingDocumentStatus::InProgress : OnboardingDocumentStatus::NotStarted;
        }

        $needed = array_values(array_filter(
            $relevant,
            fn (OnboardingDocumentSubmission $item) => $item->applicability === OnboardingApplicability::Applicable->value
        ));

        if ($needed === []) {
            return OnboardingDocumentStatus::NotApplicable;
        }

        if (collect($needed)->every(fn (OnboardingDocumentSubmission $item) => $item->status === OnboardingDocumentStatus::Completed)) {
            return OnboardingDocumentStatus::Completed;
        }

        if (collect($needed)->contains(fn (OnboardingDocumentSubmission $item) => in_array($item->status, [
            OnboardingDocumentStatus::InProgress,
            OnboardingDocumentStatus::Completed,
        ], true))) {
            return OnboardingDocumentStatus::InProgress;
        }

        return OnboardingDocumentStatus::NotStarted;
    }

    private function assertStepComplete(TenantOnboarding $onboarding, int $stepNumber): void
    {
        $onboarding->load('submissions');
        $step = $this->catalog->step($stepNumber);

        if (! empty($step['decision']) && $onboarding->decision((string) $step['decision']) === null) {
            throw ValidationException::withMessages([
                $step['decision'] => 'Answer this question before continuing.',
            ]);
        }

        if ((int) $stepNumber === 4 && $onboarding->decision('rh10_concerns') === null) {
            throw ValidationException::withMessages([
                'rh10_concerns' => 'Answer this question before continuing.',
            ]);
        }

        foreach ($onboarding->submissions as $submission) {
            if ((int) $submission->step_number !== $stepNumber) {
                continue;
            }
            if (! $this->countsTowardProgress($submission)) {
                continue;
            }
            if ($submission->status !== OnboardingDocumentStatus::Completed) {
                throw ValidationException::withMessages([
                    'documents.'.$submission->document_code => 'Complete '.$submission->document_code.' before continuing.',
                ]);
            }
        }
    }

    private function nextApplicableStep(TenantOnboarding $onboarding, int $current): int
    {
        return min($this->catalog->stepCount(), $current + 1);
    }

    private function countsTowardProgress(OnboardingDocumentSubmission $submission): bool
    {
        return $submission->applicability === OnboardingApplicability::Applicable->value
            || $submission->applicability === OnboardingApplicability::PendingDecision->value;
    }

    private function requirePlacement(TenantOnboarding $onboarding): void
    {
        $onboarding->loadMissing(['tenancy.property', 'tenancy.room', 'property', 'room']);

        if ($onboarding->placementProperty() === null) {
            throw ValidationException::withMessages([
                'tenant' => 'Choose a property and start Onboard to property before continuing.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $formData
     * @param  array<string, mixed>  $attachments
     * @return array<string, string>
     */
    private function rh22CompletionErrors(array $formData, array $attachments): array
    {
        $errors = [];
        $completed = is_array($formData['documents_completed'] ?? null)
            ? array_map('strval', $formData['documents_completed'])
            : [];
        $tickedCount = 0;

        foreach ($this->catalog->idDocumentItems() as $item => $label) {
            $ticked = in_array((string) $item, $completed, true)
                || in_array((string) $label, $completed, true)
                || in_array($item.' '.$label, $completed, true);

            if (! $ticked) {
                continue;
            }

            $tickedCount++;
            $saved = $attachments[$item] ?? null;
            if (! is_array($saved) || empty($saved['path'])) {
                $errors['attachments.'.$item] = 'Upload '.$item.' · '.$label.' before continuing. Ticked ID documents must be saved.';
            }
        }

        if ($tickedCount === 0) {
            $errors['documents_completed'] = 'Tick at least one ID document and upload its file before continuing.';
        }

        return $errors;
    }

    private function reopenRh22WithoutRequiredIds(TenantOnboarding $onboarding): void
    {
        $onboarding->loadMissing('submissions');
        $submission = $onboarding->submissions->firstWhere('document_code', 'RH22');

        if (! $submission || $submission->status !== OnboardingDocumentStatus::Completed) {
            return;
        }

        $formData = is_array($submission->form_data) ? $submission->form_data : [];
        $attachments = is_array($submission->attachments) ? $submission->attachments : [];

        if ($this->rh22CompletionErrors($formData, $attachments) === []) {
            return;
        }

        $this->onboardingRepository->updateSubmission($submission, [
            'status' => OnboardingDocumentStatus::InProgress->value,
            'completed_at' => null,
        ]);
        $onboarding->unsetRelation('submissions');
    }

    /**
     * @return list<string>
     */
    private function placementRelations(): array
    {
        return [
            'submissions.document',
            'tenancy.property',
            'tenancy.room',
            'property',
            'room',
            'tenant',
        ];
    }

    private function assertOwned(Tenant $tenant, TenantOnboarding $onboarding): void
    {
        abort_unless((int) $onboarding->tenant_id === (int) $tenant->id, 404);
    }

    private function assertLockVersion(TenantOnboarding $onboarding, mixed $version): void
    {
        if ($version === null || $version === '') {
            return;
        }

        if ((int) $version !== (int) $onboarding->lock_version) {
            throw ValidationException::withMessages([
                'lock_version' => 'This onboarding was updated elsewhere. Reload the page to continue.',
            ]);
        }
    }

    private function requireEditableSubmission(Tenant $tenant, Document $document): OnboardingDocumentSubmission
    {
        abort_unless(
            $document->documentable_type === $tenant->getMorphClass()
            && (int) $document->documentable_id === (int) $tenant->id,
            404
        );

        $submission = $this->onboardingRepository->submissionByDocumentId((int) $document->id);
        abort_unless($submission !== null, 404);
        abort_unless((int) $submission->onboarding?->tenant_id === (int) $tenant->id, 404);

        return $submission;
    }

    /**
     * @param  array<string, mixed>  $formData
     */
    private function hasAnyContent(array $formData): bool
    {
        foreach ($formData as $value) {
            if ($this->isFilled($value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function documentDefinitions(DocumentTemplateKey $template, string $code): array
    {
        return $this->documentGenerationService->fieldDefinitions($template) + $this->catalog->signatureFields($code);
    }

    /**
     * @param  array<string, mixed>  $formData
     * @return array<string, mixed>
     */
    private function clearDrawnSignatures(DocumentTemplateKey $template, string $code, array $formData): array
    {
        foreach ($this->documentDefinitions($template, $code) as $key => $definition) {
            if (($definition['type'] ?? '') !== 'signature' && ! $this->documentGenerationService->isSignatureFieldKey((string) $key)) {
                continue;
            }

            $formData[$key] = null;
        }

        return $formData;
    }

    /**
     * @param  array<string, mixed>  $incoming
     * @param  array<string, mixed>  $existingData
     * @return bool|null Null while there was no signature to choose, so a later one is included by default.
     */
    private function includeSignatureRequested(Tenant $tenant, array $incoming, array $existingData, bool $posted): ?bool
    {
        if (! $posted) {
            return isset($existingData['include_signature']) ? (bool) $existingData['include_signature'] : null;
        }

        $requested = filter_var($incoming['include_signature'] ?? false, FILTER_VALIDATE_BOOLEAN);

        return $requested || $tenant->hasSignature() ? $requested : null;
    }

    private function includeSignatureDefault(Tenant $tenant, DocumentTemplateKey $template, ?OnboardingDocumentSubmission $submission, mixed $saved): bool
    {
        if ($saved !== null || $submission?->status === OnboardingDocumentStatus::Completed) {
            return filter_var($saved, FILTER_VALIDATE_BOOLEAN);
        }

        return $this->documentGenerationService->includesSignatureByDefault($template, $tenant);
    }

    private function isFilled(mixed $value): bool
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                if ($this->isFilled($item)) {
                    return true;
                }
            }

            return false;
        }

        return is_string($value) ? trim($value) !== '' : filled($value);
    }

    /**
     * @param  array<string, mixed>  $left
     * @param  array<string, mixed>  $right
     */
    private function sameStoredState(array $left, array $right): bool
    {
        // "Not included" and "never asked" are the same document.
        $left['include_signature'] = ($left['include_signature'] ?? null) ?: null;
        $right['include_signature'] = ($right['include_signature'] ?? null) ?: null;

        return $this->normalizeStoredState($left) === $this->normalizeStoredState($right);
    }

    private function normalizeStoredState(mixed $value): mixed
    {
        if (! is_array($value)) {
            if ($value === null || $value === '') {
                return null;
            }

            return is_string($value) ? trim($value) : $value;
        }

        $normalized = [];
        foreach ($value as $key => $item) {
            $normalized[$key] = $this->normalizeStoredState($item);
        }
        ksort($normalized);

        return $normalized;
    }
}
