@php
    $count = (int) ($count ?? 0);
@endphp
@if ($count === 0)
    0 times a week
@elseif ($count === 1)
    1 time a week
@else
    {{ $count }} times a week
@endif
