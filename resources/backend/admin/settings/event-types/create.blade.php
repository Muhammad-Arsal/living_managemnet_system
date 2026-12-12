@extends('backend::admin.layouts.app')

@section('title', 'Create Event Type')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <h5 class="card-header">Create Event Type</h5>
                <div class="card-body">
                    <form action="{{ route('admin.settings.event-types.store') }}" method="POST">
                        @csrf
                        @include('backend::admin.settings.event-types.partials.form', ['eventType' => null])
                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary">Create Type</button>
                            <a href="{{ route('admin.settings.event-types.index') }}" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
