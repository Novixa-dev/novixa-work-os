<?php

namespace App\Modules\Projects\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectNote;
use App\Models\User;
use App\Modules\Projects\Resources\NoteResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectNoteController extends Controller
{
    public function store(Request $request, Project $project): JsonResponse
    {
        $this->authorize('view', $project);
        abort_if($request->user()->isGuest(), 403);

        $note = $project->notes()->create($this->validated($request, creating: true) + ['user_id' => $request->user()->id]);

        AuditLog::log('project.note_added', $project, ['note_id' => $note->id, 'type' => $note->type]);

        return response()->json([
            'message' => 'تم حفظ البطاقة بنجاح / Info card saved successfully',
            'note' => new NoteResource($note->refresh()->load('author')),
        ], 201);
    }

    public function update(Request $request, Project $project, ProjectNote $note): JsonResponse
    {
        abort_unless($note->project_id === $project->id, 404);
        abort_unless($this->canManage($request->user(), $note), 403);

        // The form never receives the stored password, so an absent key keeps it and an explicit null clears it.
        $note->update($this->validated($request, creating: false));

        AuditLog::log('project.note_updated', $project, ['note_id' => $note->id]);

        return response()->json([
            'message' => 'تم تحديث البطاقة / Info card updated',
            'note' => new NoteResource($note->load('author')),
        ]);
    }

    /** Returns one vault password to a team member and records who read it. */
    public function reveal(Request $request, Project $project, ProjectNote $note): JsonResponse
    {
        abort_unless($note->project_id === $project->id, 404);
        $this->authorize('view', $project);
        abort_if($request->user()->isGuest(), 403);

        AuditLog::log('project.credential_revealed', $project, ['note_id' => $note->id, 'title' => $note->title]);

        return response()->json(['password' => $note->password])
            ->header('Cache-Control', 'no-store');
    }

    public function togglePin(Request $request, Project $project, ProjectNote $note): JsonResponse
    {
        abort_unless($note->project_id === $project->id, 404);
        abort_unless($this->canManage($request->user(), $note), 403);

        $note->update(['is_pinned' => ! $note->is_pinned]);

        return response()->json([
            'message' => 'تم تحديث التثبيت / Pin status updated',
            'note' => new NoteResource($note->load('author')),
        ]);
    }

    public function destroy(Request $request, Project $project, ProjectNote $note): JsonResponse
    {
        abort_unless($note->project_id === $project->id, 404);
        abort_unless($this->canManage($request->user(), $note), 403);

        $note->delete();

        AuditLog::log('project.note_deleted', $project, ['note_id' => $note->id, 'type' => $note->type]);

        return response()->json(['message' => 'تم الحذف / Deleted successfully']);
    }

    private function canManage(User $user, ProjectNote $note): bool
    {
        return $user->isManager() || (! $user->isGuest() && $note->user_id === $user->id);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $creating): array
    {
        return $request->validate([
            'title' => [...($creating ? [] : ['sometimes']), 'required', 'string', 'max:255'],
            'type' => ['sometimes', 'required', 'string', 'in:note,credential,plan,dashboard,custom'],
            'content' => ['nullable', 'string'],
            'url' => ['nullable', 'url:http,https', 'max:2048'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:500'],
            'environment' => ['nullable', 'string', 'in:production,staging,development,internal'],
            'color' => ['nullable', 'string', 'max:50'],
            'is_pinned' => ['sometimes', 'required', 'boolean'],
        ]);
    }
}
