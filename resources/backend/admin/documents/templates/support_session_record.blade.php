@extends('backend::admin.documents.templates.layout')

@section('content')
    @php
        $f = $fields;
        $defs = $definitions ?? [];
    @endphp

    <h1>Support Session Record (RH-13)</h1>

    <div class="meta">
        <p class="meta-row"><span class="label">Name of Resident:</span> {{ $f['resident_name'] ?? '' }}</p>
        <p class="meta-row"><span class="label">Address:</span> {{ $f['address'] ?? '' }}</p>
        <p class="meta-row"><span class="label">Date of Support Session:</span> {{ $f['session_date'] ?? '' }}</p>
        <p class="meta-row"><span class="label">Name of Support Worker:</span> {{ $f['support_worker_name'] ?? '' }}</p>
    </div>

    <p class="label">Support Delivered:</p>
    @include('backend::admin.documents.templates.partials.option-list', [
        'options' => $defs['support_delivered']['options'] ?? [],
        'selected' => $f['support_delivered'] ?? [],
    ])

    <p class="label">Is there any follow up action from the previous meeting?</p>
    <p>@include('backend::admin.documents.templates.partials.yes-no', ['value' => $f['previous_follow_up'] ?? null])</p>
    <p class="label">If yes, please give details:</p>
    <div class="box">{{ $f['previous_follow_up_details'] ?? '' }}</div>

    <p class="label">What support goal is today’s support session relevant to?</p>
    <div class="box">{{ $f['support_goal'] ?? '' }}</div>

    <p class="label">If support is not relevant to the residents current goals, please explain why?</p>
    <div class="box">{{ $f['goal_not_relevant_reason'] ?? '' }}</div>

    <p class="label">Please give a summary of the support provided:</p>
    <div class="box">{{ $f['support_summary'] ?? '' }}</div>

    <p class="label">Is the resident happy with the support provided?</p>
    <p>@include('backend::admin.documents.templates.partials.yes-no', ['value' => $f['resident_happy'] ?? null])</p>
    <p class="label">Please explain why?</p>
    <div class="box">{{ $f['resident_happy_reason'] ?? '' }}</div>

    <p class="label">Can the support delivered be evidenced?</p>
    <p>@include('backend::admin.documents.templates.partials.yes-no', ['value' => $f['can_be_evidenced'] ?? null])</p>

    <p class="meta-row"><span class="label">How long did the support session take to complete?</span> {{ $f['session_duration'] ?? '' }}</p>

    <div class="signature">
        <table class="signature-boxes">
            <tr>
                <td>@include('backend::admin.documents.templates.partials.signature-box', ['label' => 'Resident Signature', 'value' => $f['resident_signature'] ?? ''])</td>
                <td>@include('backend::admin.documents.templates.partials.signature-box', ['label' => 'Support Worker Signature', 'value' => $f['support_worker_signature'] ?? ''])</td>
            </tr>
        </table>
    </div>
@endsection
