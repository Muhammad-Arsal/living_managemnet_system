{{-- Choose between the uploaded signature and one signed on screen. Changes save to the tenant record at once. --}}
@php
    $activeSource = $tenant->activeSignatureSource();
    $drawnUrl = $tenant->signatureUrlFrom(\App\Enums\SignatureSource::Drawn);
@endphp
<div class="lms-sign-panel" data-signature-panel data-signature-url="{{ panel_route('tenants.signature.update', $tenant) }}">
    <p class="text-muted small mb-2" data-signature-empty @if ($activeSource) hidden @endif>No signature is saved for this tenant yet.</p>
    <div class="lms-sign-options" role="group" aria-label="Signature to use on documents">
        @foreach (\App\Enums\SignatureSource::cases() as $source)
            @php
                $sourceUrl = $tenant->signatureUrlFrom($source);
                $isActive = $activeSource === $source;
            @endphp
            <button type="button"
                    class="lms-sign-option @if ($isActive) is-active @endif"
                    data-signature-use="{{ $source->value }}"
                    aria-pressed="{{ $isActive ? 'true' : 'false' }}"
                    @if (! $sourceUrl) hidden @endif>
                <span class="lms-sign-option__title">{{ $source->label() }}</span>
                <span class="lms-sign-option__image">
                    <img alt="{{ $source->label() }}" @if ($sourceUrl) src="{{ $sourceUrl }}" @endif>
                </span>
                <span class="lms-sign-option__state" data-signature-state>{{ $isActive ? 'In use' : 'Use this one' }}</span>
            </button>
        @endforeach
    </div>
    @include('backend::admin.partials.signature-pad', [
        'padSaveUrl' => panel_route('tenants.signature.store', $tenant),
        'padLabel' => $tenant->full_name,
        'padOpenLabel' => $drawnUrl ? 'Sign again' : 'Sign on screen',
        'padName' => null,
        'padId' => null,
        'padValue' => null,
        'padDisabled' => false,
        'padTenantLine' => false,
    ])
    <p class="lms-sign-panel__message" data-signature-message role="status" hidden></p>
</div>
