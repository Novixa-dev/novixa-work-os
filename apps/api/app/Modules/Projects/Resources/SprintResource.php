<?php

namespace App\Modules\Projects\Resources;

use App\Models\ProjectSprint;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProjectSprint */
class SprintResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'goal_ar' => $this->goal_ar,
            'goal_en' => $this->goal_en,
            'start_date' => $this->start_date?->format('Y-m-d'),
            'end_date' => $this->end_date?->format('Y-m-d'),
            'status' => $this->status,
            'completed_at' => $this->completed_at?->toIso8601String(),
        ];
    }
}
