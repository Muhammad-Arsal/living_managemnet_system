<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
    <div class="app-brand demo">
        <a href="{{ route('admin.dashboard') }}" class="app-brand-link">
            <span class="app-brand-logo">
                <img src="{{ asset('img/logo-mark.svg') }}" alt="{{ config('app.name') }}">
            </span>
            <span class="app-brand-text demo">
                Living
                <small>Admin Panel</small>
            </span>
        </a>
        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large d-block d-xl-none ms-auto">
            <i class="iconify iconify-lg" data-icon="bx:bx-menu"></i>
        </a>
    </div>

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">
        <li class="menu-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <a href="{{ route('admin.dashboard') }}" class="menu-link">
                <i class="menu-icon tf-icon iconify iconify-lg" data-icon="bx:bx-home-circle"></i>
                <div>Dashboard</div>
            </a>
        </li>

        <li class="menu-item {{ request()->routeIs('admin.staff.*') ? 'active' : '' }}">
            <a href="{{ route('admin.staff.index') }}" class="menu-link">
                <i class="menu-icon tf-icon iconify iconify-lg" data-icon="bx:bx-user"></i>
                <div>Staff</div>
            </a>
        </li>

        <li class="menu-item {{ request()->routeIs('admin.council.*') ? 'active' : '' }}">
            <a href="{{ route('admin.council.index') }}" class="menu-link">
                <i class="menu-icon tf-icon iconify iconify-lg" data-icon="bx:bx-group"></i>
                <div>Council</div>
            </a>
        </li>

        <li class="menu-item {{ request()->routeIs('admin.tenants.*') ? 'active' : '' }}">
            <a href="{{ route('admin.tenants.index') }}" class="menu-link">
                <i class="menu-icon tf-icon iconify iconify-lg" data-icon="bx:bx-user-circle"></i>
                <div>Tenants</div>
            </a>
        </li>

        <li class="menu-item {{ request()->routeIs('admin.properties.*') ? 'active' : '' }}">
            <a href="{{ route('admin.properties.index') }}" class="menu-link">
                <i class="menu-icon tf-icon iconify iconify-lg" data-icon="bx:bx-building-house"></i>
                <div>Properties</div>
            </a>
        </li>

        <li class="menu-item {{ request()->routeIs('admin.referrals.*') ? 'active' : '' }}">
            <a href="{{ route('admin.referrals.organisations.index') }}" class="menu-link">
                <i class="menu-icon tf-icon iconify iconify-lg" data-icon="bx:bx-share-alt"></i>
                <div>Referrals</div>
            </a>
        </li>

        <li class="menu-item {{ request()->routeIs('admin.maintenance.*') ? 'active' : '' }}">
            <a href="{{ route('admin.maintenance.index') }}" class="menu-link">
                <i class="menu-icon tf-icon iconify iconify-lg" data-icon="bx:bx-wrench"></i>
                <div>Maintenance</div>
            </a>
        </li>

        <li class="menu-item {{ request()->routeIs('admin.support-visits.*') ? 'active' : '' }}">
            <a href="{{ route('admin.support-visits.index') }}" class="menu-link">
                <i class="menu-icon tf-icon iconify iconify-lg" data-icon="bx:bx-walk"></i>
                <div>Support Visits</div>
            </a>
        </li>

        <li class="menu-item {{ request()->routeIs('admin.tickets.*') ? 'active' : '' }}">
            <a href="{{ route('admin.tickets.index') }}" class="menu-link">
                <i class="menu-icon tf-icon iconify iconify-lg" data-icon="bx:bx-headphone"></i>
                <div>Support Tickets</div>
            </a>
        </li>

        <li class="menu-item {{ request()->routeIs('admin.diary.*') ? 'active' : '' }}">
            <a href="{{ route('admin.diary.index') }}" class="menu-link">
                <i class="menu-icon tf-icon iconify iconify-lg" data-icon="bx:bx-calendar"></i>
                <div>Diary</div>
            </a>
        </li>

        <li class="menu-item {{ request()->routeIs('admin.settings.*') ? 'active open' : '' }}">
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon tf-icon iconify iconify-lg" data-icon="bx:bx-cog"></i>
                <div>Settings</div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item {{ request()->routeIs('admin.settings.admins.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.settings.admins.index') }}" class="menu-link">
                        <div>Admins</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('admin.settings.email-templates.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.settings.email-templates.index') }}" class="menu-link">
                        <div>Email Templates</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('admin.settings.site-settings.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.settings.site-settings.index') }}" class="menu-link">
                        <div>Site Settings</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('admin.settings.property-types.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.settings.property-types.index') }}" class="menu-link">
                        <div>Property Types</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('admin.settings.event-types.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.settings.event-types.index') }}" class="menu-link">
                        <div>Event Types</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('admin.settings.ticket-types.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.settings.ticket-types.index') }}" class="menu-link">
                        <div>Ticket Types</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('admin.settings.ticket-priorities.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.settings.ticket-priorities.index') }}" class="menu-link">
                        <div>Ticket Priorities</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('admin.settings.audit-logs.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.settings.audit-logs.index') }}" class="menu-link">
                        <div>Audit Logs</div>
                    </a>
                </li>
            </ul>
        </li>
    </ul>
</aside>
