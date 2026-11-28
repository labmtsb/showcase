<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;

class ProjectAccessService
{
    /**
     * Check whether user can access project.
     */
    public function canAccess(
        Project $project,
        ?User $user = null,
        ?string $shareToken = null
    ): bool {

        // Public project.
        if ($project->visibility === 'public') {
            return true;
        }

        // Project owner.
        if (
            $user &&
            (int) $user->id === (int) $project->user_id
        ) {
            return true;
        }

        // Shared project.
        if ($project->visibility === 'unlisted') {
            return $shareToken !== null
                && $this->canAccessShareLink($project, $shareToken);
        }

        return false;
    }

    /**
     * Validate project sharing token.
     */
    public function canAccessShareLink(
        Project $project,
        string $token
    ): bool {

        if ($project->visibility !== 'unlisted') {
            return false;
        }

        if (! $project->share_token_hash) {
            return false;
        }

        return hash_equals(
            $project->share_token_hash,
            hash('sha256', $token)
        );
    }
}
