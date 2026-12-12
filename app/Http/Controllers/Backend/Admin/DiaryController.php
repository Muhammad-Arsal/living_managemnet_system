<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Enums\DiaryCalendarMode;
use App\Http\Controllers\Concerns\UsesBackendPanel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Admin\Diary\DestroyDiaryEntryRequest;
use App\Http\Requests\Backend\Admin\Diary\DiaryEventsRequest;
use App\Http\Requests\Backend\Admin\Diary\StoreDiaryEntryRequest;
use App\Http\Requests\Backend\Admin\Diary\UpdateDiaryEntryRequest;
use App\Models\DiaryEntry;
use App\Services\Diary\DiaryService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DiaryController extends Controller
{
    use AuthorizesRequests;
    use UsesBackendPanel;

    public function __construct(
        private readonly DiaryService $diaryService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', DiaryEntry::class);

        $initialDate = rescue(fn () => $request->date('date'), null, false);

        return view('backend::admin.diary.index', [
            ...$this->diaryService->formOptions(),
            'mode' => DiaryCalendarMode::fromInput($request->string('mode')->toString()),
            'initialDate' => $initialDate?->toDateString(),
            'focusEntryId' => $request->integer('entry') ?: null,
        ]);
    }

    public function events(DiaryEventsRequest $request): JsonResponse
    {
        return response()->json($this->diaryService->calendarEvents(
            $request->user(),
            $request->mode(),
            $request->validated('start'),
            $request->validated('end'),
        ));
    }

    public function store(StoreDiaryEntryRequest $request): JsonResponse|RedirectResponse
    {
        $entry = $this->diaryService->create($request->user(), $request->validated());

        return $this->mutationResponse($request, $entry, 'Diary entry created.', 201);
    }

    public function show(Request $request, DiaryEntry $diaryEntry): JsonResponse|RedirectResponse
    {
        $this->authorize('view', $diaryEntry);

        if (! $request->expectsJson()) {
            return redirect()->route($this->panelRouteName('diary.index'), [
                'date' => $diaryEntry->start_at->toDateString(),
                'entry' => $diaryEntry->id,
            ]);
        }

        $actor = $request->user();

        return response()->json([
            'data' => $this->diaryService->details(
                $diaryEntry,
                $actor->can('update', $diaryEntry),
                $actor->can('delete', $diaryEntry),
            ),
        ]);
    }

    public function update(UpdateDiaryEntryRequest $request, DiaryEntry $diaryEntry): JsonResponse|RedirectResponse
    {
        $entry = $this->diaryService->update($diaryEntry, $request->validated(), $request->editScope());

        return $this->mutationResponse($request, $entry, 'Diary entry updated.');
    }

    public function destroy(DestroyDiaryEntryRequest $request, DiaryEntry $diaryEntry): JsonResponse|RedirectResponse
    {
        $removed = $this->diaryService->delete($diaryEntry, $request->editScope());
        $message = $removed > 1 ? "{$removed} diary entries deleted." : 'Diary entry deleted.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'removed' => $removed]);
        }

        return redirect()
            ->route($this->panelRouteName('diary.index'))
            ->with('success', $message);
    }

    private function mutationResponse(Request $request, DiaryEntry $entry, string $message, int $status = 200): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'data' => ['id' => $entry->id, 'start_at' => $entry->start_at->format('Y-m-d\TH:i:s')],
            ], $status);
        }

        return redirect()
            ->route($this->panelRouteName('diary.index'), ['date' => $entry->start_at->toDateString()])
            ->with('success', $message);
    }
}
