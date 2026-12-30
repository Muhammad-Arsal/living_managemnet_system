@extends('backend::admin.documents.templates.layout')

@section('content')
    @php
        $f = $fields;
        $photo = $f['resident_photo'] ?? '';
        $hasPhoto = is_string($photo) && str_starts_with($photo, 'data:image');
        $signatureMarkup = static function (?string $value): string {
            $value = is_string($value) ? trim($value) : '';
            if ($value !== '' && str_starts_with($value, 'data:image/')) {
                return '<img src="'.e($value).'" alt="" class="rh5-signature">';
            }

            return e($value);
        };
    @endphp

    <h1>Missing Person Form (RH-5)</h1>

    <p>As a service provider we have a duty to act if we have not been able to establish contact with you for a period of time. This generally involves contacting your next of kin, or occasionally filing a missing person’s report to the police. This is always done with your best interests in mind. In order for us to do this effectively we need to store some personal details about you on your file. The details you give will only be used in the circumstances outlined above.</p>
    <p>Please provide us with the following details as accurately as possible, to the best of your knowledge. Please advise us if any of the below details change.</p>

    <table class="rh5-shell">
        <tr>
            <td class="rh5-shell-main">
                <table class="rh5">
                    <colgroup>
                        <col class="rh5-label-col">
                        <col class="rh5-value-col">
                    </colgroup>
                    <tr>
                        <th>Resident Name:</th>
                        <td>{{ $f['resident_name'] ?? '' }}</td>
                    </tr>
                    <tr>
                        <th>Resident’s Address:</th>
                        <td>{{ $f['address'] ?? '' }}</td>
                    </tr>
                </table>
                <table class="rh5">
                    <colgroup>
                        <col class="rh5-label-col">
                        <col class="rh5-half-col">
                        <col class="rh5-label-col">
                        <col class="rh5-half-col">
                    </colgroup>
                    <tr>
                        <th>Gender:</th>
                        <td>{{ $f['gender'] ?? '' }}</td>
                        <th>NI Number:</th>
                        <td>{{ $f['ni_number'] ?? '' }}</td>
                    </tr>
                    <tr>
                        <th>Date of Birth:</th>
                        <td>{{ $f['date_of_birth'] ?? '' }}</td>
                        <th>Contact Number:</th>
                        <td>{{ $f['contact_number'] ?? '' }}</td>
                    </tr>
                </table>
                <table class="rh5">
                    <colgroup>
                        <col class="rh5-label-col">
                        <col class="rh5-value-col">
                    </colgroup>
                    <tr>
                        <th>Email Address:</th>
                        <td>{{ $f['email'] ?? '' }}</td>
                    </tr>
                </table>
            </td>
            <td class="rh5-photo-col">
                <div class="rh5-photo-head">Photo of Resident: (Please ensure this is a Passport style Photo)</div>
                <div class="resident-photo-frame">
                    @if ($hasPhoto)
                        <img src="{{ $photo }}" alt="Photo of Resident" class="resident-photo">
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <table class="rh5">
        <colgroup>
            <col class="rh5-third-label">
            <col class="rh5-third-value">
            <col class="rh5-third-label">
            <col class="rh5-third-value">
            <col class="rh5-third-label">
            <col class="rh5-third-value">
        </colgroup>
        <tr>
            <th>Height:</th>
            <td>{{ $f['height'] ?? '' }}</td>
            <th>Shoe Size:</th>
            <td>{{ $f['shoe_size'] ?? '' }}</td>
            <th>Eye Colour:</th>
            <td>{{ $f['eye_colour'] ?? '' }}</td>
        </tr>
        <tr>
            <th>Clothing Size:</th>
            <td>{{ $f['clothing_size'] ?? '' }}</td>
            <th>Ethnicity:</th>
            <td>{{ $f['ethnicity'] ?? '' }}</td>
            <th>Build (small, medium or large):</th>
            <td>{{ $f['build'] ?? '' }}</td>
        </tr>
        <tr>
            <th colspan="6">Details of any distinguishing marks such as tattoos, birthmarks, piercings etc:</th>
        </tr>
        <tr>
            <td colspan="6" class="rh5-notes">{{ $f['distinguishing_marks'] ?? '' }}</td>
        </tr>
        <tr>
            <th colspan="6">Details of any areas / destinations likely to visit:</th>
        </tr>
        <tr>
            <td colspan="6" class="rh5-notes">{{ $f['likely_destinations'] ?? '' }}</td>
        </tr>
    </table>

    <table class="rh5">
        <colgroup>
            <col class="rh5-sign-label">
            <col class="rh5-sign-value">
            <col class="rh5-sign-label">
            <col class="rh5-sign-value">
        </colgroup>
        <tr>
            <th>Resident Signature:</th>
            <td>{!! $signatureMarkup($f['resident_signature'] ?? '') !!}</td>
            <th>Date Completed:</th>
            <td>{{ $f['date_completed'] ?? '' }}</td>
        </tr>
        <tr>
            <th>Support Worker Signature:</th>
            <td>
                {!! $signatureMarkup($f['support_worker_signature'] ?? '') !!}
                @if (! empty($staffSigner) && ($f['support_worker_signature'] ?? '') === $staffSigner['signature'] && ! empty($staffCaption))
                    <div class="muted">{{ $staffCaption }}</div>
                @endif
            </td>
            <th>Support Worker Name:</th>
            <td>{{ $f['support_worker_name'] ?? '' }}</td>
        </tr>
    </table>
@endsection
