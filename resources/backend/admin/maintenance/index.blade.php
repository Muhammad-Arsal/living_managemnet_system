@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Maintenance')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <p class="lms-page-header__eyebrow">Maintenance</p>
                        <h5 class="lms-page-header__title">Outstanding jobs</h5>
                        <p class="lms-page-header__subtitle">{{ $outstandingCount }} {{ $outstandingCount === 1 ? 'job is' : 'jobs are' }} not finished yet. A job leaves this list when it is ticked complete.</p>
                    </div>
                    <a href="{{ panel_route('maintenance.start', array_filter(['property' => request('property')])) }}" class="btn btn-primary lms-btn-add">
                        <i class="iconify" data-icon="bx:bx-plus"></i>
                        Add job
                    </a>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ panel_route('maintenance.index') }}" class="lms-filter-bar lms-filter-bar--maintenance">
                        <div>
                            <label for="search" class="form-label">Search</label>
                            <div class="input-group input-group-merge">
                                <span class="input-group-text"><i class="iconify" data-icon="bx:bx-search"></i></span>
                                <input type="text" name="search" id="search" class="form-control" placeholder="Reference, issue, contractor, or property" value="{{ request('search') }}">
                            </div>
                        </div>
                        <div>
                            <label for="property" class="form-label">Property</label>
                            <select name="property" id="property" class="form-select" data-search-select data-search-placeholder="Search properties">
                                <option value="">All properties</option>
                                @foreach ($properties as $property)
                                    <option value="{{ $property->id }}" data-detail="{{ $property->formattedAddress() }}" @selected((string) request('property') === (string) $property->id)>{{ $property->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="priority" class="form-label">Priority</label>
                            <select name="priority" id="priority" class="form-select">
                                <option value="">All</option>
                                @foreach ($priorities as $priority)
                                    <option value="{{ $priority->value }}" @selected(request('priority') === $priority->value)>{{ $priority->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="status" class="form-label">Status</label>
                            <select name="status" id="status" class="form-select">
                                <option value="outstanding" @selected(request('status', 'outstanding') === 'outstanding')>Outstanding</option>
                                <option value="completed" @selected(request('status') === 'completed')>Completed</option>
                                <option value="all" @selected(request('status') === 'all')>All jobs</option>
                            </select>
                        </div>
                        <div class="lms-filter-bar__actions">
                            <button type="submit" class="lms-filter-btn lms-filter-btn--primary">
                                <i class="iconify" data-icon="bx:bx-filter-alt"></i>
                                Submit
                            </button>
                            <a href="{{ panel_route('maintenance.index') }}" class="lms-filter-btn lms-filter-btn--ghost">
                                <i class="iconify" data-icon="bx:bx-reset"></i>
                                Reset
                            </a>
                        </div>
                    </form>

                    @if ($jobs->count() > 0)
                        <div class="table-responsive lms-table-shell">
                            <table class="table table-hover lms-data-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Reference</th>
                                        <th>Property</th>
                                        <th class="d-none d-md-table-cell">Reported</th>
                                        <th class="d-none d-lg-table-cell">Type</th>
                                        <th>Description</th>
                                        <th class="d-none d-xl-table-cell">Contractor</th>
                                        <th>Status</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($jobs as $job)
                                        <tr>
                                            <td>{{ $job->reference }}</td>
                                            <td>{{ $job->property?->name ?? '—' }}</td>
                                            <td class="d-none d-md-table-cell">{{ $job->reported_at->format('d M Y') }}</td>
                                            <td class="d-none d-lg-table-cell">{{ $job->type->label() }}</td>
                                            <td>{{ \Illuminate\Support\Str::limit($job->description, 80) }}</td>
                                            <td class="d-none d-xl-table-cell">{{ $job->contractor ?: '—' }}</td>
                                            <td>
                                                @if ($job->isOutstanding())
                                                    <span class="lms-badge {{ $job->priority->badgeClass() }}"><span class="lms-badge__dot"></span>{{ $job->priority->label() }}</span>
                                                @else
                                                    <span class="lms-badge lms-badge--success"><span class="lms-badge__dot"></span>Done</span>
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                <div class="lms-actions justify-content-end flex-wrap">
                                                    <a href="{{ panel_route('maintenance.show', [$job->property_id, $job]) }}" class="lms-action-btn lms-action-btn--view">
                                                        <i class="iconify" data-icon="bx:bx-show"></i>
                                                        <span>View</span>
                                                    </a>
                                                    <a href="{{ panel_route('maintenance.edit', [$job->property_id, $job]) }}" class="lms-action-btn lms-action-btn--edit">
                                                        <i class="iconify" data-icon="bx:bx-edit-alt"></i>
                                                        <span>Edit</span>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">{{ $jobs->links() }}</div>
                    @else
                        <p class="text-muted mb-0">No jobs match this filter.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="{{ asset('js/backend/search-select.js') }}?v={{ filemtime(public_path('js/backend/search-select.js')) }}"></script>
@endsection
