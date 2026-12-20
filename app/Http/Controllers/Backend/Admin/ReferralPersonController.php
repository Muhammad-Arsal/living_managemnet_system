<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Enums\ReferralAccommodation;
use App\Enums\ReferralGender;
use App\Http\Controllers\Concerns\UsesBackendPanel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Admin\Referral\SaveReferralPersonRequest;
use App\Models\ReferralPerson;
use App\Services\Referrals\ReferralOrganisationService;
use App\Services\Referrals\ReferralPersonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReferralPersonController extends Controller
{
    use UsesBackendPanel;

    public function __construct(
        private readonly ReferralPersonService $people,
        private readonly ReferralOrganisationService $organisations,
    ) {}

    public function index(Request $request): View
    {
        $organisationId = $request->integer('organisation') ?: null;

        return view('backend::admin.referrals.people.index', [
            'people' => $this->people->paginate(
                $request->string('search')->trim()->toString() ?: null,
                $request->string('gender')->toString() ?: null,
                $request->string('accommodation')->toString() ?: null,
                $organisationId,
            ),
            'organisations' => $this->organisations->options(),
            'waitingCount' => $this->people->countWaiting(),
            'genders' => ReferralGender::cases(),
            'accommodations' => ReferralAccommodation::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('backend::admin.referrals.people.create', [
            'person' => null,
            'organisations' => $this->organisations->options(),
            'waitingCount' => $this->people->countWaiting(),
            'prefillOrganisationId' => $request->integer('organisation') ?: null,
            'genders' => ReferralGender::cases(),
            'accommodations' => ReferralAccommodation::cases(),
        ]);
    }

    public function store(SaveReferralPersonRequest $request): RedirectResponse
    {
        $this->people->store($request->validated());

        return redirect()
            ->route($this->panelRouteName('referrals.people.index'))
            ->with('success', 'Referral person added to the waiting list.');
    }

    public function show(ReferralPerson $referralPerson): View
    {
        $referralPerson->loadMissing('organisation');

        return view('backend::admin.referrals.people.show', [
            'person' => $referralPerson,
        ]);
    }

    public function edit(ReferralPerson $referralPerson): View
    {
        return view('backend::admin.referrals.people.edit', [
            'person' => $referralPerson,
            'organisations' => $this->organisations->options(),
            'waitingCount' => $this->people->countWaiting(),
            'prefillOrganisationId' => null,
            'genders' => ReferralGender::cases(),
            'accommodations' => ReferralAccommodation::cases(),
        ]);
    }

    public function update(SaveReferralPersonRequest $request, ReferralPerson $referralPerson): RedirectResponse
    {
        $this->people->update($referralPerson, $request->validated());

        return redirect()
            ->route($this->panelRouteName('referrals.people.edit'), $referralPerson)
            ->with('success', 'Referral person updated.');
    }

    public function destroy(ReferralPerson $referralPerson): RedirectResponse
    {
        $this->people->delete($referralPerson);

        return redirect()
            ->route($this->panelRouteName('referrals.people.index'))
            ->with('success', 'Person removed from the waiting list.');
    }
}
