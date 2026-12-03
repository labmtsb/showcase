<?php

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;

use App\Models\Project;
use Illuminate\Support\Facades\Auth;
use Illuminate\Pagination\LengthAwarePaginator;

new class extends Component {
    use WithPagination;

    public bool $projectsLoading = true;

    private const PER_PAGE = 12;

    /**
     * Lazy loading.
     */
    public function loadProjects(): void
    {
        $this->projectsLoading = false;

        unset($this->projects);
    }

    /**
     * Daftar project dengan pagination.
     */
    #[Computed]
    public function projects(): LengthAwarePaginator
    {
        return Project::query()
            ->where('user_id', Auth::id())
            ->select(['id', 'user_id', 'project_name', 'slug', 'entry_point', 'grade', 'likes', 'comments', 'visibility', 'created_at', 'updated_at'])
            ->latest('updated_at')
            ->latest('id')
            ->paginate(self::PER_PAGE);
    }

    /**
     * Refresh setelah project berubah.
     */
    #[On('projects-updated')]
    public function refreshProjects(): void
    {
        $this->resetPage();

        unset($this->projects);
    }
};
?>


<div wire:init="loadProjects">
    {{-- Toolbar --}}
    <div class="flex justify-between items-start mb-4">

        <h2 class="text-xl font-semibold text-heading">
            Projects
        </h2>

        <x-button type="button" label=""
            @click="$dispatch('open-modal', {
                name: 'addNewProjectModal'
            })">
            <x-lucide-plus class="w-5 h-5 mr-1" />
            Add new project
        </x-button>

    </div>

    <x-data-table :data="$projectsLoading ? null : $this->projects" :paginate="true" :loading="$projectsLoading" :columns="[
        [
            'label' => 'Project name',
            'field' => 'project_name',
            'skeletonWidth' => '130px',
        ],
        [
            'label' => 'Slug',
            'field' => 'slug',
            'skeletonWidth' => '100px',
        ],
        [
            'label' => 'Entry point',
            'field' => 'entry_point',
        ],
        [
            'label' => 'Created at',
            'field' => 'created_at',
        ],
    ]" :row-actions="fn($project) => view('pages.project.partials.actions', ['project' => $project])"
        actions-label="Actions" skeleton="3" hoverable empty-title="No projects found"
        empty-description="Start by creating your first project.">

        {{-- Empty action --}}
        <x-slot:emptyAction>
            <x-button type="button" label=""
                @click="$dispatch('open-modal', {
                    name: 'addNewProjectModal'
                })">
                <x-lucide-plus class="w-5 h-5 mr-1" />
                Add new project
            </x-button>
        </x-slot:emptyAction>

    </x-data-table>

    <livewire:pages::project.create-project />
    <livewire:pages::project.delete-project />

</div>
