@extends('backend::admin.documents.templates.layout')

@section('content')
    @php
        $f = $fields;
        $statements = [
            'nearest_exit' => 'I have been shown the location of the nearest emergency exit to my room',
            'alternative_exits' => 'I have been shown the location of all alternative emergency exits',
            'path_to_assembly' => 'I have been shown the path to the assembly area',
            'assembly_location' => 'I know where the assembly area is located',
            'alarm_point' => 'I have been shown the nearest fire alarm point and how to operate it',
            'when_to_use_alarm' => 'It has been explained when to use the fire alarm point and how to operate it',
            'fire_blanket' => 'I have been shown the location of the fire blanket and how and when to use it',
            'smoke_detectors' => 'I have been shown the location of the smoke detectors and how to avoid accidental activation',
            'reset_alarm' => 'I have been shown how to reset the alarm in the event of an accidental activation',
            'record_activation' => 'I have been shown how to record and report an accidental activation',
        ];
    @endphp

    <h1>Fire Safety Induction (RH 3)</h1>

    <p>All new residents must be shown and informed of the following on their ‘move in’ day</p>

    <div class="meta">
        <p class="meta-row"><span class="label">Resident Name:</span> {{ $f['resident_name'] ?? '' }}</p>
        <p class="meta-row"><span class="label">Address:</span> {{ $f['address'] ?? '' }}</p>
    </div>

    <table class="risk">
        <thead>
            <tr>
                <th style="width:70%">Statement of understanding</th>
                <th style="width:30%">Resident Signature</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($statements as $key => $statement)
                <tr>
                    <td>{{ $statement }}</td>
                    <td>@include('backend::admin.documents.templates.partials.signature-box', ['label' => 'Resident Signature', 'value' => $f[$key.'_signature'] ?? ''])</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p>I the Resident have received Fire Safety Induction Training and understand my duties:</p>
    @include('backend::admin.documents.templates.partials.signature-box', ['label' => 'Resident Signature', 'value' => $f['resident_signature'] ?? ''])

    <p class="mt">I the Support Worker have checked for the residents understanding of:</p>
    <p>a) What action to take if they discover an emergency</p>
    <p>b) Their responsibilities in the event of an emergency</p>

    <div class="meta">
        <p class="meta-row"><span class="label">Name of support worker completing Fire Safety Check:</span> {{ $f['support_worker_name'] ?? '' }}</p>
        @include('backend::admin.documents.templates.partials.signature-box', ['label' => 'Support Worker Signature', 'value' => $f['support_worker_signature'] ?? ''])
        <p class="meta-row"><span class="label">Dated:</span> {{ $f['dated'] ?? '' }}</p>
    </div>
@endsection
