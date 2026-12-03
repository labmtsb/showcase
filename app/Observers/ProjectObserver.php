<?php

namespace App\Observers;

use App\Models\Project;
use App\Services\DashboardCacheService;
use App\Services\ProjectListCacheService;
use App\Services\ShowcaseCacheService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class ProjectObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(
        private DashboardCacheService $dashboardCache,
        private ShowcaseCacheService $showcaseCache,
        private ProjectListCacheService $projectListCache,
    ) {}

    /**
     * Field yang tidak memengaruhi daftar project publik Showcase.
     */
    private const SHOWCASE_IGNORED_FIELDS = [
        'likes',
        'comments',
        'updated_at',
    ];

    private function invalidateDashboard(Project $project): void
    {
        $this->dashboardCache->invalidate((int) $project->user_id);
    }

    private function invalidateShowcase(): void
    {
        $this->showcaseCache->invalidate();
    }

    private function invalidateProjectList(Project $project): void
    {
        $this->projectListCache->invalidate((int) $project->user_id);
    }

    public function created(Project $project): void
    {
        $this->invalidateDashboard($project);
        $this->invalidateShowcase();
        $this->invalidateProjectList($project);
    }

    public function updated(Project $project): void
    {
        $this->invalidateDashboard($project);
        $this->invalidateProjectList($project);

        $changedFields = array_diff(
            array_keys($project->getChanges()),
            self::SHOWCASE_IGNORED_FIELDS
        );

        if (! empty($changedFields)) {
            $this->invalidateShowcase();
        }
    }

    public function deleted(Project $project): void
    {
        $this->invalidateDashboard($project);
        $this->invalidateShowcase();
        $this->invalidateProjectList($project);
    }

    public function restored(Project $project): void
    {
        $this->invalidateDashboard($project);
        $this->invalidateShowcase();
        $this->invalidateProjectList($project);
    }

    public function forceDeleted(Project $project): void
    {
        $this->invalidateDashboard($project);
        $this->invalidateShowcase();
        $this->invalidateProjectList($project);
    }
}
