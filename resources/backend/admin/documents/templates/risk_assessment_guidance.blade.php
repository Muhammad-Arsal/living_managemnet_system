@extends('backend::admin.documents.templates.layout')

@section('content')
    <style>
        h1.guide-title { color: #2e7d32; font-size: 15pt; }
        p.guide-lead { color: #2e7d32; font-weight: bold; }
        h2.guide-area {
            background: #2e7d32;
            color: #fff;
            border: 0;
            display: inline-block;
            padding: 4px 10px;
            margin: 14px 0 6px;
            font-size: 11pt;
        }
        table.matrix { width: 100%; border-collapse: collapse; margin: 10px 0 8px; }
        table.matrix th, table.matrix td {
            border: 1px solid #333;
            padding: 5px 4px;
            text-align: center;
            vertical-align: middle;
            font-size: 8.5pt;
        }
        table.matrix td.severity { text-align: left; background: #fff; width: 24%; }
        table.matrix td.severity strong { color: #2e7d32; }
        table.matrix td.like { background: #fff; font-size: 8pt; }
        table.matrix td.like strong { color: #2e7d32; }
        table.bands { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.bands td { border: 1px solid #333; text-align: center; padding: 6px 4px; font-size: 9pt; color: #fff; font-weight: bold; }
    </style>

    @include('backend::admin.documents.templates.partials.rh8-guidance-body')
@endsection
