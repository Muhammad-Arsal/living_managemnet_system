@php
    $panel = $panel ?? backend_panel();
    $counts = $summary['dueSupportCounts'] ?? [];
    $myHref = $panel === 'admin'
        ? route('admin.support-visits.unassigned')
        : route($panel.'.support-visits.mine');
    $companyHref = route($panel.'.support-visits.company');
@endphp
<div class="lms-stat-grid mb-4">
    @include('backend::partials.stat-card', [
        'href' => $myHref,
        'icon' => 'bx:bx-user-voice',
        'label' => 'My support visits',
        'value' => $summary['myDueSupportVisits'] ?? 0,
        'meta' => $panel === 'admin' ? 'Unassigned residents still due' : 'Due for your own residents',
    ])
    @include('backend::partials.stat-card', [
        'href' => $companyHref,
        'icon' => 'bx:bx-buildings',
        'label' => 'Company support visits',
        'value' => $summary['dueSupportVisits'] ?? 0,
        'meta' => 'Whole company outstanding work',
    ])
    @foreach (\App\Enums\SupportDutyType::cases() as $dutyType)
        @include('backend::partials.stat-card', [
            'href' => route($panel.'.support-visits.index', ['type' => $dutyType->value]),
            'icon' => 'bx:bx-walk',
            'label' => $dutyType->shortLabel(),
            'value' => $counts[$dutyType->value] ?? 0,
            'meta' => 'Company outstanding · open the list',
        ])
    @endforeach
</div>

<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card lms-page-card">
            <div class="card-header lms-page-header">
                <div class="lms-page-header__copy">
                    <p class="lms-page-header__eyebrow">Company support work</p>
                    <h5 class="lms-page-header__title">Outstanding now</h5>
                    <p class="lms-page-header__subtitle">Any staff member can open this list and pick up work if a worker is sick or absent.</p>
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
