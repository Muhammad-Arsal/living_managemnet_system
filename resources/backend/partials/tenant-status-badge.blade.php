@php
    $occupancyStatus = $tenant->occupancyStatus();
@endphp
<span class="lms-badge {{ $occupancyStatus->badgeClass() }}"><span class="lms-badge__dot"></span>{{ $occupancyStatus->label() }}</span>
