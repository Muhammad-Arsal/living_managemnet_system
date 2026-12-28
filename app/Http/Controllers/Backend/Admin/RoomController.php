<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Http\Controllers\Concerns\UsesBackendPanel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Admin\Property\AssignRoomTenancyRequest;
use App\Http\Requests\Backend\Admin\Property\EndTenancyRequest;
use App\Http\Requests\Backend\Admin\Property\StoreRoomRequest;
use App\Http\Requests\Backend\Admin\Property\UpdateRoomRequest;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenant;
use App\Services\Admin\RoomService;
use App\Services\Admin\TenancyService;
use App\Services\Admin\TenantOnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class RoomController extends Controller
{
    use UsesBackendPanel;

    public function __construct(
        private readonly RoomService $roomService,
        private readonly TenancyService $tenancyService,
        private readonly TenantOnboardingService $onboardingService,
    ) {}

    public function store(StoreRoomRequest $request, Property $property): RedirectResponse
    {
        try {
            $this->roomService->store($property, $request->validated());
        } catch (ValidationException $exception) {
            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', $exception->validator->errors()->first());
        }

        return redirect()
            ->route($this->panelRouteName('properties.edit'), ['property' => $property, 'tab' => 'rooms'])
            ->with('success', 'Room added successfully.');
    }

    public function update(UpdateRoomRequest $request, Property $property, Room $room): RedirectResponse
    {
        try {
            $this->roomService->update($property, $room, $request->validated());
        } catch (ValidationException $exception) {
            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', $exception->validator->errors()->first());
        }

        return redirect()
            ->route($this->panelRouteName('properties.edit'), ['property' => $property, 'tab' => 'rooms'])
            ->with('success', 'Room updated successfully.');
    }

    public function destroy(Property $property, Room $room): RedirectResponse
    {
        try {
            $this->roomService->delete($property, $room);
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->validator->errors()->first());
        }

        return redirect()
            ->route($this->panelRouteName('properties.edit'), ['property' => $property, 'tab' => 'rooms'])
            ->with('success', 'Room deleted successfully.');
    }

    public function storeTenancy(AssignRoomTenancyRequest $request, Property $property, Room $room): RedirectResponse
    {
        abort_unless((int) $room->property_id === (int) $property->id, 404);

        $tenant = Tenant::query()->findOrFail($request->validated('tenant_id'));

        try {
            $onboarding = $this->onboardingService->beginForPlacement(
                $tenant,
                $property,
                $request->validated('started_on'),
                $room,
                (int) ($request->validated('visits_per_week') ?? 0),
                (int) ($request->validated('housing_checks_per_week') ?? 0),
                $request->validated('support_staff_id') !== null ? (int) $request->validated('support_staff_id') : null,
            );
        } catch (ValidationException $exception) {
            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', $exception->validator->errors()->first())
                ->with('onboard_room_id', $room->id);
        }

        return redirect()
            ->route($this->panelRouteName('tenants.onboarding.show'), [
                'tenant' => $tenant,
                'step' => $onboarding->current_step,
            ])
            ->with('success', 'Onboarding started. The tenant will be allocated to this room when onboarding is submitted.');
    }

    public function endTenancy(EndTenancyRequest $request, Property $property, Room $room): RedirectResponse
    {
        abort_unless((int) $room->property_id === (int) $property->id, 404);

        try {
            $this->tenancyService->endCurrentRoom($room, $request->validated('ended_on'));
        } catch (ValidationException $exception) {
            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', $exception->validator->errors()->first());
        }

        return redirect()
            ->route($this->panelRouteName('properties.edit'), ['property' => $property, 'tab' => 'rooms'])
            ->with('success', 'Room tenancy ended successfully.');
    }
}
