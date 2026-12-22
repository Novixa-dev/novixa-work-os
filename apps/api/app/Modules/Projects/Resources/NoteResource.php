<?php

namespace App\Modules\Projects\Resources;

use App\Models\ProjectNote;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Never carries the password itself: clients learn only that one exists and
 * fetch it through the audited reveal endpoint.
 *
 * @mixin ProjectNote
 */
class NoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'content' => $this->content,
            'url' => $this->url,
            'username' => $this->username,
            'has_password' => $this->getRawOriginal('password') !== null,
            'environment' => $this->environment,
            'color' => $this->color,
            'is_pinned' => (bool) $this->is_pinned,
            'user_id' => $this->user_id,
            'author' => $this->author ? ['id' => $this->author->id, 'name' => $this->author->name] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
