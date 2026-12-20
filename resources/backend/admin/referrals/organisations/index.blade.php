@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Referral organisations')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <p class="lms-page-header__eyebrow">Referrals</p>
                        <h5 class="lms-page-header__title">Organisations</h5>
                        <p class="lms-page-header__subtitle">Agencies, charities, and council teams that refer people to you.</p>
                    </div>
                    <a href="{{ panel_route('referrals.organisations.create') }}" class="btn btn-primary lms-btn-add">
                        <i class="iconify" data-icon="bx:bx-plus"></i>
                        Add organisation
                    </a>
                </div>
                <div class="card-body">
                    @include('backend::admin.referrals.partials.tabs', ['active' => 'organisations', 'waitingCount' => $waitingCount])
                    <form method="GET" action="{{ panel_route('referrals.organisations.index') }}" class="lms-filter-bar lms-filter-bar--referrals">
                        <div>
                            <label for="search" class="form-label">Search</label>
                            <div class="input-group input-group-merge">
                                <span class="input-group-text"><i class="iconify" data-icon="bx:bx-search"></i></span>
                                <input type="text" name="search" id="search" class="form-control" placeholder="Name, contact, or client base" value="{{ request('search') }}">
                            </div>
                        </div>
                        <div>
                            <label for="status" class="form-label">Status</label>
                            <select name="status" id="status" class="form-select">
                                <option value="">All statuses</option>
                                @foreach ($statuses as $status)
                                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="lms-filter-bar__actions">
                            <button type="submit" class="lms-filter-btn lms-filter-btn--primary">
                                <i class="iconify" data-icon="bx:bx-filter-alt"></i>
                                Submit
                            </button>
                            <a href="{{ panel_route('referrals.organisations.index') }}" class="lms-filter-btn lms-filter-btn--ghost">
                                <i class="iconify" data-icon="bx:bx-reset"></i>
                                Reset
                            </a>
                        </div>
                    </form>

                    @if ($organisations->count() > 0)
                        <div class="table-responsive lms-table-shell">
                            <table class="table table-hover lms-data-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Organisation</th>
                                        <th>Status</th>
                                        <th class="d-none d-lg-table-cell">Client base</th>
                                        <th class="d-none d-xl-table-cell">Waiting</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($organisations as $organisation)
                                        <tr>
                                            <td>
                                                <div class="lms-person">
                                                    <span class="lms-person__initials"><i class="iconify" data-icon="bx:bx-buildings"></i></span>
                                                    <div class="lms-person__meta">
                                                        <span class="lms-person__name">{{ $organisation->name }}</span>
                                                        <span class="lms-person__email">{{ $organisation->primaryContactLine() }}</span>
                                                        @if ($organisation->latestNote)
                                                            <span class="d-block small text-muted">{{ \Illuminate\Support\Str::limit($organisation->latestNote->body, 90) }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="lms-badge {{ $organisation->status->badgeClass() }}"><span class="lms-badge__dot"></span>{{ $organisation->status->label() }}</span>
                                            </td>
                                            <td class="d-none d-lg-table-cell">{{ $organisation->client_base ?: '—' }}</td>
                                            <td class="d-none d-xl-table-cell">
                                                <a href="{{ panel_route('referrals.people.index', ['organisation' => $organisation->id]) }}">{{ $organisation->people_count }}</a>
                                            </td>
                                            <td class="text-end">
                                                <div class="lms-actions justify-content-end flex-wrap">
                                                    <a href="{{ panel_route('referrals.organisations.show', $organisation) }}" class="lms-action-btn lms-action-btn--view">
                                                        <i class="iconify" data-icon="bx:bx-show"></i>
                                                        <span>View</span>
                                                    </a>
                                                    <a href="{{ panel_route('referrals.organisations.edit', $organisation) }}" class="lms-action-btn lms-action-btn--edit">
                                                        <i class="iconify" data-icon="bx:bx-edit-alt"></i>
                                                        <span>Edit</span>
                                                    </a>
                                                    <form action="{{ panel_route('referrals.organisations.destroy', $organisation) }}" method="POST" class="d-inline" data-confirm-title="Delete organisation" data-confirm-body="Delete {{ $organisation->name }}? Contacts and notes are removed. People already on the waiting list stay, without this organisation." data-confirm-submit="Delete">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="lms-action-btn lms-action-btn--delete">
                                                            <i class="iconify" data-icon="bx:bx-trash"></i>
                                                            <span>Delete</span>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">{{ $organisations->links() }}</div>
                    @else
                        <div class="lms-empty-state">
                            <div class="lms-empty-state__icon">
                                <i class="iconify" data-icon="bx:bx-buildings"></i>
                            </div>
                            @if (request()->filled('search') || request()->filled('status'))
                                <p class="mb-3">No organisations match your search.</p>
                                <a href="{{ panel_route('referrals.organisations.index') }}" class="btn btn-outline-secondary">Reset</a>
                            @else
                                <p class="mb-3">No referral organisations yet.</p>
                                <a href="{{ panel_route('referrals.organisations.create') }}" class="btn btn-primary">Add the first organisation</a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
