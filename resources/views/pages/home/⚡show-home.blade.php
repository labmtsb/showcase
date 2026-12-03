<?php

use Livewire\Component;
use App\Models\Project;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use App\Services\DashboardCacheService;

new class extends Component {
    public string $title = 'Home';

    public array $breadcrumb = [];

    public array $stats = [];

    public bool $statsLoading = true;

    public $recentProjects = null;

    public bool $recentProjectsLoading = true;

    public function mount()
    {
        $this->loadStats();
    }

    public function loadDashboard()
    {
        $this->loadStats();
        $this->loadRecentProjects();
    }

    public function loadStats(): void
    {
        $this->statsLoading = true;

        $userId = (int) Auth::id();

        $cache = app(DashboardCacheService::class);

        $this->stats = Cache::remember($cache->statsKey($userId), now()->addMinutes($cache->statsTtl()), function () use ($userId) {
            $result = Project::query()
                ->where('user_id', $userId)
                ->selectRaw(
                    '
                    COUNT(*) as total_projects,
                    COALESCE(SUM(likes), 0) as total_likes,
                    COALESCE(SUM(comments), 0) as total_comments,
                    COALESCE(AVG(grade), 0) as average_grade
                ',
                )
                ->first();

            return [
                'projects' => (int) $result->total_projects,
                'likes' => (int) $result->total_likes,
                'comments' => (int) $result->total_comments,
                'grade' => round((float) $result->average_grade, 1),
            ];
        });

        $this->statsLoading = false;
    }

    public function loadRecentProjects(): void
    {
        $this->recentProjectsLoading = true;

        $userId = (int) Auth::id();

        $cache = app(DashboardCacheService::class);

        $projectIds = Cache::remember($cache->recentProjectsKey($userId), now()->addMinutes($cache->recentProjectsTtl()), fn() => Project::query()->where('user_id', $userId)->latest('updated_at')->limit(3)->pluck('id')->all());

        if (empty($projectIds)) {
            $this->recentProjects = collect();
        } else {
            $projects = Project::query()->where('user_id', $userId)->whereIn('id', $projectIds)->get()->keyBy('id');

            // Mempertahankan urutan project dari cache.
            $this->recentProjects = collect($projectIds)->map(fn($id) => $projects->get($id))->filter()->values();
        }

        $this->recentProjectsLoading = false;
    }

    #[On('projects-updated')]
    public function refreshDashboard(): void
    {
        // Observer akan menangani invalidasi cache.
        // Di sini cukup mengambil ulang data dari cache terbaru.
        $this->loadDashboard();
    }

    public function rendering($view)
    {
        $view->layoutData([
            'title' => $this->title,
            'breadcrumb' => $this->breadcrumb,
        ]);
    }
};
?>

<div class="space-y-4">

    <div class="flex justify-between items-center mb-4">

        <h2 class="text-xl font-semibold text-heading">
            Home
        </h2>

    </div>

    {{-- stats cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <x-stats-card title="Total Projects" :value="number_format($stats['projects'])" description="Projects you have created" variant="brand"
            :loading="$statsLoading" href="{{ route('projects') }}">
            <x-slot:icon>
                <x-lucide-folder-kanban class="w-5 h-5" />
            </x-slot:icon>
        </x-stats-card>

        <x-stats-card title="Total Likes" :value="number_format($stats['likes'])" description="Likes across all projects" :loading="$statsLoading"
            variant="danger">
            <x-slot:icon>
                <x-lucide-heart class="w-5 h-5" />
            </x-slot:icon>
        </x-stats-card>

        <x-stats-card title="Total Comments" :value="number_format($stats['comments'])" description="Comments across all projects"
            :loading="$statsLoading" variant="info">
            <x-slot:icon>
                <x-lucide-message-circle class="w-5 h-5" />
            </x-slot:icon>
        </x-stats-card>

        <x-stats-card title="Average Grade" :value="$stats['grade']" description="Average grade of your projects"
            variant="success" :loading="$statsLoading">
            <x-slot:icon>
                <x-lucide-chart-no-axes-combined class="w-5 h-5" />
            </x-slot:icon>
        </x-stats-card>

    </div>


    {{-- Recent Projects --}}
    <div wire:init="loadRecentProjects">

        <x-recent-projects :data="$recentProjects" :loading="$recentProjectsLoading" title="Recent Projects"
            description="Your recently updated projects" :limit="3" skeleton="3" empty-title="No projects yet"
            empty-description="Start creating your first project." view-all-url="{{ route('projects') }}">

            {{-- Empty Action --}}
            <x-slot:emptyAction>
                <x-button type="button" label=""
                    @click="$dispatch('open-modal', {
                        name: 'addNewProjectModal'
                    })">
                    <x-lucide-plus class="w-4 h-4 mr-1" />
                    Create your first project
                </x-button>
            </x-slot:emptyAction>

        </x-recent-projects>

    </div>

    <livewire:pages::project.create-project />

</div>
