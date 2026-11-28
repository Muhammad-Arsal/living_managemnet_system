@extends('backend::council.layouts.app')

@section('title', 'Tenants')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <p class="lms-page-header__eyebrow">Council</p>
                        <h5 class="lms-page-header__title">Tenants</h5>
                        <p class="lms-page-header__subtitle">Read-only list of tenants. Open a record to see occupancy and documents.</p>
                    </div>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('council.tenants.index') }}" class="lms-filter-bar">
                        <div class="flex-grow-1">
                            <label for="search" class="form-label">Search</label>
                            <div class="input-group input-group-merge">
                                <span class="input-group-text"><i class="iconify" data-icon="bx:bx-search"></i></span>
                                <input type="text" name="search" id="search" class="form-control @error('search') is-invalid @enderror" placeholder="Name or mobile number" value="{{ request('search') }}" maxlength="100">
                                @error('search')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="lms-filter-bar__actions">
                            <button type="submit" class="lms-filter-btn lms-filter-btn--primary">
                                <i class="iconify" data-icon="bx:bx-filter-alt"></i>
                                Search
                            </button>
                            <a href="{{ route('council.tenants.index') }}" class="lms-filter-btn lms-filter-btn--ghost">
                                <i class="iconify" data-icon="bx:bx-reset"></i>
                                Reset
                            </a>
                        </div>
                    </form>

                    @if ($tenants->count() > 0)
                        <div class="table-responsive lms-table-shell">
                            <table class="table table-hover lms-data-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Tenant Name</th>
                                        <th>Mobile Number</th>
                                        <th>Status</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($tenants as $tenant)
                                        <tr>
                                            <td>
                                                <div class="lms-person">
                                                    <span class="lms-person__initials">{{ $tenant->initials }}</span>
                                                    <div class="lms-person__meta">
                                                        <span class="lms-person__name">{{ $tenant->full_name }}</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>{{ $tenant->mobile_number }}</td>
                                            <td>
                                                @if ($tenant->isCurrent())
                                                    <span class="lms-badge lms-badge--success"><span class="lms-badge__dot"></span>Current</span>
                                                @else
                                                    <span class="lms-badge lms-badge--muted"><span class="lms-badge__dot"></span>Past</span>
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ route('council.tenants.show', $tenant) }}" class="lms-filter-btn lms-filter-btn--ghost">
                                                    <i class="iconify" data-icon="bx:bx-show"></i>
                                                    View Details
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">{{ $tenants->links() }}</div>
                    @else
                        <div class="lms-empty-state">
                            <div class="lms-empty-state__icon">
                                <i class="iconify" data-icon="bx:bx-user"></i>
                            </div>
                            @if (request()->filled('search'))
                                <p class="mb-3">No tenants match your search.</p>
                                <a href="{{ route('council.tenants.index') }}" class="btn btn-outline-secondary">Reset</a>
                            @else
                                <p class="mb-0">No tenants found.</p>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
