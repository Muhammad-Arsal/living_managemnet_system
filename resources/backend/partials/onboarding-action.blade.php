@php
    $onboardingStatus = $tenant->onboardingStatus();
@endphp
@if ($tenant->currentOnboarding())
    <a href="{{ panel_route('tenants.onboarding.show', $tenant) }}"
       class="lms-action-btn lms-action-btn--view"
       title="{{ $onboardingStatus->actionLabel() }}">
        <i class="iconify" data-icon="{{ $onboardingStatus === \App\Enums\OnboardingStatus::Completed ? 'bx:bx-check-shield' : 'bx:bx-play-circle' }}"></i>
        <span>{{ $onboardingStatus->actionLabel() }}</span>
    </a>
@elseif ($tenant->canOnboardToProperty())
    <a href="{{ panel_route('tenants.edit', ['tenant' => $tenant, 'tab' => 'current']) }}"
       class="lms-action-btn lms-action-btn--edit"
       title="Onboard to property">
        <i class="iconify" data-icon="bx:bx-home-smile"></i>
        <span>Onboard to property</span>
    </a>
@endif
