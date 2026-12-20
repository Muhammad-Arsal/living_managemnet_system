@php
    $onboardingStatus = $status ?? $tenant->onboardingStatus();
@endphp
<span class="lms-badge {{ $onboardingStatus->badgeClass() }}">
    <span class="lms-badge__dot"></span>{{ $onboardingStatus->label() }}
</span>
