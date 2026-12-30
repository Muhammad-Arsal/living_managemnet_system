<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'Document' }}</title>
    <style>
        @page { margin: 24mm 18mm; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11pt;
            color: #111;
            line-height: 1.45;
        }
        h1 { font-size: 16pt; margin: 0 0 6px; text-align: center; }
        h2 { font-size: 12pt; margin: 18px 0 8px; border-bottom: 1px solid #222; padding-bottom: 4px; }
        h3 { font-size: 11pt; margin: 14px 0 6px; }
        p { margin: 0 0 8px; }
        .meta { margin: 14px 0; }
        .meta-row { margin: 0 0 4px; }
        .label { font-weight: bold; }
        .value { border-bottom: 1px dotted #666; display: inline-block; min-width: 180px; padding: 0 4px; }
        .box {
            border: 1px solid #333;
            padding: 8px 10px;
            margin: 8px 0 12px;
            min-height: 28px;
            white-space: pre-wrap;
        }
        .section { margin-bottom: 12px; }
        .muted { color: #444; font-size: 10pt; }
        .signature { margin-top: 28px; }
        .signature-line { margin-top: 18px; }
        .signature-box { margin: 14px 0 18px; page-break-inside: avoid; }
        .signature-box__label { font-weight: bold; margin-bottom: 6px; font-size: 10pt; }
        .signature-box__pad {
            border: 1px solid #333;
            min-height: 70px;
            height: 70px;
            padding: 6px 8px;
            background: #fff;
        }
        .signature-box__pad img {
            max-height: 58px;
            max-width: 100%;
        }
        .signature-box__typed {
            display: inline-block;
            margin-top: 18px;
            font-family: "Times New Roman", Times, serif;
            font-size: 16pt;
            font-style: italic;
        }
        .signature-boxes {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }
        .signature-boxes td {
            width: 50%;
            vertical-align: top;
            padding-right: 10px;
        }
        table.risk { width: 100%; border-collapse: collapse; margin: 8px 0 14px; }
        table.risk th, table.risk td {
            border: 1px solid #333;
            padding: 6px;
            vertical-align: top;
            font-size: 9.5pt;
        }
        table.risk th { background: #f3f3f3; text-align: left; }
        ul { margin: 4px 0 10px 18px; padding: 0; }
        li { margin-bottom: 3px; }
        ul.option-list { list-style: none; margin: 6px 0 10px; padding: 0; }
        ul.option-list li { margin: 0 0 4px; }
        .center { text-align: center; }
        .mt { margin-top: 16px; }
        .tenant-signature {
            margin-top: 28px;
            page-break-inside: avoid;
        }
        .tenant-signature img {
            max-height: 70px;
            max-width: 240px;
        }
        table.rh5-shell,
        table.rh5 {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.rh5-shell {
            margin: 12px 0 0;
        }
        table.rh5 {
            margin: 0;
        }
        table.rh5-shell + table.rh5,
        table.rh5 + table.rh5 {
            margin-top: -1px;
        }
        table.rh5-shell .rh5-shell-main table.rh5 th:first-child,
        table.rh5-shell .rh5-shell-main table.rh5 td:first-child {
            border-left: 0;
        }
        table.rh5-shell .rh5-shell-main table.rh5 th:last-child,
        table.rh5-shell .rh5-shell-main table.rh5 td:last-child {
            border-right: 0;
        }
        table.rh5-shell .rh5-shell-main table.rh5:first-child tr:first-child th,
        table.rh5-shell .rh5-shell-main table.rh5:first-child tr:first-child td {
            border-top: 0;
        }
        table.rh5-shell .rh5-shell-main table.rh5:last-child tr:last-child th,
        table.rh5-shell .rh5-shell-main table.rh5:last-child tr:last-child td {
            border-bottom: 0;
        }
        table.rh5-shell > tbody > tr > td {
            border: 1px solid #bfbfbf;
            padding: 0;
            vertical-align: top;
        }
        table.rh5-shell > tbody > tr > td.rh5-shell-main {
            width: 72%;
        }
        table.rh5-shell > tbody > tr > td.rh5-photo-col {
            width: 28%;
            background: #fff;
            text-align: center;
            padding: 0 8px 10px;
        }
        table.rh5 th,
        table.rh5 td {
            border: 1px solid #bfbfbf;
            padding: 6px 8px;
            vertical-align: top;
            font-size: 10pt;
            word-wrap: break-word;
        }
        table.rh5 th {
            background: #f2f2f2;
            text-align: left;
            font-weight: bold;
        }
        table.rh5 .rh5-label-col { width: 28%; }
        table.rh5 .rh5-value-col { width: 72%; }
        table.rh5 .rh5-half-col { width: 22%; }
        table.rh5 .rh5-third-label { width: 18%; }
        table.rh5 .rh5-third-value { width: 15.33%; }
        table.rh5 .rh5-sign-label { width: 24%; }
        table.rh5 .rh5-sign-value { width: 26%; }
        table.rh5 .rh5-notes {
            height: 18mm;
            white-space: pre-wrap;
        }
        .rh5-photo-head {
            background: #e8e8e8;
            border-bottom: 1px solid #bfbfbf;
            font-weight: bold;
            font-size: 9pt;
            line-height: 1.3;
            padding: 6px;
            margin: 0 -8px 10px;
            text-align: center;
        }
        .resident-photo-frame {
            width: 35mm;
            height: 45mm;
            margin: 0 auto;
            border: 1px solid #666;
            text-align: center;
            overflow: hidden;
        }
        img.resident-photo {
            width: 35mm;
            height: 45mm;
        }
        img.rh5-signature {
            max-height: 16mm;
            max-width: 48mm;
        }
    </style>
</head>
<body>
    @yield('content')
    @if (! empty($includeSignature) && ! empty($signatureDataUri))
        <div class="tenant-signature">
            <p class="label">Resident signature</p>
            <img src="{{ $signatureDataUri }}" alt="Resident signature">
        </div>
    @endif
    @if (! empty($appendStaffSignature))
        <div class="tenant-signature">
            <p class="label">Staff signature</p>
            <img src="{{ $staffSigner['signature'] }}" alt="Staff signature">
            @if (! empty($staffCaption))
                <p class="muted">{{ $staffCaption }}</p>
            @endif
        </div>
    @endif
</body>
</html>
