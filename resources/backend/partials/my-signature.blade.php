<div class="property-form-section">
    <h6 class="property-form-section__title">My signature</h6>
    <p class="text-muted small">Sign once and press Done. It is saved straight away, and added with your name and the date to every document you complete.</p>
    @include('backend::admin.partials.signature-pad', [
        'padSaveUrl' => panel_route('profile.signature.store'),
        'padLabel' => 'My signature',
        'padValue' => $signatureValue,
    ])
</div>
