<?php
namespace App\Observers;

use App\Models\Project;
use App\Services\ShowcaseCacheService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class ProjectObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(
        private ShowcaseCacheService $showcaseCache
    ) {}

    /**
     * Field yang tidak memengaruhi data statis Showcase.
     */
    private const IGNORED_FIELDS = [
        'likes',
        'comments',
        'updated_at',
    ];

    /**
     * Proyek dibuat.
     */
    public function created(Project $project): void
    {
        $this->showcaseCache->invalidate();
    }

    /**
     * Proyek diperbarui.
     */
    public function updated(Project $project): void
    {
        $changedFields = array_keys($project->getChanges());

        $relevantChanges = array_diff(
            $changedFields,
            self::IGNORED_FIELDS
        );

        if (! empty($relevantChanges)) {
            $this->showcaseCache->invalidate();
        }
    }

    /**
     * Proyek dihapus.
     */
    public function deleted(Project $project): void
    {
        $this->showcaseCache->invalidate();
    }

    /**
     * Proyek dipulihkan.
     */
    public function restored(Project $project): void
    {
        $this->showcaseCache->invalidate();
    }

    /**
     * Proyek dihapus permanen.
     */
    public function forceDeleted(Project $project): void
    {
        $this->showcaseCache->invalidate();
    }
}
