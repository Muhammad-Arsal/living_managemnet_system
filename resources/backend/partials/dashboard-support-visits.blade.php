@php
    $panel = $panel ?? backend_panel();
    $counts = $summary['dueSupportCounts'] ?? [];
@endphp
<div class="lms-stat-grid mb-4">
    @foreach (\App\Enums\SupportDutyType::cases() as $dutyType)
        @include('backend::partials.stat-card', [
            'href' => route($panel.'.support-visits.index', ['type' => $dutyType->value]),
            'icon' => 'bx:bx-walk',
            'label' => $dutyType->shortLabel(),
            'value' => $counts[$dutyType->value] ?? 0,
            'meta' => 'Outstanding now · open the list',
        ])
    @endforeach
</div>

<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card lms-page-card">
            <div class="card-header lms-page-header">
                <div class="lms-page-header__copy">
                    <p class="lms-page-header__eyebrow">Support work</p>
                    <h5 class="lms-page-header__title">Due now</h5>
                    <p class="lms-page-header__subtitle">Upload the matching RH document and mark it saved. The notification comes off after it is saved.</p>
                </div>
                <a href="{{ route($panel.'.support-visits.index') }}" class="lms-page-header__back">View all</a>
            </div>
            <div class="card-body">
                @include('backend::partials.support-duty-table', [
                    'items' => $summary['dueSupportItems'] ?? collect(),
                    'empty' => 'No outstanding support work.',
                ])
            </div>
        </div>
    </div>
</div>
