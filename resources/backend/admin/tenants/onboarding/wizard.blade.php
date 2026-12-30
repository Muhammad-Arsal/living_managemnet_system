@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Onboarding · '.$tenant->full_name)

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/admin/onboarding.css') }}?v={{ filemtime(public_path('css/admin/onboarding.css')) }}" />
@endsection

@php
    $completedCount = collect($steps)->filter(fn ($item) => $item['status'] === \App\Enums\OnboardingDocumentStatus::Completed || $item['status'] === \App\Enums\OnboardingDocumentStatus::NotApplicable)->count();
    $roomLabel = $tenancy?->locationLabel();
@endphp

@section('content')
    <div class="lms-onboard" id="lms-onboard" data-dirty-warning="{{ $readOnly ? '0' : '1' }}">
        <header class="lms-onboard__header">
            <div class="lms-onboard__identity">
                <a href="{{ panel_route('tenants.show', $tenant) }}" class="lms-page-header__back">
                    <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                    Tenant
                </a>
                <div>
                    <p class="lms-page-header__eyebrow">Tenant onboarding</p>
                    <h1 class="lms-onboard__title">{{ $tenant->full_name }}</h1>
                    <p class="lms-onboard__meta">
                        Ref #{{ $tenant->id }}
                        @if ($property)
                            · {{ $property->name }}
                            @if ($roomLabel) · {{ $roomLabel }} @endif
                        @endif
                        @if ($onboarding->move_in_on)
                            · move-in {{ $onboarding->move_in_on->format('d M Y') }}
                        @endif
                        @unless ($tenant->isCurrent())
                            · allocated on submit
                        @endunless
                    </p>
                </div>
            </div>
            <div class="lms-onboard__status">
                @include('backend::partials.onboarding-status-badge', ['tenant' => $tenant, 'status' => $onboarding->status])
                <div class="lms-onboard__progress" aria-label="Overall progress {{ $onboarding->progress_percent }} percent">
                    <div class="lms-onboard__progress-bar" style="width: {{ $onboarding->progress_percent }}%"></div>
                </div>
                <p class="lms-onboard__progress-label">{{ $onboarding->progress_percent }}% · {{ $completedCount }} of {{ count($steps) }} steps complete</p>
                <p class="lms-onboard__saved">
                    Last saved:
                    {{ $onboarding->last_saved_at?->timezone(config('app.timezone'))->format('d M Y H:i') ?? 'Not saved yet' }}
                </p>
            </div>
            @if ($readOnly)
                <a href="{{ panel_route('tenants.show', $tenant) }}" class="lms-filter-btn lms-filter-btn--ghost">Back to tenant</a>
            @else
                <button type="submit" class="lms-filter-btn lms-filter-btn--ghost" form="lms-onboard-form" name="intent" value="exit">Save &amp; Exit</button>
            @endif
        </header>

        <div class="lms-onboard__layout">
            <aside class="lms-onboard__stepper" aria-label="Onboarding steps">
                <ol>
                    @foreach ($steps as $item)
                        @php
                            $status = $item['status'];
                            $isCurrent = (int) $item['number'] === (int) $stepNumber;
                        @endphp
                        <li class="lms-onboard-step {{ $status->stepperClass() }} @if ($isCurrent) is-current @endif @if ($item['locked']) is-locked @endif">
                            @if ($item['locked'])
                            <span class="lms-onboard-step__link" aria-disabled="true" title="Complete RH22 ID Documents to unlock this step">
                            @else
                            <a class="lms-onboard-step__link" href="{{ panel_route('tenants.onboarding.show', ['tenant' => $tenant, 'step' => $item['number']]) }}"
                                    @unless ($readOnly) data-onboard-step-link @endunless
                               @if ($isCurrent) aria-current="step" @endif>
                            @endif
                                <span class="lms-onboard-step__num">{{ str_pad((string) $item['number'], 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="lms-onboard-step__body">
                                    <span class="lms-onboard-step__code">{{ $item['code'] }}</span>
                                    <span class="lms-onboard-step__name">{{ $item['name'] }}</span>
                                    <span class="lms-onboard-step__status">{{ $item['locked'] ? 'Locked' : $status->label() }}</span>
                                </span>
                            @if ($item['locked'])
                            </span>
                            @else
                            </a>
                            @endif
                        </li>
                    @endforeach
                </ol>
                @if ($history->count() > 1)
                    <div class="lms-onboard__history">
                        <h2>Previous onboarding</h2>
                        <ul>
                            @foreach ($history as $record)
                                @if ((int) $record->id === (int) $onboarding->id)
                                    @continue
                                @endif
                                <li>
                                    {{ $record->placementLabel() }}
                                    · {{ $record->status->label() }}
                                    @if ($record->completed_at)
                                        · {{ $record->completed_at->format('d M Y') }}
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </aside>

            <section class="lms-onboard__main">
                <div class="lms-onboard__dochead">
                    <p class="lms-page-header__eyebrow">Step {{ str_pad((string) $stepNumber, 2, '0', STR_PAD_LEFT) }} · {{ $step['code'] }}</p>
                    <h2>{{ $step['name'] }}</h2>
                    <p class="text-muted mb-0">
                        @if ($readOnly)
                            This onboarding is complete. Review the submitted {{ $step['code'] }} information below. To change a generated document, use Edit in the Documents section.
                        @else
                            Complete the original {{ $step['code'] }} form. You can save progress at any time, even if mandatory fields are still empty.
                        @endif
                    </p>
                    <p class="text-muted small mb-0 mt-2" data-onboard-saving hidden>Saving…</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <strong>Please review the following.</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($errors->getMessages() as $errorKey => $messages)
                                @foreach ($messages as $error)
                                    <li>
                                        {{ $error }}
                                        @if (preg_match('/^missing\.(\d+)\./', $errorKey, $match))
                                            <a class="alert-link" href="{{ panel_route('tenants.onboarding.show', ['tenant' => $tenant, 'step' => $match[1]]) }}">Go to step {{ $match[1] }}</a>
                                        @endif
                                    </li>
                                @endforeach
                            @endforeach
                        </ul>
                    </div>
                @endif

                @unless ($readOnly)
                    @include('backend::partials.staff-signature-notice')
                @endunless

                <form id="lms-onboard-form"
                      action="{{ panel_route('tenants.onboarding.save', ['tenant' => $tenant, 'step' => $stepNumber]) }}"
                      method="POST"
                      enctype="multipart/form-data"
                      novalidate
                      data-onboard-form>
                    @csrf
                    <input type="hidden" name="lock_version" value="{{ $onboarding->lock_version }}">
                    <input type="hidden" name="intent" value="save" data-onboard-intent>

                    @if ((int) $stepNumber === 4)
                        <div class="lms-onboard-card">
                            <div class="d-flex flex-wrap justify-content-between gap-2 align-items-start">
                                <div>
                                    <h3 class="h6 mb-1">RH8 · Risk Assessment Guidance</h3>
                                    <p class="text-muted small mb-0">Guidance only. Consult this chart while completing RH9. It does not need to be filled in and never blocks completion.</p>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" class="lms-filter-btn lms-filter-btn--ghost" data-bs-toggle="offcanvas" data-bs-target="#rh8GuidancePanel">
                                        <i class="iconify" data-icon="bx:bx-info-circle"></i>
                                        View Guidance
                                    </button>
                                    <a href="{{ panel_route('tenants.onboarding.guidance', $tenant) }}" class="lms-filter-btn lms-filter-btn--ghost" target="_blank" rel="noopener">
                                        Open original PDF
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if (! empty($step['decision']))
                        @php
                            $decisionKey = $step['decision'];
                            $decisionValue = old($decisionKey, $onboarding->decision($decisionKey));
                            $catalog = app(\App\Support\OnboardingCatalog::class);
                        @endphp
                        <fieldset class="lms-onboard-card">
                            <legend class="h6">{{ $catalog->decisionPrompt($decisionKey) }} <span class="text-danger">*</span></legend>
                            <p class="text-muted small">{{ $catalog->decisionHelp($decisionKey) }}</p>
                            <div class="lms-option-grid lms-option-grid--radio" role="radiogroup">
                                <label class="lms-option-chip">
                                    <input type="radio" name="{{ $decisionKey }}" value="yes" @checked($decisionValue === 'yes') data-onboard-decision="{{ $decisionKey }}" @disabled($readOnly)>
                                    <span>Yes</span>
                                </label>
                                <label class="lms-option-chip">
                                    <input type="radio" name="{{ $decisionKey }}" value="no" @checked($decisionValue === 'no') data-onboard-decision="{{ $decisionKey }}" @disabled($readOnly)>
                                    <span>No</span>
                                </label>
                            </div>
                            @error($decisionKey)
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </fieldset>
                    @endif

                    @foreach ($forms as $form)
                        @php
                            $code = $form['catalog']['code'] ?? '';
                            $role = $form['role'];
                            $submission = $form['submission'];
                            $showForm = $role === 'form'
                                || ($role === 'conditional' && (
                                    old($form['decision_key'], $onboarding->decision((string) $form['decision_key'])) === 'yes'
                                ));
                        @endphp

                        @if ($role === 'guidance')
                            @continue
                        @endif

                        @if ($role === 'conditional' && ! $showForm)
                            <div class="lms-onboard-card" data-conditional-panel="{{ $form['decision_key'] }}" hidden>
                                <p class="mb-0 text-muted">{{ $code }} will appear if you select Yes.</p>
                            </div>
                        @endif

                        <div class="lms-onboard-card @if ($role === 'conditional' && ! $showForm) d-none @endif"
                             data-document-panel="{{ $code }}"
                             @if ($role === 'conditional') data-conditional-form="{{ $form['decision_key'] }}" @endif>
                            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                                <div>
                                    <h3 class="h6 mb-1">{{ $code }} · {{ $form['catalog']['name'] ?? $form['template']?->label() }}</h3>
                                    <p class="text-muted small mb-0">{{ $form['template']?->description() }}</p>
                                </div>
                                @if ($submission)
                                    <span class="lms-badge {{ $submission->status->badgeClass() }}">
                                        <span class="lms-badge__dot"></span>{{ $submission->status->label() }}
                                    </span>
                                @endif
                            </div>

                            <div class="row g-3">
                                @include('backend::admin.documents.partials.form-intros', [
                                    'intros' => $form['template'] ? app(\App\Services\Admin\DocumentGenerationService::class)->introParagraphs($form['template']) : [],
                                ])
                                @foreach ($form['meta'] as $key => $meta)
                                    @if (in_array(($meta['type'] ?? ''), ['signature', 'file'], true))
                                        @continue
                                    @endif
                                    @include('backend::admin.tenants.documents.partials.field-input', [
                                        'key' => $key,
                                        'meta' => $meta,
                                        'fieldValues' => $form['values'],
                                        'fieldBag' => 'documents['.$code.']',
                                        'enforceRequired' => false,
                                        'readOnly' => $readOnly,
                                    ])
                                @endforeach
                            </div>

                            <div class="mt-4">
                                @include('backend::admin.tenants.documents.partials.include-signature', [
                                    'signatureFieldName' => 'documents['.$code.'][include_signature]',
                                    'signatureFieldId' => 'include_signature_'.$code,
                                    'signatureErrorKey' => 'documents.'.$code.'.include_signature',
                                    'includeSignatureChecked' => $form['include_signature'],
                                    'signatureAuto' => (bool) $form['template']?->carriesTenantSignature(),
                                    'readOnly' => $readOnly,
                                ])
                            </div>

                            @if ($code === 'RH5')
                                @php $savedPhoto = $submission?->attachments['resident_photo'] ?? null; @endphp
                                <div class="lms-onboard-uploads mt-4">
                                    <label class="form-label" for="attach_resident_photo">Photo of Resident: (Please ensure this is a Passport style Photo)</label>
                                    <input type="file" class="form-control" id="attach_resident_photo" name="attachments[RH5][resident_photo]" accept=".jpg,.jpeg,.png,.webp" @disabled($readOnly)>
                                    <p class="text-muted small mb-0 mt-1">Upload a passport-style photo. If RH22 already has ID-6 Photo of Tenant, that photo is used when no new file is chosen.</p>
                                    @if (is_array($savedPhoto))
                                        <div class="lms-passport-photo mt-2">
                                            <img src="{{ panel_route('tenants.onboarding.attachments.view', [$tenant, 'RH5', 'resident_photo']) }}" alt="Photo of Resident">
                                        </div>
                                        <p class="small text-muted mb-0 mt-1">
                                            Saved: {{ $savedPhoto['original_name'] ?? 'Uploaded photo' }}
                                            · <a href="{{ panel_route('tenants.onboarding.attachments.view', [$tenant, 'RH5', 'resident_photo']) }}" target="_blank" rel="noopener">Preview</a>
                                            · <a href="{{ panel_route('tenants.onboarding.attachments.download', [$tenant, 'RH5', 'resident_photo']) }}">Download</a>
                                        </p>
                                    @endif
                                    @error('attachments.RH5.resident_photo')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            @endif

                            @if ($code === 'RH22')
                                <div class="lms-onboard-uploads mt-4">
                                    <h4 class="h6">Supporting identification documents</h4>
                                    <p class="text-muted small">Tick at least one ID document and upload a saved copy of every ticked item. Save &amp; Continue stays blocked until those files are stored. Progress is kept if you leave and return.</p>
                                    @error('documents.RH22.documents_completed')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                    <div class="row g-3">
                                        @foreach (app(\App\Support\OnboardingCatalog::class)->idDocumentItems() as $item => $label)
                                            @php $savedFile = $submission?->attachments[$item] ?? null; @endphp
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="attach_{{ $item }}">{{ $item }} · {{ $label }}</label>
                                                <input type="file" class="form-control" id="attach_{{ $item }}" name="attachments[RH22][{{ $item }}]" accept=".pdf,.jpg,.jpeg,.png,.webp" @disabled($readOnly)>
                                                @if (is_array($savedFile))
                                                    <p class="small text-muted mb-0 mt-1">
                                                        Saved: {{ $savedFile['original_name'] ?? 'Uploaded file' }}
                                                        · <a href="{{ panel_route('tenants.onboarding.attachments.view', [$tenant, 'RH22', $item]) }}" target="_blank" rel="noopener">Preview</a>
                                                        · <a href="{{ panel_route('tenants.onboarding.attachments.download', [$tenant, 'RH22', $item]) }}">Download</a>
                                                    </p>
                                                @endif
                                                @error('attachments.RH22.'.$item)
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </form>
            </section>
        </div>

        <div class="lms-onboard__actions">
            @if ($stepNumber > 1)
                @if ($readOnly)
                    <a href="{{ panel_route('tenants.onboarding.show', ['tenant' => $tenant, 'step' => $stepNumber - 1]) }}" class="lms-filter-btn lms-filter-btn--ghost">Previous</a>
                @else
                    <button type="submit" class="lms-filter-btn lms-filter-btn--ghost" form="lms-onboard-form" name="intent" value="previous">Previous</button>
                @endif
            @else
                <span></span>
            @endif
            <div class="lms-onboard__actions-main">
                @if ($readOnly)
                    @if ($stepNumber < count($steps))
                        <a href="{{ panel_route('tenants.onboarding.show', ['tenant' => $tenant, 'step' => $stepNumber + 1]) }}" class="btn btn-primary">Next step</a>
                    @endif
                    <a href="{{ panel_route('tenants.edit', ['tenant' => $tenant, 'tab' => 'documents']) }}" class="lms-filter-btn lms-filter-btn--ghost">Open Documents</a>
                @else
                    <button type="submit" class="lms-filter-btn lms-filter-btn--ghost" form="lms-onboard-form" name="intent" value="save">Save Progress</button>
                    <button type="submit" class="lms-filter-btn lms-filter-btn--ghost" form="lms-onboard-form" name="intent" value="exit">Save &amp; Exit</button>
                    @if ($stepNumber < count($steps))
                        <button type="submit" class="btn btn-primary" form="lms-onboard-form" name="intent" value="continue">Save &amp; Continue</button>
                    @endif
                    @if ($canComplete || $stepNumber === count($steps))
                        <button type="submit" class="btn btn-success" form="lms-onboard-form" name="intent" value="complete">Complete Onboarding</button>
                    @endif
                @endif
            </div>
        </div>
    </div>

    @if ((int) $stepNumber === 4)
        <div class="offcanvas offcanvas-end lms-onboard-guidance" tabindex="-1" id="rh8GuidancePanel" aria-labelledby="rh8GuidanceLabel">
            <div class="offcanvas-header">
                <h2 class="offcanvas-title h5" id="rh8GuidanceLabel">RH8 Risk Assessment Guidance</h2>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body lms-onboard-guidance__body">
                @include('backend::admin.documents.templates.partials.rh8-guidance-body', [
                    'fields' => $guidanceFields ?? [],
                    'definitions' => $guidanceDefinitions ?? [],
                ])
            </div>
        </div>
    @endif
@endsection

@section('scripts')
    <script src="{{ asset('js/backend/signature-pad.js') }}?v={{ filemtime(public_path('js/backend/signature-pad.js')) }}"></script>
    <script src="{{ asset('js/backend/onboarding-wizard.js') }}?v={{ filemtime(public_path('js/backend/onboarding-wizard.js')) }}"></script>
@endsection
