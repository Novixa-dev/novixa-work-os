<?php

namespace App\Modules\Work\Resources;

use App\Models\Task;
use App\Modules\Identity\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Task */
class TaskDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $base = (new TaskResource($this->resource))->toArray($request);

        $base['subtasks'] = TaskResource::collection($this->whenLoaded('subtasks'));
        $base['dependencies'] = TaskResource::collection($this->whenLoaded('dependencies'));
        $base['dependents'] = TaskResource::collection($this->whenLoaded('dependents'));
        $base['watchers'] = UserResource::collection($this->whenLoaded('watchers'));
        $base['comments'] = $this->whenLoaded('comments', fn () => $this->comments->map(fn ($c) => [
            'id' => $c->id,
            'user' => new UserResource($c->user),
            'comment' => $c->comment,
            'created_at' => $c->created_at?->toIso8601String(),
        ]));
        $base['can'] = [
            'update' => $request->user()?->can('update', $this->resource) ?? false,
            'delete' => $request->user()?->can('delete', $this->resource) ?? false,
        ];
        $base['time_entries'] = $this->whenLoaded('timeEntries', fn () => $request->user()?->isGuest() ? [] : $this->timeEntries->map(fn ($e) => [
            'id' => $e->id,
            'user' => ['id' => $e->user->id, 'name' => $e->user->name],
            'hours' => round($e->minutes / 60, 2),
            'spent_on' => $e->spent_on->format('Y-m-d'),
            'note' => $e->note,
        ]));
        $base['attachments'] = $this->whenLoaded('attachments', fn () => $this->attachments->map(fn ($a) => [
            'id' => $a->id,
            'filename' => $a->filename,
            'size_bytes' => $a->size_bytes,
            'mime_type' => $a->mime_type,
            'user' => new UserResource($a->user),
            'created_at' => $a->created_at?->toIso8601String(),
        ]));

        return $base;
    }
}
