<aside class="lms-onboard__sidebar" aria-label="Onboarding steps">
    <p class="lms-onboard__sidebar-title">Onboarding steps</p>
    <ol class="lms-onboard__steps">
        @foreach ($steps as $item)
            @php
                $status = $item['status'];
                $isCurrent = (int) $item['number'] === (int) $stepNumber;
                $stepperClass = $status->stepperClass();
            @endphp
            <li>
                <a href="{{ panel_route('tenants.onboarding.show', ['tenant' => $tenant, 'step' => $item['number']]) }}"
                   class="lms-onboard__step {{ $stepperClass }} @if ($isCurrent) is-current @endif"
                   @if ($isCurrent) aria-current="step" @endif>
                    <span class="lms-onboard__step-num">{{ str_pad((string) $item['number'], 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="lms-onboard__step-copy">
                        <span class="lms-onboard__step-code">{{ $item['code'] }}</span>
                        <span class="lms-onboard__step-name">{{ $item['name'] }}</span>
                        <span class="lms-onboard__step-status">{{ $status->label() }}</span>
                    </span>
                </a>
            </li>
        @endforeach
    </ol>
</aside>
