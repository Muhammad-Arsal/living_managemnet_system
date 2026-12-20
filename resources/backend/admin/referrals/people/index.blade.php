@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Referral people')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <p class="lms-page-header__eyebrow">Referrals</p>
                        <h5 class="lms-page-header__title">People waiting</h5>
                        <p class="lms-page-header__subtitle">{{ $waitingCount }} {{ $waitingCount === 1 ? 'person is' : 'people are' }} waiting to be housed. Filter this list when a room or flat becomes empty.</p>
                    </div>
                    <a href="{{ panel_route('referrals.people.create') }}" class="btn btn-primary lms-btn-add">
                        <i class="iconify" data-icon="bx:bx-plus"></i>
                        Add person
                    </a>
                </div>
                <div class="card-body">
                    @include('backend::admin.referrals.partials.tabs', ['active' => 'people', 'waitingCount' => $waitingCount])
                    <form method="GET" action="{{ panel_route('referrals.people.index') }}" class="lms-filter-bar lms-filter-bar--referrals">
                        <div>
                            <label for="search" class="form-label">Search</label>
                            <div class="input-group input-group-merge">
                                <span class="input-group-text"><i class="iconify" data-icon="bx:bx-search"></i></span>
                                <input type="text" name="search" id="search" class="form-control" placeholder="Name, phone, address, or situation" value="{{ request('search') }}">
                            </div>
                        </div>
                        <div>
                            <label for="gender" class="form-label">Gender</label>
                            <select name="gender" id="gender" class="form-select">
                                <option value="">All</option>
                                @foreach ($genders as $gender)
                                    <option value="{{ $gender->value }}" @selected(request('gender') === $gender->value)>{{ $gender->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="accommodation" class="form-label">Needs</label>
                            <select name="accommodation" id="accommodation" class="form-select">
                                <option value="">Room or flat</option>
                                @foreach ($accommodations as $accommodation)
                                    <option value="{{ $accommodation->value }}" @selected(request('accommodation') === $accommodation->value)>{{ $accommodation->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="organisation" class="form-label">Organisation</label>
                            <select name="organisation" id="organisation" class="form-select">
                                <option value="">All organisations</option>
                                @foreach ($organisations as $organisation)
                                    <option value="{{ $organisation->id }}" @selected((string) request('organisation') === (string) $organisation->id)>{{ $organisation->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="lms-filter-bar__actions">
                            <button type="submit" class="lms-filter-btn lms-filter-btn--primary">
                                <i class="iconify" data-icon="bx:bx-filter-alt"></i>
                                Submit
                            </button>
                            <a href="{{ panel_route('referrals.people.index') }}" class="lms-filter-btn lms-filter-btn--ghost">
                                <i class="iconify" data-icon="bx:bx-reset"></i>
                                Reset
                            </a>
                        </div>
                    </form>

                    @if ($people->count() > 0)
                        <div class="table-responsive lms-table-shell">
                            <table class="table table-hover lms-data-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Person</th>
                                        <th>Looking for</th>
                                        <th class="d-none d-md-table-cell">Move in by</th>
                                        <th class="d-none d-lg-table-cell">Living now</th>
                                        <th class="d-none d-xl-table-cell">Organisation</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($people as $person)
                                        <tr>
                                            <td>
                                                <div class="lms-person">
                                                    <span class="lms-person__initials"><i class="iconify" data-icon="bx:bx-user"></i></span>
                                                    <div class="lms-person__meta">
                                                        <span class="lms-person__name">{{ $person->name }}</span>
                                                        <span class="lms-person__email">{{ $person->contactLine() }}</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>{{ $person->gender->label() }} · {{ $person->accommodation->label() }}</td>
                                            <td class="d-none d-md-table-cell">{{ $person->move_in_by?->format('d M Y') ?? '—' }}</td>
                                            <td class="d-none d-lg-table-cell">{{ $person->current_address ?: '—' }}</td>
                                            <td class="d-none d-xl-table-cell">{{ $person->organisation?->name ?? '—' }}</td>
                                            <td class="text-end">
                                                <div class="lms-actions justify-content-end flex-wrap">
                                                    <a href="{{ panel_route('referrals.people.show', $person) }}" class="lms-action-btn lms-action-btn--view">
                                                        <i class="iconify" data-icon="bx:bx-show"></i>
                                                        <span>View</span>
                                                    </a>
                                                    <a href="{{ panel_route('referrals.people.edit', $person) }}" class="lms-action-btn lms-action-btn--edit">
                                                        <i class="iconify" data-icon="bx:bx-edit-alt"></i>
                                                        <span>Edit</span>
                                                    </a>
                                                    <form action="{{ panel_route('referrals.people.destroy', $person) }}" method="POST" class="d-inline" data-confirm-title="Remove from waiting list" data-confirm-body="Remove {{ $person->name }} from the waiting list?" data-confirm-submit="Remove">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="lms-action-btn lms-action-btn--delete">
                                                            <i class="iconify" data-icon="bx:bx-trash"></i>
                                                            <span>Remove</span>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">{{ $people->links() }}</div>
                    @else
                        <div class="lms-empty-state">
                            <div class="lms-empty-state__icon">
                                <i class="iconify" data-icon="bx:bx-user"></i>
                            </div>
                            @if (request()->filled('search') || request()->filled('gender') || request()->filled('accommodation') || request()->filled('organisation'))
                                <p class="mb-3">No one matches those filters.</p>
                                <a href="{{ panel_route('referrals.people.index') }}" class="btn btn-outline-secondary">Reset</a>
                            @else
                                <p class="mb-3">No one is waiting to be housed.</p>
                                <a href="{{ panel_route('referrals.people.create') }}" class="btn btn-primary">Add the first person</a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
