<?php

use Livewire\Component;
use App\Models\Project;
use App\Services\IdEncoderService;

new class extends Component {
    public string $title = 'Manage';

    public $project = '';

    public $path = '';

    public array $breadcrumb = [
        [
            'name' => 'Projects',
            'url' => '/projects',
        ],
        [
            'name' => 'Manage',
            'url' => '#',
        ],
    ];

    public function mount($id)
    {
        $id = app(IdEncoderService::class)->decode($id);

        $this->project = Project::where('user_id', Auth::id())->findOrFail($id);

        array_push($this->breadcrumb, ['name' => $this->project->project_name, 'url' => '#']);

        $this->path = 'projects/' . $this->project->user_id . '/' . $this->project->slug;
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

<div>

    {{-- Page Header --}}
    <div class="flex justify-between items-start mb-4">
        <h2 class="text-xl font-semibold text-heading">
            Manage
        </h2>


        <a href="{{ route('projects') }}" wire:navigate
            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium text-body bg-neutral-primary-soft border border-default rounded-base hover:bg-neutral-secondary-soft transition-colors">
            <x-lucide-arrow-left class="w-4 h-4" />
            Back to Projects
        </a>
    </div>

    <div class="w-full grid grid-cols-1 md:grid-cols-5 gap-4">

        <livewire:pages::project.manage.file-tree class="md:col-span-3" :path="$path" />

        <livewire:pages::project.manage.config-project class="md:col-span-2" :id="$project->id" />
    </div>

</div>
