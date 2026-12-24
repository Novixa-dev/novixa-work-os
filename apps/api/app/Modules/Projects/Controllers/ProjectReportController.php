<?php

namespace App\Modules\Projects\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectReport;
use App\Models\User;
use App\Modules\Projects\Resources\ReportResource;
use App\Support\Notify;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectReportController extends Controller
{
    public function store(Request $request, Project $project): JsonResponse
    {
        $this->authorize('view', $project);
        abort_if($request->user()->isGuest(), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'in:progress_report,suggestion,risk,review'],
            'content' => ['required', 'string'],
            'status' => ['nullable', 'string', 'in:open,reviewed,approved,resolved'],
        ]);

        $report = $project->reports()->create($validated + [
            'user_id' => $request->user()->id,
            'type' => $validated['type'] ?? 'progress_report',
            'status' => $validated['status'] ?? 'open',
        ]);

        AuditLog::log('project.report_added', $project, ['report_id' => $report->id, 'type' => $report->type]);

        $actor = $request->user();
        $lead = $project->lead;
        if ($lead && $lead->id !== $actor->id) {
            Notify::send(
                [$lead],
                'project.report_added',
                "تقرير جديد في {$project->name_ar}: {$report->title}",
                "New report on {$project->code}: {$report->title}",
                "/projects/{$project->id}?tab=reports",
                bodyAr: "أضاف {$actor->name} تقريراً/مقترحاً جديداً.",
                bodyEn: "{$actor->name} submitted a new {$report->type}.",
            );
        }

        return response()->json([
            'message' => 'تم حفظ التقرير/المقترح بنجاح / Report saved successfully',
            'report' => new ReportResource($report->load('author')),
        ], 201);
    }

    public function update(Request $request, Project $project, ProjectReport $report): JsonResponse
    {
        abort_unless($report->project_id === $project->id, 404);
        abort_unless($this->canManage($request->user(), $report), 403);

        $report->update($request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'type' => ['sometimes', 'required', 'string', 'in:progress_report,suggestion,risk,review'],
            'content' => ['sometimes', 'required', 'string'],
            'status' => ['sometimes', 'required', 'string', 'in:open,reviewed,approved,resolved'],
        ]));

        AuditLog::log('project.report_updated', $project, ['report_id' => $report->id]);

        return response()->json([
            'message' => 'تم تحديث التقرير / Report updated',
            'report' => new ReportResource($report->load('author')),
        ]);
    }

    public function updateStatus(Request $request, Project $project, ProjectReport $report): JsonResponse
    {
        abort_unless($report->project_id === $project->id, 404);
        $user = $request->user();
        abort_unless($this->canManage($user, $report), 403);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:open,reviewed,approved,resolved'],
        ]);

        $report->update($validated);

        return response()->json([
            'message' => 'تم تحديث حالة التقرير / Report status updated',
            'report' => new ReportResource($report->load('author')),
        ]);
    }

    public function destroy(Request $request, Project $project, ProjectReport $report): JsonResponse
    {
        abort_unless($report->project_id === $project->id, 404);
        $user = $request->user();
        abort_unless($this->canManage($user, $report), 403);

        $report->delete();

        return response()->json(['message' => 'تم الحذف / Deleted successfully']);
    }

    private function canManage(User $user, ProjectReport $report): bool
    {
        return $user->isManager() || (! $user->isGuest() && $report->user_id === $user->id);
    }
}
