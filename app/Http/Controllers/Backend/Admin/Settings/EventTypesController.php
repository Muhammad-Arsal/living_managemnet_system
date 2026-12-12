<?php

namespace App\Http\Controllers\Backend\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Admin\Settings\StoreEventTypeRequest;
use App\Http\Requests\Backend\Admin\Settings\UpdateEventTypeRequest;
use App\Models\EventType;
use App\Services\Admin\EventTypeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EventTypesController extends Controller
{
    public function __construct(
        private readonly EventTypeService $eventTypeService,
    ) {}

    public function index(): View
    {
        $eventTypes = $this->eventTypeService->paginate();

        return view('backend::admin.settings.event-types.index', compact('eventTypes'));
    }

    public function create(): View
    {
        return view('backend::admin.settings.event-types.create');
    }

    public function store(StoreEventTypeRequest $request): RedirectResponse
    {
        $this->eventTypeService->store($request->validated());

        return redirect()
            ->route('admin.settings.event-types.index')
            ->with('success', 'Event type created successfully.');
    }

    public function edit(EventType $eventType): View
    {
        return view('backend::admin.settings.event-types.edit', compact('eventType'));
    }

    public function update(UpdateEventTypeRequest $request, EventType $eventType): RedirectResponse
    {
        $this->eventTypeService->update($eventType, $request->validated());

        return redirect()
            ->route('admin.settings.event-types.index')
            ->with('success', 'Event type updated successfully.');
    }

    public function destroy(EventType $eventType): RedirectResponse
    {
        try {
            $this->eventTypeService->delete($eventType);
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->validator->errors()->first());
        }

        return redirect()
            ->route('admin.settings.event-types.index')
            ->with('success', 'Event type deleted successfully.');
    }
}
