<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Enums\ReferralOrganisationStatus;
use App\Http\Controllers\Concerns\UsesBackendPanel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Admin\Referral\SaveReferralOrganisationRequest;
use App\Http\Requests\Backend\Admin\Referral\StoreReferralOrganisationNoteRequest;
use App\Models\ReferralOrganisation;
use App\Models\ReferralOrganisationNote;
use App\Services\Referrals\ReferralOrganisationService;
use App\Services\Referrals\ReferralPersonService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReferralOrganisationController extends Controller
{
    use UsesBackendPanel;

    public function __construct(
        private readonly ReferralOrganisationService $organisations,
        private readonly ReferralPersonService $people,
    ) {}

    public function index(Request $request): View
    {
        return view('backend::admin.referrals.organisations.index', [
            'organisations' => $this->organisations->paginate(
                $request->string('search')->trim()->toString() ?: null,
                $request->string('status')->toString() ?: null,
            ),
            'waitingCount' => $this->people->countWaiting(),
            'statuses' => ReferralOrganisationStatus::cases(),
        ]);
    }

    public function create(): View
    {
        return view('backend::admin.referrals.organisations.create', [
            'organisation' => null,
            'contacts' => $this->contactRows(null),
            'waitingCount' => $this->people->countWaiting(),
        ]);
    }

    public function store(SaveReferralOrganisationRequest $request): RedirectResponse
    {
        $this->organisations->store($request->validated(), $this->actor());

        return redirect()
            ->route($this->panelRouteName('referrals.organisations.index'))
            ->with('success', 'Referral organisation saved.');
    }

    public function show(ReferralOrganisation $referralOrganisation): View
    {
        $organisation = $this->organisations->present($referralOrganisation);

        return view('backend::admin.referrals.organisations.show', [
            'organisation' => $organisation,
        ]);
    }

    public function edit(ReferralOrganisation $referralOrganisation): View
    {
        $organisation = $this->organisations->present($referralOrganisation);

        return view('backend::admin.referrals.organisations.edit', [
            'organisation' => $organisation,
            'contacts' => $this->contactRows($organisation),
            'waitingCount' => $this->people->countWaiting(),
        ]);
    }

    public function update(SaveReferralOrganisationRequest $request, ReferralOrganisation $referralOrganisation): RedirectResponse
    {
        $this->organisations->update($referralOrganisation, $request->validated());

        return redirect()
            ->route($this->panelRouteName('referrals.organisations.edit'), $referralOrganisation)
            ->with('success', 'Referral organisation updated.');
    }

    public function destroy(ReferralOrganisation $referralOrganisation): RedirectResponse
    {
        $this->organisations->delete($referralOrganisation);

        return redirect()
            ->route($this->panelRouteName('referrals.organisations.index'))
            ->with('success', 'Referral organisation deleted.');
    }

    public function storeNote(StoreReferralOrganisationNoteRequest $request, ReferralOrganisation $referralOrganisation): RedirectResponse
    {
        $this->organisations->addNote($referralOrganisation, $request->validated()['body'], $this->actor());

        return redirect()
            ->route($this->panelRouteName('referrals.organisations.edit'), $referralOrganisation)
            ->with('success', 'Note added.');
    }

    public function destroyNote(ReferralOrganisation $referralOrganisation, ReferralOrganisationNote $referralOrganisationNote): RedirectResponse
    {
        $this->organisations->deleteNote($referralOrganisation, $referralOrganisationNote);

        return redirect()
            ->route($this->panelRouteName('referrals.organisations.edit'), $referralOrganisation)
            ->with('success', 'Note removed.');
    }

    /**
     * @return list<array{id?: int|string|null, name?: string|null, phone?: string|null, email?: string|null}>
     */
    private function contactRows(?ReferralOrganisation $organisation): array
    {
        $submitted = old('contacts');

        if (is_array($submitted)) {
            return $submitted === [] ? [$this->blankContact()] : array_values($submitted);
        }

        if ($organisation === null || $organisation->contacts->isEmpty()) {
            return [$this->blankContact()];
        }

        return $organisation->contacts
            ->map(fn ($contact) => [
                'id' => $contact->id,
                'name' => $contact->name,
                'phone' => $contact->phone,
                'email' => $contact->email,
            ])
            ->all();
    }

    /**
     * @return array{name: string, phone: string, email: string}
     */
    private function blankContact(): array
    {
        return [
            'name' => '',
            'phone' => '',
            'email' => '',
        ];
    }

    private function actor(): ?Model
    {
        $actor = auth(backend_panel())->user();

        return $actor instanceof Model ? $actor : null;
    }
}
