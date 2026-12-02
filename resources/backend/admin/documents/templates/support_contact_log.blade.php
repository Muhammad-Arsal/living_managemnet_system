@extends('backend::admin.documents.templates.layout')

@section('content')
    @php
        $f = $fields;
        $rows = [];
        for ($i = 1; $i <= 28; $i++) {
            $row = $f['log_'.$i] ?? [];
            if (! is_array($row)) {
                $row = [];
            }
            $rows[] = [
                'date' => (string) ($row['date'] ?? ''),
                'action' => (string) ($row['action'] ?? ''),
                'support_worker_name' => (string) ($row['support_worker_name'] ?? ''),
            ];
        }
    @endphp

    <h1>Support / Contact Log (RH-14)</h1>

    <div class="meta">
        <p class="meta-row"><span class="label">Name of Resident:</span> {{ $f['resident_name'] ?? '' }}</p>
        <p class="meta-row"><span class="label">Address:</span> {{ $f['address'] ?? '' }}</p>
    </div>

    <table class="risk">
        <thead>
            <tr>
                <th style="width:22%">Date</th>
                <th style="width:52%">Action</th>
                <th style="width:26%">Support Worker Name</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row['date'] }}</td>
                    <td>{{ $row['action'] }}</td>
                    <td>{{ $row['support_worker_name'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
