@php
    $intros = $intros ?? [];
@endphp
@if ($intros !== [])
    <div class="col-12">
        @foreach ($intros as $paragraph)
            <p class="lms-doc-intro mb-2">{{ $paragraph }}</p>
        @endforeach
    </div>
@endif
