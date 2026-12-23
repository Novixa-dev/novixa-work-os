<?php

namespace App\Modules\Work\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskTimeEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskTimeController extends Controller
{
    /** People log their own time on any task they can open. */
    public function store(Request $request, Task $task): JsonResponse
    {
        $this->authorize('view', $task);
        abort_if($request->user()->isGuest(), 403);

        $validated = $request->validate([
            'hours' => ['required', 'numeric', 'min:0.05', 'max:24'],
            'spent_on' => ['nullable', 'date', 'before_or_equal:tomorrow'], // tomorrow: the user may be ahead of UTC
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $task->timeEntries()->create([
            'user_id' => $request->user()->id,
            'minutes' => (int) round($validated['hours'] * 60),
            'spent_on' => $validated['spent_on'] ?? now()->toDateString(),
            'note' => $validated['note'] ?? null,
        ]);
        $task->syncActualHours();

        return response()->json(['message' => 'تم تسجيل الوقت / Time logged', 'actual_hours' => (float) $task->actual_hours], 201);
    }

    public function destroy(Request $request, Task $task, TaskTimeEntry $entry): JsonResponse
    {
        abort_unless($entry->task_id === $task->id, 404);
        abort_unless($entry->user_id === $request->user()->id || $request->user()->isAdmin(), 403);

        $entry->delete();
        $task->syncActualHours();

        return response()->json(['message' => 'تم حذف الوقت / Time entry deleted', 'actual_hours' => (float) $task->actual_hours]);
    }
}
