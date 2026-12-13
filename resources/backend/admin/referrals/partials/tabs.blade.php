<nav class="lms-segmented" aria-label="Referral sections">
    <a href="{{ panel_route('referrals.organisations.index') }}"
        class="lms-segmented__btn {{ $active === 'organisations' ? 'active' : '' }}">
        <i class="iconify" data-icon="bx:bx-buildings"></i>
        Organisations
    </a>
    <a href="{{ panel_route('referrals.people.index') }}"
        class="lms-segmented__btn {{ $active === 'people' ? 'active' : '' }}">
        <i class="iconify" data-icon="bx:bx-user"></i>
        People
        @if ($waitingCount > 0)
            <span class="lms-segmented__count">{{ $waitingCount }}</span>
        @endif
    </a>
</nav>
