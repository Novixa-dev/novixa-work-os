<?php

namespace App\Modules\Projects\Resources;

use App\Models\Project;
use App\Modules\Identity\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Project */
class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'description_ar' => $this->description_ar,
            'description_en' => $this->description_en,
            'type' => $this->type,
            'status' => $this->status,
            'priority' => $this->priority,
            'is_focused' => (bool) $this->is_focused,
            'sort_order' => (int) $this->sort_order,
            'lead_id' => $this->lead_id,
            'lead' => $this->whenLoaded('lead', fn () => new UserResource($this->lead)),
            'product_id' => $this->product_id,
            'product' => $this->whenLoaded('product', fn () => [
                'id' => $this->product->id,
                'name_ar' => $this->product->name_ar,
                'name_en' => $this->product->name_en,
                'slug' => $this->product->slug,
            ]),
            'client_id' => $this->client_id,
            'client' => $this->whenLoaded('client', fn () => [
                'id' => $this->client->id,
                'name_ar' => $this->client->name_ar,
                'name_en' => $this->client->name_en,
            ]),
            'members' => $this->whenLoaded('members', fn () => UserResource::collection($this->members)),
            'links' => $this->whenLoaded('links', fn () => $this->links->map(fn ($l) => [
                'id' => $l->id,
                'title' => $l->title,
                'category' => $l->category ?? 'other',
                'url' => $l->url,
                'note' => $l->note,
                'user_id' => $l->user_id,
                'author' => $l->author ? ['id' => $l->author->id, 'name' => $l->author->name] : null,
                'created_at' => $l->created_at?->toIso8601String(),
            ])),
            // Credential cards are for the team only, never for guests (external clients).
            'notes' => $this->whenLoaded('notes', fn () => NoteResource::collection(
                $request->user()?->isGuest() ? $this->notes->reject(fn ($n) => $n->isSecret())->values() : $this->notes
            )),
            'reports' => $this->whenLoaded('reports', fn () => ReportResource::collection($this->reports)),
            'milestones' => $this->whenLoaded('milestones', fn () => MilestoneResource::collection($this->milestones)),
            'sprints' => $this->whenLoaded('sprints', fn () => SprintResource::collection($this->sprints)),
            'tasks_count' => $this->whenCounted('tasks'),
            'overdue_tasks_count' => $this->whenCounted('overdue_tasks'),
            'completed_tasks_count' => $this->whenCounted('completed_tasks'),
            'start_date' => $this->start_date?->format('Y-m-d'),
            'due_date' => $this->due_date?->format('Y-m-d'),
            'progress_percentage' => (int) $this->progress_percentage,
            'can' => $this->when($request->user() !== null && $this->relationLoaded('members'), fn () => [
                'update' => $request->user()->can('update', $this->resource),
                'archive' => $request->user()->can('delete', $this->resource),
                'manage_finance' => $request->user()->can('manageFinance', $this->resource),
                'contribute' => ! $request->user()->isGuest(),
            ]),
            'archived_at' => $this->archived_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
