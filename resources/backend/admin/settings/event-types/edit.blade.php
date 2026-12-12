@extends('backend::admin.layouts.app')

@section('title', 'Edit Event Type')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <h5 class="card-header">Edit Event Type</h5>
                <div class="card-body">
                    <p class="text-muted">Deactivating hides this type from new diary entries. Existing entries keep the historical reference.</p>
                    <form action="{{ route('admin.settings.event-types.update', $eventType) }}" method="POST">
                        @csrf
                        @method('PUT')
                        @include('backend::admin.settings.event-types.partials.form', ['eventType' => $eventType])
                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary">Update Type</button>
                            <a href="{{ route('admin.settings.event-types.index') }}" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
