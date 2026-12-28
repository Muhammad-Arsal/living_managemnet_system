@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Save '.$item['label'])

@section('content')
    <div class="row">
        <div class="col-12 col-xl-8">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <p class="lms-page-header__eyebrow">{{ $item['tenant_name'] }}</p>
                        <h5 class="lms-page-header__title">{{ $item['label'] }}</h5>
                        <p class="lms-page-header__subtitle">Upload the document and mark it as saved. The notification comes off after it is saved.</p>
                    </div>
                    <a href="{{ panel_route('support-visits.index') }}" class="lms-page-header__back">Back</a>
                </div>
                <div class="card-body">
                    <p class="mb-3">{{ $item['property_name'] }} · {{ $item['location'] }} · {{ $item['worker_name'] }}</p>
                    <form action="{{ panel_route('support-visits.complete.store', [$tenancy, $item['type']->value]) }}" method="POST" enctype="multipart/form-data" class="row g-3">
                        @csrf
                        <div class="col-md-6">
                            <label for="completed_on" class="form-label">Saved date</label>
                            <input type="date" name="completed_on" id="completed_on" class="form-control @error('completed_on') is-invalid @enderror" value="{{ old('completed_on', now()->toDateString()) }}">
                            @error('completed_on')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea name="notes" id="notes" rows="2" class="form-control @error('notes') is-invalid @enderror">{{ old('notes') }}</textarea>
                            @error('notes')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        @if ($item['type'] === \App\Enums\SupportDutyType::RiskAssessmentReview)
                            @foreach (['RH9' => 'rh9', 'RH10' => 'rh10'] as $code => $prefix)
                                <div class="col-12">
                                    <h6 class="mb-2">{{ $code }}</h6>
                                    <label for="{{ $prefix }}_file" class="form-label">Upload {{ $code }}</label>
                                    <input type="file" name="{{ $prefix }}_file" id="{{ $prefix }}_file" class="form-control @error($prefix.'_file') is-invalid @enderror">
                                    @error($prefix.'_file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    @if (($documentsByCode[$code] ?? collect())->isNotEmpty())
                                        <label for="{{ $prefix }}_document_id" class="form-label mt-2">Or choose a saved {{ $code }} document</label>
                                        <select name="{{ $prefix }}_document_id" id="{{ $prefix }}_document_id" class="form-select @error($prefix.'_document_id') is-invalid @enderror">
                                            <option value="">Select saved document</option>
                                            @foreach ($documentsByCode[$code] as $document)
                                                <option value="{{ $document->id }}" @selected((string) old($prefix.'_document_id') === (string) $document->id)>{{ $document->displayName() }}</option>
                                            @endforeach
                                        </select>
                                        @error($prefix.'_document_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    @endif
                                </div>
                            @endforeach
                        @else
                            <div class="col-12">
                                <label for="document" class="form-label">Upload {{ $item['type']->referenceCode() }}</label>
                                <input type="file" name="document" id="document" class="form-control @error('document') is-invalid @enderror">
                                @error('document')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            @if (($documentsByCode[$item['type']->referenceCode()] ?? collect())->isNotEmpty())
                                <div class="col-12">
                                    <label for="document_id" class="form-label">Or choose a saved {{ $item['type']->referenceCode() }} document</label>
                                    <select name="document_id" id="document_id" class="form-select @error('document_id') is-invalid @enderror">
                                        <option value="">Select saved document</option>
                                        @foreach ($documentsByCode[$item['type']->referenceCode()] as $document)
                                            <option value="{{ $document->id }}" @selected((string) old('document_id') === (string) $document->id)>{{ $document->displayName() }}</option>
                                        @endforeach
                                    </select>
                                    @error('document_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>
                            @endif
                        @endif

                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">Mark as saved</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
