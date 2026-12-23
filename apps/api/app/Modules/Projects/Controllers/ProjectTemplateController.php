<?php

namespace App\Modules\Projects\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectTemplate;
use App\Models\Task;
use App\Modules\Projects\Services\ProjectTemplates;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Managers start projects from templates; owners and admins write them. */
class ProjectTemplateController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->isManager(), 403);

        return response()->json(['data' => ProjectTemplate::query()->orderBy('id')->get()->map(fn ($t) => $this->present($t))]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $template = ProjectTemplate::create($this->validated($request) + ['created_by' => $request->user()->id]);
        AuditLog::log('template.created', $template);

        return response()->json(['message' => 'تم حفظ القالب / Template saved', 'template' => $this->present($template)], 201);
    }

    public function update(Request $request, ProjectTemplate $template): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $template->update($this->validated($request));
        AuditLog::log('template.updated', $template);

        return response()->json(['message' => 'تم حفظ القالب / Template saved', 'template' => $this->present($template)]);
    }

    public function destroy(Request $request, ProjectTemplate $template): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $template->delete();
        AuditLog::log('template.deleted', $template);

        return response()->json(['message' => 'تم حذف القالب / Template deleted']);
    }

    public function apply(Request $request, Project $project, ProjectTemplates $templates): JsonResponse
    {
        $this->authorize('update', $project);
        $validated = $request->validate(['template_id' => ['required', 'integer', 'exists:project_templates,id']]);

        $template = ProjectTemplate::findOrFail($validated['template_id']);
        $created = $templates->apply($template, $project, $request->user());
        AuditLog::log('project.template_applied', $project, ['template_id' => $template->id, 'tasks' => $created]);

        return response()->json(['message' => "أُضيفت {$created} مهمة من القالب / {$created} tasks added from the template", 'created' => $created], 201);
    }

    public function saveFromProject(Request $request, Project $project, ProjectTemplates $templates): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $validated = $request->validate(['name_ar' => ['required', 'string', 'max:255'], 'name_en' => ['nullable', 'string', 'max:255']]);
        abort_unless($project->tasks()->where('status', '!=', 'cancelled')->exists(), 422, 'لا توجد مهام لحفظها كقالب / There are no tasks to save as a template');

        $template = $templates->fromProject($project, $validated['name_ar'], $validated['name_en'] ?? null, $request->user());
        AuditLog::log('template.created', $template, ['project' => $project->code]);

        return response()->json(['message' => 'تم حفظ القالب / Template saved', 'template' => $this->present($template)], 201);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'phases' => ['required', 'array', 'min:1', 'max:30'],
            'phases.*.title_ar' => ['required', 'string', 'max:255'],
            'phases.*.title_en' => ['nullable', 'string', 'max:255'],
            'phases.*.tasks' => ['required', 'array', 'min:1', 'max:100'],
            'phases.*.tasks.*.title_ar' => ['required', 'string', 'max:255'],
            'phases.*.tasks.*.title_en' => ['nullable', 'string', 'max:255'],
            'phases.*.tasks.*.type' => ['nullable', Rule::in(Task::TYPES)],
            'phases.*.tasks.*.priority' => ['nullable', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'phases.*.tasks.*.points' => ['nullable', 'integer', Rule::in(Task::POINTS)],
        ]);
    }

    /** @return array<string, mixed> */
    private function present(ProjectTemplate $t): array
    {
        return $t->only(['id', 'name_ar', 'name_en', 'description_ar', 'phases'])
            + ['tasks_count' => collect($t->phases)->sum(fn (array $p) => count($p['tasks']))];
    }
}
