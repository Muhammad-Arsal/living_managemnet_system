@php
    $onboardingStatus = $tenant->onboardingStatus();
    $canOnboard = $tenant->canStartOnboarding();
@endphp
@if ($canOnboard)
    @if ($onboardingStatus === \App\Enums\OnboardingStatus::NotStarted)
        <form action="{{ panel_route('tenants.onboarding.start', $tenant) }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="lms-action-btn lms-action-btn--edit" title="Onboard Tenant">
                <i class="iconify" data-icon="bx:bx-user-plus"></i>
                <span>Onboard Tenant</span>
            </button>
        </form>
    @else
        <a href="{{ panel_route('tenants.onboarding.show', $tenant) }}"
           class="lms-action-btn lms-action-btn--view"
           title="{{ $onboardingStatus->actionLabel() }}">
            <i class="iconify" data-icon="{{ $onboardingStatus === \App\Enums\OnboardingStatus::Completed ? 'bx:bx-check-shield' : 'bx:bx-play-circle' }}"></i>
            <span>{{ $onboardingStatus->actionLabel() }}</span>
        </a>
    @endif
@endif
