@php
    $tenant = $tenant ?? null;
    $uploadUrl = $tenant?->signatureUrlFrom(\App\Enums\SignatureSource::Upload);
    $drawnUrl = $tenant?->signatureUrlFrom(\App\Enums\SignatureSource::Drawn);
@endphp
<div class="property-form-section">
    <h6 class="property-form-section__title">Signature</h6>
    <p class="text-muted small">Sign on the screen or upload an image. The signature is then placed on this tenant’s documents automatically.</p>
    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <p class="form-label">Sign on screen</p>
            @if ($tenant)
                @include('backend::admin.partials.signature-panel')
                <div class="form-check mt-3" data-signature-remove-drawn @if (! $drawnUrl) hidden @endif>
                    <input class="form-check-input" type="checkbox" value="1" id="remove_drawn_signature" name="remove_drawn_signature" @checked(old('remove_drawn_signature'))>
                    <label class="form-check-label" for="remove_drawn_signature">Remove the signature signed on screen</label>
                </div>
            @else
                @include('backend::admin.partials.signature-pad', [
                    'padName' => 'drawn_signature',
                    'padId' => 'drawn_signature',
                    'padValue' => old('drawn_signature'),
                    'padLabel' => 'Tenant signature',
                ])
                @error('drawn_signature')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            @endif
        </div>
        <div class="col-12 col-xl-5">
            <label for="signature" class="form-label">{{ $uploadUrl ? 'Replace signature image' : 'Signature image' }}</label>
            <input type="file"
                class="form-control @error('signature') is-invalid @enderror"
                id="signature"
                name="signature"
                accept="image/jpeg,image/png,image/webp">
            <div class="form-text">JPG, PNG or WebP, up to 2 MB.</div>
            @error('signature')<div class="invalid-feedback">{{ $message }}</div>@enderror
            @if ($uploadUrl)
                <div class="form-check mt-3">
                    <input class="form-check-input @error('remove_signature') is-invalid @enderror"
                        type="checkbox"
                        value="1"
                        id="remove_signature"
                        name="remove_signature"
                        @checked(old('remove_signature'))>
                    <label class="form-check-label" for="remove_signature">Remove uploaded signature</label>
                    @error('remove_signature')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @endif
        </div>
    </div>
</div>
