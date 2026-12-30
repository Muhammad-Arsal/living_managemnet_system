@if (\App\Support\StaffSigner::current() === null)
    <div class="alert alert-warning" role="alert">
        Your signature is not saved yet, so it will not be added to this document.
        <a href="{{ panel_route('profile.edit') }}" class="alert-link">Sign in My Profile</a> first.
    </div>
@endif
