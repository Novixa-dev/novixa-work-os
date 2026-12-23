<?php

namespace App\Modules\Projects\Requests;

use App\Models\ProjectLink;
use App\Models\ProjectMilestone;
use App\Models\ProjectSprint;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates a project plan file (see docs/PROJECT-PLAN-IMPORT.md). */
class ProjectImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $priorities = Rule::in(['low', 'medium', 'high', 'urgent']);

        return [
            'version' => ['required', 'integer', 'in:1'],

            'product' => ['nullable', 'array'],
            'product.slug' => ['required_with:product', 'string', 'max:100', 'alpha_dash'],
            'product.name_ar' => ['required_with:product', 'string', 'max:255'],
            'product.name_en' => ['required_with:product', 'string', 'max:255'],
            'product.tagline_ar' => ['nullable', 'string', 'max:255'],
            'product.tagline_en' => ['nullable', 'string', 'max:255'],
            'product.description_ar' => ['nullable', 'string'],
            'product.description_en' => ['nullable', 'string'],
            'product.lifecycle_status' => ['nullable', Rule::in(['ideation', 'in_development', 'beta', 'active', 'sunset'])],
            'product.repository_url' => ['nullable', 'url:http,https'],
            'product.website_url' => ['nullable', 'url:http,https'],
            'product.documentation_url' => ['nullable', 'url:http,https'],

            'project' => ['required', 'array'],
            'project.code' => ['required', 'string', 'max:16', 'regex:/^[A-Za-z0-9-]+$/'],
            'project.name_ar' => ['required', 'string', 'max:255'],
            'project.name_en' => ['nullable', 'string', 'max:255'],
            'project.description_ar' => ['nullable', 'string'],
            'project.description_en' => ['nullable', 'string'],
            'project.type' => ['required', Rule::in(['internal_product', 'client_delivery', 'operational'])],
            'project.status' => ['nullable', Rule::in(['planning', 'active', 'on_hold', 'completed'])],
            'project.priority' => ['nullable', $priorities],
            'project.is_focused' => ['nullable', 'boolean'],
            'project.sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'project.start_date' => ['nullable', 'date'],
            'project.due_date' => ['nullable', 'date', 'after_or_equal:project.start_date'],

            'milestones' => ['nullable', 'array', 'max:100'],
            'milestones.*.key' => ['required', 'string', 'max:50', 'distinct'],
            'milestones.*.title_ar' => ['required', 'string', 'max:255', 'distinct'],
            'milestones.*.title_en' => ['nullable', 'string', 'max:255'],
            'milestones.*.due_date' => ['nullable', 'date'],
            'milestones.*.status' => ['nullable', Rule::in(ProjectMilestone::STATUSES)],

            'sprints' => ['nullable', 'array', 'max:100'],
            'sprints.*.number' => ['required', 'integer', 'min:0', 'max:999', 'distinct'],
            'sprints.*.name_ar' => ['required', 'string', 'max:255'],
            'sprints.*.name_en' => ['nullable', 'string', 'max:255'],
            'sprints.*.goal_ar' => ['nullable', 'string', 'max:2000'],
            'sprints.*.goal_en' => ['nullable', 'string', 'max:2000'],
            'sprints.*.start_date' => ['nullable', 'date'],
            'sprints.*.end_date' => ['nullable', 'date'],
            'sprints.*.status' => ['nullable', Rule::in(ProjectSprint::STATUSES)],

            'tasks' => ['nullable', 'array', 'max:500'],
            'tasks.*.code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]+$/', 'distinct'],
            'tasks.*.title_ar' => ['required', 'string', 'max:255'],
            'tasks.*.title_en' => ['nullable', 'string', 'max:255'],
            'tasks.*.description_ar' => ['nullable', 'string'],
            'tasks.*.description_en' => ['nullable', 'string'],
            'tasks.*.status' => ['nullable', Rule::in(['backlog', 'todo', 'in_progress', 'in_review', 'done', 'cancelled'])],
            'tasks.*.priority' => ['nullable', $priorities],
            'tasks.*.type' => ['nullable', Rule::in(Task::TYPES)],
            'tasks.*.points' => ['nullable', 'integer', Rule::in(Task::POINTS)],
            'tasks.*.start_date' => ['nullable', 'date'],
            'tasks.*.due_date' => ['nullable', 'date'],
            'tasks.*.estimated_hours' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'tasks.*.sprint' => ['nullable', 'integer', Rule::in(array_column((array) $this->input('sprints', []), 'number'))],
            'tasks.*.milestone' => ['nullable', 'string', Rule::in(array_column((array) $this->input('milestones', []), 'key'))],

            'links' => ['nullable', 'array', 'max:100'],
            'links.*.title' => ['required', 'string', 'max:160'],
            'links.*.url' => ['required', 'url:http,https', 'max:2048', 'distinct'],
            'links.*.category' => ['nullable', Rule::in(ProjectLink::CATEGORIES)],

            // Credentials are deliberately not importable: they belong in the vault, not in a file.
            'notes' => ['nullable', 'array', 'max:100'],
            'notes.*.title' => ['required', 'string', 'max:255', 'distinct'],
            'notes.*.type' => ['nullable', Rule::in(['note', 'plan'])],
            'notes.*.content' => ['required', 'string'],
            'notes.*.is_pinned' => ['nullable', 'boolean'],
        ];
    }
}
