<?php

namespace App\Modules\Work\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use App\Modules\Identity\Resources\UserResource;
use App\Support\Notify;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskCommentController extends Controller
{
    public function store(Request $request, Task $task): JsonResponse
    {
        $this->authorize('view', $task);

        $validated = $request->validate([
            'comment' => ['required', 'string', 'max:5000'],
            'mention_ids' => ['sometimes', 'array', 'max:20'],
            'mention_ids.*' => ['integer'],
        ]);

        $comment = $task->comments()->create([
            'user_id' => $request->user()->id,
            'comment' => $validated['comment'],
        ]);

        // Whoever takes part in the discussion hears about the next comment.
        $author = $request->user();
        $previousWatchers = $task->watchers()->get();
        $mentioned = User::query()->whereKey($validated['mention_ids'] ?? [])->get()->filter(fn (User $u) => $u->can('view', $task));
        $task->watchers()->syncWithoutDetaching([$author->id, ...$mentioned->modelKeys()]);

        $excerpt = mb_strimwidth($comment->comment, 0, 120, '…');
        $link = "/tasks?code={$task->code}";
        Notify::send(
            $mentioned->whereNotIn('id', [$author->id]), 'task.mentioned',
            "أشار إليك {$author->name} في {$task->code}", "{$author->name} mentioned you in {$task->code}", $link, bodyAr: $excerpt, bodyEn: $excerpt
        );
        Notify::send(
            $previousWatchers->push($task->assignee)->filter()->whereNotIn('id', [$author->id, ...$mentioned->modelKeys()]), 'comment.added',
            "تعليق جديد على المهمة {$task->code}", "New comment on {$task->code}", $link,
            bodyAr: "{$author->name}: {$excerpt}", bodyEn: "{$author->name}: {$excerpt}"
        );

        AuditLog::log('task.comment_added', $task, [
            'comment_id' => $comment->id,
        ]);

        return response()->json([
            'message' => 'تم إضافة التعليق بنجاح',
            'comment' => [
                'id' => $comment->id,
                'user' => new UserResource($request->user()),
                'comment' => $comment->comment,
                'created_at' => $comment->created_at->toIso8601String(),
            ],
        ], 201);
    }

    public function destroy(Task $task, TaskComment $comment): JsonResponse
    {
        abort_unless($comment->task_id === $task->id, 404);
        if ($comment->user_id !== auth()->id() && ! auth()->user()->isAdmin()) {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        $comment->delete();

        return response()->json(['message' => 'تم حذف التعليق']);
    }
}
