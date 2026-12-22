<?php

namespace App\Modules\Projects\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectLink;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectLinkController extends Controller
{
    public function store(Request $request, Project $project): JsonResponse
    {
        $this->authorize('view', $project);
        abort_if($request->user()->isGuest(), 403);

        $validated = $this->validated($request);

        $link = $project->links()->create($validated + ['user_id' => $request->user()->id]);
        AuditLog::log('project.link_added', $project, ['link_id' => $link->id]);

        return response()->json([
            'message' => 'تمت الإضافة / Added',
            'link' => $link,
        ], 201);
    }

    public function update(Request $request, Project $project, ProjectLink $link): JsonResponse
    {
        abort_unless($link->project_id === $project->id, 404);
        abort_unless($this->canManage($request->user(), $link), 403);

        $link->update($this->validated($request));
        AuditLog::log('project.link_updated', $project, ['link_id' => $link->id]);

        return response()->json([
            'message' => 'تم تحديث الرابط / Link updated',
            'link' => $link,
        ]);
    }

    public function destroy(Request $request, Project $project, ProjectLink $link): JsonResponse
    {
        abort_unless($link->project_id === $project->id, 404);
        abort_unless($this->canManage($request->user(), $link), 403);

        $link->delete();

        return response()->json(['message' => 'تم الحذف / Deleted']);
    }

    private function canManage(User $user, ProjectLink $link): bool
    {
        return $user->isManager() || (! $user->isGuest() && $link->user_id === $user->id);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['sometimes', 'required', Rule::in(ProjectLink::CATEGORIES)],
            // Only http(s) links: blocks javascript:/data: URLs from being rendered as hrefs.
            'url' => ['nullable', 'url:http,https', 'max:2048', 'required_without:note'],
            'note' => ['nullable', 'string', 'max:5000', 'required_without:url'],
        ]);
    }
}
