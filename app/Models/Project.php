<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'project_name', 'slug', 'grade', 'likes', 'comments', 'visibility', 'entry_point', 'share_token_hash', 'share_token', 'path'])]
class Project extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    protected function casts(): array
    {
        return [
            'share_token' => 'encrypted',
            'share_expires_at' => 'datetime',
        ];
    }
}
