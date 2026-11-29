<?php

use Livewire\Component;
use App\Models\Project;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

new class extends Component {
    public $projectName = '';

    public function save()
    {
        // basic validation: only letters A-Z allowed
        $this->validate(
            [
                'projectName' => ['required', 'string', 'max:125', 'regex:/^[A-Za-z\s]+$/', Rule::unique('projects', 'project_name')->where(fn($query) => $query->where('user_id', Auth::id()))],
            ],
            [
                'projectName.regex' => 'Project name may only contain letters A-Z (no numbers or symbols).',
                'projectName.unique' => 'You already have a project with this name.',
            ],
        );

        $slug = Str::slug($this->projectName);

        $path = 'projects/' . Auth::id() . '/' . Str::slug($this->projectName) . '/';

        $disk = Storage::disk('local');

        $project = null;

        try {
            $project = Project::create([
                'user_id' => Auth::id(),
                'project_name' => $this->projectName,
                'slug' => $slug,
                'path' => $path,
            ]);

            $disk->makeDirectory($path);

            $html = view('templates.project-starter', [
                'projectName' => $project->project_name,
            ])->render();

            if (!$disk->put($path . 'index.html', $html)) {
                throw new \RuntimeException('Failed to create starter file.');
            }
        } catch (\Throwable $e) {
            // Rollback project record if already created
            $project?->delete();

            // Remove incomplete project directory
            $disk->deleteDirectory($path);

            throw $e;
        }

        $this->reset(['projectName']);

        $this->dispatch('projects-updated');

        $this->dispatch('close-modal')->to(ref: 'addNewProjectModal');

        $this->dispatch('toast', variant: 'success', title: 'Success!', message: 'Add new project successfully.');
    }
};
?>

<div>
    <x-modal name="addNewProjectModal" title="Add new project">

        <x-form livewire action="save">
            <x-text-input name="projectName" label="Your porject name" placeholder="Landing Page" wire:model="projectName"
                x-ref="autofocus" required />

            <div class="flex items-center justify-end gap-3">
                <x-button type="button" label="Cancel" variant="secondary"
                    @click="$dispatch('close-modal', { name: 'addNewProjectModal' })" />

                <x-button type="submit" label="Add project" loading-label="Adding project..." target="save" />

            </div>
        </x-form>

    </x-modal>
</div>
