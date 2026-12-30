@extends('backend::admin.documents.templates.layout')

@section('content')
    @php
        $f = $fields;
    @endphp

    <h1>Missing Person Form (RH-5)</h1>

    <p>As a service provider we have a duty to act if we have not been able to establish contact with you for a period of time. This generally involves contacting your next of kin, or occasionally filing a missing person’s report to the police. This is always done with your best interests in mind. In order for us to do this effectively we need to store some personal details about you on your file. The details you give will only be used in the circumstances outlined above.</p>
    <p>Please provide us with the following details as accurately as possible, to the best of your knowledge. Please advise us if any of the below details change.</p>

    <div class="meta">
        <p class="meta-row"><span class="label">Resident Name:</span> {{ $f['resident_name'] ?? '' }}</p>
    </div>

    <p class="label">Photo of Resident: (Please ensure this is a Passport style Photo)</p>
    <div class="box">
        @php $photo = $f['resident_photo'] ?? ''; @endphp
        @if (is_string($photo) && str_starts_with($photo, 'data:image'))
            <img src="{{ $photo }}" alt="Photo of Resident" class="resident-photo">
        @elseif (filled($photo))
            {{ $photo }}
        @endif
    </div>

    <div class="meta">
        <p class="meta-row"><span class="label">Resident’s Address:</span> {{ $f['address'] ?? '' }}</p>
        <p class="meta-row"><span class="label">Gender:</span> {{ $f['gender'] ?? '' }}</p>
        <p class="meta-row"><span class="label">NI Number:</span> {{ $f['ni_number'] ?? '' }}</p>
        <p class="meta-row"><span class="label">Date of Birth:</span> {{ $f['date_of_birth'] ?? '' }}</p>
        <p class="meta-row"><span class="label">Contact Number:</span> {{ $f['contact_number'] ?? '' }}</p>
        <p class="meta-row"><span class="label">Email Address:</span> {{ $f['email'] ?? '' }}</p>
        <p class="meta-row"><span class="label">Height:</span> {{ $f['height'] ?? '' }}</p>
        <p class="meta-row"><span class="label">Shoe Size:</span> {{ $f['shoe_size'] ?? '' }}</p>
        <p class="meta-row"><span class="label">Eye Colour:</span> {{ $f['eye_colour'] ?? '' }}</p>
        <p class="meta-row"><span class="label">Clothing Size:</span> {{ $f['clothing_size'] ?? '' }}</p>
        <p class="meta-row"><span class="label">Ethnicity:</span> {{ $f['ethnicity'] ?? '' }}</p>
        <p class="meta-row"><span class="label">Build (small, medium or large):</span> {{ $f['build'] ?? '' }}</p>
    </div>

    <p class="label">Details of any distinguishing marks such as tattoos, birthmarks, piercings etc:</p>
    <div class="box">{{ $f['distinguishing_marks'] ?? '' }}</div>

    <p class="label">Details of any areas / destinations likely to visit:</p>
    <div class="box">{{ $f['likely_destinations'] ?? '' }}</div>

    <div class="signature">
        @include('backend::admin.documents.templates.partials.signature-box', ['label' => 'Resident Signature', 'value' => $f['resident_signature'] ?? ''])
        <p class="signature-line"><span class="label">Date Completed:</span> {{ $f['date_completed'] ?? '' }}</p>
        @include('backend::admin.documents.templates.partials.signature-box', ['label' => 'Support Worker Signature', 'value' => $f['support_worker_signature'] ?? ''])
        <p class="meta-row"><span class="label">Support Worker Name:</span> {{ $f['support_worker_name'] ?? '' }}</p>
    </div>
@endsection
