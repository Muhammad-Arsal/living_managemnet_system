<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-muted small mb-0">
        @if ($outstandingMaintenance === 0)
            Nothing outstanding at this property.
        @else
            {{ $outstandingMaintenance }} {{ $outstandingMaintenance === 1 ? 'job is' : 'jobs are' }} still open.
        @endif
        Covered by {{ $property->maintenance_responsibility->label() }}.
    </p>
    <a href="{{ panel_route('maintenance.create', $property) }}" class="btn btn-primary lms-btn-add">
        <i class="iconify" data-icon="bx:bx-plus"></i>
        Add job
    </a>
</div>

@if ($maintenanceJobs->count() > 0)
    <div class="table-responsive lms-table-shell">
        <table class="table table-hover lms-data-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Date</th>
                    <th class="d-none d-md-table-cell">Type</th>
                    <th>Description</th>
                    <th class="d-none d-lg-table-cell">Contractor</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($maintenanceJobs as $job)
                    <tr>
                        <td>{{ $job->reference }}</td>
                        <td>{{ $job->reported_at->format('d M Y') }}</td>
                        <td class="d-none d-md-table-cell">{{ $job->type->label() }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($job->description, 80) }}</td>
                        <td class="d-none d-lg-table-cell">{{ $job->contractor ?: '—' }}</td>
                        <td>
                            @if ($job->isOutstanding())
                                <span class="lms-badge lms-badge--warning"><span class="lms-badge__dot"></span>Open</span>
                            @else
                                <span class="lms-badge lms-badge--success"><span class="lms-badge__dot"></span>Done</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="lms-actions justify-content-end flex-wrap">
                                <a href="{{ panel_route('maintenance.show', [$property, $job]) }}" class="lms-action-btn lms-action-btn--view">
                                    <i class="iconify" data-icon="bx:bx-show"></i>
                                    <span>View</span>
                                </a>
                                <a href="{{ panel_route('maintenance.edit', [$property, $job]) }}" class="lms-action-btn lms-action-btn--edit">
                                    <i class="iconify" data-icon="bx:bx-edit-alt"></i>
                                    <span>Edit</span>
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $maintenanceJobs->appends(['tab' => 'maintenance'])->links() }}</div>
@else
    <p class="text-muted mb-0">No maintenance has been logged for this property yet.</p>
@endif
