@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Company support visits')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <p class="lms-page-header__eyebrow">Company</p>
                        <h5 class="lms-page-header__title">Company support visits</h5>
                        <p class="lms-page-header__subtitle">Open a support worker to see everything due for their residents. All staff can see the whole company’s outstanding support work.</p>
                    </div>
                    <a href="{{ panel_route('support-visits.mine') }}" class="lms-filter-btn lms-filter-btn--ghost">My support visits</a>
                </div>
                <div class="card-body">
                    <div class="lms-stat-grid mb-4">
                        @foreach (\App\Enums\SupportDutyType::cases() as $dutyType)
                            <a href="{{ panel_route('support-visits.index', ['type' => $dutyType->value]) }}" class="lms-stat-card">
                                <span class="lms-stat-card__body">
                                    <span class="lms-stat-card__label">{{ $dutyType->shortLabel() }}</span>
                                    <span class="lms-stat-card__value">{{ $dueCounts[$dutyType->value] ?? 0 }}</span>
                                    <span class="lms-stat-card__meta">Company outstanding</span>
                                </span>
                            </a>
                        @endforeach
                    </div>

                    <div class="table-responsive lms-table-shell">
                        <table class="table table-hover lms-data-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Support worker</th>
                                    <th class="text-end">Open</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($workers as $worker)
                                    <tr>
                                        <td><a href="{{ panel_route('support-visits.worker', $worker) }}">{{ $worker->name }}</a></td>
                                        <td class="text-end">
                                            <a href="{{ panel_route('support-visits.worker', $worker) }}" class="btn btn-sm btn-primary">View due work</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="text-muted">No active support workers.</td>
                                    </tr>
                                @endforelse
                                @if ($hasUnassigned)
                                    <tr>
                                        <td><a href="{{ panel_route('support-visits.unassigned') }}">Unassigned</a></td>
                                        <td class="text-end">
                                            <a href="{{ panel_route('support-visits.unassigned') }}" class="btn btn-sm btn-outline-primary">View due work</a>
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
