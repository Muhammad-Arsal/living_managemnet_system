@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Edit document · '.$tenant->full_name)

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/admin/onboarding.css') }}?v={{ filemtime(public_path('css/admin/onboarding.css')) }}" />
@endsection

@php
    $submission = $editingSubmission;
    $code = $submission->document_code;
    $form = collect($forms)->firstWhere('catalog.code', $code) ?? ($forms[0] ?? null);
@endphp

@section('content')
    <div class="lms-onboard" id="lms-onboard">
        <header class="lms-onboard__header">
            <div>
                <a href="{{ panel_route('tenants.edit', ['tenant' => $tenant, 'tab' => 'documents']) }}" class="lms-page-header__back">
                    <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                    Documents
                </a>
                <h1 class="lms-onboard__title">Edit {{ $editingDocument->displayName() }}</h1>
                <p class="lms-onboard__meta">{{ $tenant->full_name }} · {{ $code }} · previously submitted fields are restored below</p>
            </div>
        </header>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @include('backend::partials.staff-signature-notice')

        <form id="lms-onboard-form"
              action="{{ panel_route('tenants.documents.generated.update', [$tenant, $editingDocument]) }}"
              method="POST"
              enctype="multipart/form-data"
              class="lms-onboard-card"
              novalidate>
            @csrf
            @method('PUT')
            <input type="hidden" name="intent" value="update">
            <input type="hidden" name="lock_version" value="{{ $onboarding->lock_version }}">

            <p class="text-muted">Updating this document regenerates the PDF. Tick the signature box if the tenant signature should appear on it.</p>

            @if ($form)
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
                            'enforceRequired' => true,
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
                    ])
                </div>
            @endif

            @if ($code === 'RH5')
                @php $savedPhoto = $submission?->attachments['resident_photo'] ?? null; @endphp
                <div class="mt-4">
                    <label class="form-label" for="attach_resident_photo">Photo of Resident: (Please ensure this is a Passport style Photo)</label>
                    <input type="file" class="form-control" id="attach_resident_photo" name="attachments[RH5][resident_photo]" accept=".jpg,.jpeg,.png,.webp">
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
                <div class="mt-4">
                    <h2 class="h6">Supporting identification documents</h2>
                    <p class="text-muted small">Tick at least one ID document and keep a saved file for every ticked item. Upload a replacement if needed.</p>
                    @foreach (app(\App\Support\OnboardingCatalog::class)->idDocumentItems() as $item => $label)
                        @php $savedFile = $submission?->attachments[$item] ?? null; @endphp
                        <div class="mb-2">
                            <label class="form-label" for="attach_{{ $item }}">{{ $item }} · {{ $label }}</label>
                            <input type="file" class="form-control" id="attach_{{ $item }}" name="attachments[RH22][{{ $item }}]" accept=".pdf,.jpg,.jpeg,.png,.webp">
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
            @endif

            <div class="d-flex flex-wrap gap-2 mt-4">
                <button type="submit" class="btn btn-primary">Update Document</button>
                <a href="{{ panel_route('tenants.edit', ['tenant' => $tenant, 'tab' => 'documents']) }}" class="lms-filter-btn lms-filter-btn--ghost">Cancel</a>
            </div>
        </form>
    </div>
@endsection

@section('scripts')
    <script src="{{ asset('js/backend/signature-pad.js') }}?v={{ filemtime(public_path('js/backend/signature-pad.js')) }}"></script>
    <script src="{{ asset('js/backend/onboarding-wizard.js') }}?v={{ filemtime(public_path('js/backend/onboarding-wizard.js')) }}"></script>
@endsection
