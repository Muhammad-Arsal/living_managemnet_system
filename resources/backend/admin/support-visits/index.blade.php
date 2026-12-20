@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Support visits')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <p class="lms-page-header__eyebrow">Support sessions</p>
                        <h5 class="lms-page-header__title">Due this week</h5>
                        <p class="lms-page-header__subtitle">
                            Week of {{ $weekStart->format('d M Y') }}. Mark a visit when you have seen the tenant; the alert clears once the weekly target is met and returns next week.
                        </p>
                    </div>
                </div>
                <div class="card-body">
                    @if ($dueTenancies->isEmpty())
                        <p class="text-muted mb-0">No outstanding support visits this week.</p>
                    @else
                        <div class="table-responsive lms-table-shell">
                            <table class="table table-hover lms-data-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Tenant</th>
                                        <th>Property</th>
                                        <th>Required / week</th>
                                        <th>Done this week</th>
                                        <th>Remaining</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($dueTenancies as $tenancy)
                                        <tr>
                                            <td>
                                                <a href="{{ panel_route('tenants.show', $tenancy->tenant) }}">{{ $tenancy->tenant?->full_name }}</a>
                                            </td>
                                            <td>
                                                <div>{{ $tenancy->property?->name }}</div>
                                                <div class="text-muted small">{{ $tenancy->locationLabel() }}</div>
                                            </td>
                                            <td>{{ $tenancy->visits_per_week }}</td>
                                            <td>{{ $tenancy->visits_completed_this_week }}</td>
                                            <td>{{ $tenancy->visits_remaining_this_week }}</td>
                                            <td class="text-end">
                                                <form action="{{ panel_route('support-visits.store', $tenancy) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-primary">
                                                        Mark visited
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
