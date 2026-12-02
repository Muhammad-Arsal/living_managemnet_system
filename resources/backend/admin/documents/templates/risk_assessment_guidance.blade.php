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

    @php
        $f = $fields;
        $sections = [];
        foreach ($definitions ?? [] as $key => $definition) {
            $section = $definition['section'] ?? null;
            if (! is_string($section) || $section === '') {
                continue;
            }
            $sections[$section][$key] = $definition;
        }
    @endphp

    <h1 class="guide-title">RISK ASSESSMENT GUIDANCE (RH - 8)</h1>

    <div class="meta">
        <p class="meta-row"><span class="label">Name of resident:</span> {{ $f['resident_name'] ?? '' }}</p>
        <p class="meta-row"><span class="label">Address:</span> {{ $f['address'] ?? '' }}</p>
        <p class="meta-row"><span class="label">Name of support worker:</span> {{ $f['support_worker'] ?? '' }}</p>
        <p class="meta-row"><span class="label">Date:</span> {{ $f['assessment_date'] ?? '' }}</p>
    </div>

    <p class="guide-lead">You will need this document to help the resident complete their risk assessment.</p>
    <p>For each of the risk areas please discuss the below points with the resident.</p>
    <p>Use the Risk Assessment Matrix to help the resident score each risk dependent on the likelihood of the risk happening and the severity of the possible outcome. For every risk with a score over 5, a risk management plan should be completed with the resident.</p>

    @foreach ($sections as $title => $items)
        <h2 class="guide-area">{{ $title }}</h2>
        @foreach ($items as $key => $definition)
            @if (($definition['role'] ?? '') === 'score')
                <p class="meta-row"><span class="label">Score:</span> {{ $f[$key] ?? '' }}</p>
            @elseif (($definition['role'] ?? '') === 'plan')
                <p class="label">Risk management plan (complete when the score is over 5):</p>
                <div class="box">{{ $f[$key] ?? '' }}</div>
            @elseif (($definition['type'] ?? '') === 'textarea')
                <p>{{ $definition['label'] }}</p>
                <div class="box">{{ $f[$key] ?? '' }}</div>
            @else
                <p>
                    {{ $definition['label'] }}
                    @include('backend::admin.documents.templates.partials.yes-no', ['value' => $f[$key] ?? null])
                </p>
            @endif
        @endforeach
    @endforeach

    <h2 class="guide-area">Risk Assessment Matrix</h2>

    @php
        $heat = [
            'g' => 'background:#c6e6b3;color:#111;',
            'y' => 'background:#ffe08a;color:#111;',
            'o' => 'background:#f4a261;color:#111;',
            'r' => 'background:#e53935;color:#fff;',
            'd' => 'background:#7f1d1d;color:#fff;',
        ];
        $matrix = [
            ['Catastrophic', 'Risks will cause extensive damage and long-term effect', ['5','10','15','20','25'], ['o','r','r','d','d']],
            ['Major', 'Risks will cause significant loss, injury, or damage', ['4','8','12','16','20'], ['y','o','r','r','d']],
            ['Serious', 'Risk may cause considerable loss, injury, or damage', ['3','6','9','12','15'], ['y','y','o','r','r']],
            ['Marginal', 'Risk may cause minor loss but little overall effect', ['2','4','6','8','10'], ['g','g','y','o','r']],
            ['Negligible', 'Risk has minimal damage or no long-term effect', ['1','2','3','4','5'], ['g','g','g','y','o']],
        ];
        $likelihood = [
            ['Unlikely', 'Not expected to occur'],
            ['Remote', 'Not expected but possible'],
            ['Occasional', 'May occur intermittently'],
            ['Likely', 'Expected to occur eventually'],
            ['Frequent', 'Likely to occur soon or often'],
        ];
    @endphp

    <table class="matrix">
        <tbody>
            @foreach ($matrix as $row)
                <tr>
                    <td class="severity">
                        <strong>{{ $row[0] }}</strong><br>
                        {{ $row[1] }}
                    </td>
                    @foreach ($row[2] as $index => $score)
                        <td style="{{ $heat[$row[3][$index]] }} font-size:14pt; font-weight:bold;">{{ $score }}</td>
                    @endforeach
                </tr>
            @endforeach
            <tr>
                <td class="like"></td>
                @foreach ($likelihood as $item)
                    <td class="like"><strong>{{ $item[0] }}</strong><br>{{ $item[1] }}</td>
                @endforeach
            </tr>
        </tbody>
    </table>

    <table class="bands">
        <tr>
            <td style="background:#7cb342;">Low Risk<br>1–4</td>
            <td style="background:#f9a825; color:#111;">Medium Risk<br>5–9</td>
            <td style="background:#e53935;">High Risk<br>10–16</td>
            <td style="background:#7f1d1d;">Extremely High Risk / Critical<br>20–25</td>
        </tr>
    </table>
@endsection
