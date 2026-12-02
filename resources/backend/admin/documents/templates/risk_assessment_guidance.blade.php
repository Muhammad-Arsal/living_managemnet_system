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

    <h1 class="guide-title">RISK ASSESSMENT GUIDANCE (RH - 8)</h1>

    <p class="guide-lead">You will need this document to help the resident complete their risk assessment.</p>
    <p>For each of the risk areas please discuss the below points with the resident.</p>
    <p>Use the Risk Assessment Matrix to help the resident score each risk dependent on the likelihood of the risk happening and the severity of the possible outcome. For every risk with a score over 5, a risk management plan should be completed with the resident.</p>

    <h2 class="guide-area">1. Risk of violence &amp; aggression</h2>
    <ul>
        <li>Have there been any recent incidents of violence or aggression? Does the resident lose their temper easily?</li>
        <li>Are there likely to be any incidents of violence or aggression?</li>
        <li>If yes, how severe are the consequences?</li>
        <li>Is the resident likely to cause a disturbance to others (verbally)?</li>
        <li>Is the resident likely to throw or smash up objects?</li>
        <li>Is the resident likely to be verbally abusive to others?</li>
        <li>Is the resident likely to be physically aggressive?</li>
    </ul>

    <h2 class="guide-area">2. Risk to harm to others / from other</h2>
    <ul>
        <li>Has the resident ever been a victim of domestic abuse?</li>
        <li>Is there an ongoing risk?</li>
        <li>Has the resident ever been a perpetrator of domestic abuse?</li>
        <li>Has the resident been involved in any gang related activity?</li>
        <li>Are there only certain areas the resident can live in for safety / fear of violence or abuse?</li>
        <li>Is the resident able to live in shared accommodation, are there any factors that need to be taken into consideration, are they vulnerable?</li>
    </ul>

    <h2 class="guide-area">3. Risk of self-neglect or self-harm</h2>
    <ul>
        <li>Does the resident have a history of self-harm?</li>
        <li>Is the resident likely to self-harm in the future?</li>
        <li>Are there any issues with personal hygiene?</li>
        <li>Does the resident look after their welfare?</li>
    </ul>

    <h2 class="guide-area">4. Risk of deterioration in mental and emotional health</h2>
    <ul>
        <li>Does the resident have any mental health issues?</li>
        <li>Is the resident engaging with mental health services?</li>
        <li>Is the resident taking any medication to help with mental health?</li>
        <li>Is the resident likely to forget to take their medication?</li>
        <li>Is the resident likely to get regular repeat prescriptions?</li>
        <li>Is the resident able to manage their mental health effectively?</li>
    </ul>

    <h2 class="guide-area">5. Risk of deterioration in physical health</h2>
    <ul>
        <li>Does the resident have any physical health issues?</li>
        <li>Is the resident taking any medication to help with physical health?</li>
        <li>Is the resident likely to forget to take their medication?</li>
        <li>Is the resident likely to get regular repeat prescriptions?</li>
        <li>Is the resident’s physical health likely to worsen?</li>
    </ul>

    <h2 class="guide-area">6. Risk associated with substance misuse or other addiction</h2>
    <ul>
        <li>Would the resident advise they have any addictions?</li>
        <li>Is the resident using any drugs or alcohol excessively?</li>
        <li>Is the resident engaging with any relevant support services?</li>
        <li>Is the resident likely to maintain ongoing engagement?</li>
        <li>Is the resident’s safety compromised when under the influence?</li>
        <li>Does substance misuse influence the resident’s mental health?</li>
        <li>Does the substance misuse influence the resident’s physical health?</li>
        <li>Does the addiction lead to financial hardship?</li>
        <li>Does the addiction lead to criminal acts?</li>
    </ul>

    <h2 class="guide-area">7. Risk of financial hardship or difficulties managing finances</h2>
    <ul>
        <li>Does the resident feel they are in receipt of the correct benefits?</li>
        <li>Does the resident have a substance misuse issue or other addiction? Is the resident able to manage their finances effectively?</li>
        <li>Does the resident have any debts?</li>
        <li>Are these debts being repaid, if so, is it manageable?</li>
        <li>Does the resident often rely on foodbanks?</li>
        <li>Is the resident at risk of financial abuse?</li>
    </ul>

    <h2 class="guide-area">8. Risk of offending and /or Anti-Social Behaviour</h2>
    <ul>
        <li>Does the resident have a history of offending behaviour? Is the resident engaging with probation services?</li>
        <li>Is the resident likely to maintain engagement?</li>
        <li>Is the resident associating with any known criminals?</li>
        <li>Does the client have any substance misuse issues increasing the likelihood of criminal activity?</li>
    </ul>

    <h2 class="guide-area">9. Risk associated with learning, understanding or communication difficulties</h2>
    <ul>
        <li>Is English the resident’s second language?</li>
        <li>Can the resident understand and communicate effectively in English?</li>
        <li>Does the resident have a learning difficulty?</li>
        <li>Is the resident able to communicate effectively?</li>
        <li>Does the resident have a physical disability which impacts their communication?</li>
        <li>Is the resident deaf or blind?</li>
        <li>Can the resident read &amp; write and understand correspondence?</li>
    </ul>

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
