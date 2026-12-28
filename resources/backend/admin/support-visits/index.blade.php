@extends('backend::'.backend_panel().'.layouts.app')

@section('title', $pageTitle ?? 'Support visits')

@section('content')
    <div class="row g-4">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <p class="lms-page-header__eyebrow">Support visits</p>
                        <h5 class="lms-page-header__title">{{ $pageTitle ?? 'Support work due' }}</h5>
                        <p class="lms-page-header__subtitle">{{ $pageSubtitle ?? '' }}</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ panel_route('support-visits.mine') }}" class="lms-filter-btn lms-filter-btn--ghost">My support visits</a>
                        <a href="{{ panel_route('support-visits.company') }}" class="lms-filter-btn lms-filter-btn--ghost">Company support visits</a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="lms-stat-grid mb-4">
                        @foreach (\App\Enums\SupportDutyType::cases() as $dutyType)
                            <a href="{{ url()->current() }}?type={{ $dutyType->value }}" class="lms-stat-card">
                                <span class="lms-stat-card__body">
                                    <span class="lms-stat-card__label">{{ $dutyType->shortLabel() }}</span>
                                    <span class="lms-stat-card__value">{{ $dueCounts[$dutyType->value] ?? 0 }}</span>
                                    <span class="lms-stat-card__meta">Outstanding now</span>
                                </span>
                            </a>
                        @endforeach
                    </div>

                    @if (! empty($filterType))
                        <p class="mb-3">
                            Showing {{ $filterType->shortLabel() }}.
                            <a href="{{ url()->current() }}">Show all</a>
                        </p>
                    @endif

                    <h6 class="mb-3">Due now</h6>
                    @include('backend::partials.support-duty-table', [
                        'items' => $dueItems,
                        'empty' => 'No outstanding support work.',
                    ])
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <p class="lms-page-header__eyebrow">Next 7 days</p>
                        <h5 class="lms-page-header__title">Coming up</h5>
                        <p class="lms-page-header__subtitle">Week of {{ $weekStart->format('d M Y') }}. Reviews and next-week sessions that fall in the next 7 days appear here before they become due.</p>
                    </div>
                </div>
                <div class="card-body">
                    @include('backend::partials.support-duty-table', [
                        'items' => $upcomingItems,
                        'empty' => 'Nothing coming up in the next 7 days.',
                    ])
                </div>
            </div>
        </div>
    </div>
@endsection
