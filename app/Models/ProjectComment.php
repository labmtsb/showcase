<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectComment extends Model
{
    protected $fillable = [
        'project_id',
        'user_id',
        'body',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Komentar induk.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(
            ProjectComment::class,
            'parent_id'
        );
    }

    /**
     * Balasan komentar.
     */
    public function replies(): HasMany
    {
        return $this->hasMany(
            ProjectComment::class,
            'parent_id'
        )->with('user:id,name,avatar')->oldest();
    }
}
