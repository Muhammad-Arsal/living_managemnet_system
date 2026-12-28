@php
    $items = $items ?? collect();
    $empty = $empty ?? 'No support work in this list.';
    $allowComplete = $allowComplete ?? true;
@endphp
@if ($items->isEmpty())
    <p class="text-muted mb-0">{{ $empty }}</p>
@else
    <div class="table-responsive lms-table-shell">
        <table class="table table-hover lms-data-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Tenant</th>
                    <th>Work</th>
                    <th>Due</th>
                    <th>Progress</th>
                    <th>Worker</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td>
                            <a href="{{ panel_route('tenants.show', $item['tenancy']->tenant) }}">{{ $item['tenant_name'] }}</a>
                            <div class="text-muted small">{{ $item['property_name'] }} · {{ $item['location'] }}</div>
                        </td>
                        <td>{{ $item['label'] }}</td>
                        <td>
                            <div>{{ $item['due_on']->format('d M Y') }}</div>
                            <div class="text-muted small">{{ $item['week_label'] }}{{ $item['due'] ? '' : ' · coming up' }}</div>
                        </td>
                        <td>
                            @if ($item['type']->isWeekly())
                                {{ $item['completed'] }}/{{ $item['required'] }} · {{ $item['remaining'] }} left
                            @else
                                Every 3 months
                            @endif
                        </td>
                        <td>{{ $item['worker_name'] }}</td>
                        <td class="text-end">
                            @if ($allowComplete && $item['due'])
                                <a href="{{ panel_route('support-visits.complete', [$item['tenancy'], $item['type']->value]) }}" class="btn btn-sm btn-primary">Upload and save</a>
                            @elseif ($allowComplete && $item['upcoming'] && ! $item['type']->isWeekly())
                                <a href="{{ panel_route('support-visits.complete', [$item['tenancy'], $item['type']->value]) }}" class="btn btn-sm btn-outline-primary">Upload and save</a>
                            @else
                                <span class="text-muted small">Not due yet</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
