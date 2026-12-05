<?php

use Livewire\Component;
use App\Models\Project;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Services\ProjectStorageService;

new class extends Component {
    public $projectName = '';

    public function save()
    {
        // Basic validation: only letters A-Z allowed.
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

        $path = 'projects/' . Auth::id() . '/' . $slug . '/';

        $disk = Storage::disk('local');

        $storageService = app(ProjectStorageService::class);

        $user = Auth::user();

        $project = null;

        $storageReserved = false;
        $reservedBytes = 0;

        try {
            // Buat record project.
            $project = Project::create([
                'user_id' => Auth::id(),
                'project_name' => $this->projectName,
                'slug' => $slug,
                'path' => $path,
            ]);

            // Buat direktori project.
            if (!$disk->makeDirectory($path) && !$disk->directoryExists($path)) {
                throw new \RuntimeException('Failed to create project directory.');
            }

            // Render template HTML.
            $html = view('templates.project-starter', [
                'projectName' => $project->project_name,
            ])->render();

            /*
             * HITUNG UKURAN STARTER FILE
             */
            $reservedBytes = strlen($html);

            /*
             * RESERVASI STORAGE
             */
            $storageService->reserve($user, $reservedBytes);

            $storageReserved = true;

            /*
             * SIMPAN STARTER FILE
             */
            $stored = $disk->put($path . 'index.html', $html);

            if (!$stored) {
                throw new \RuntimeException('Failed to create starter file.');
            }
        } catch (\Throwable $e) {
            report($e);

            /*
             * HAPUS FILE DAN DIREKTORI YANG SUDAH DIBUAT
             */
            try {
                if ($disk->directoryExists($path)) {
                    $disk->deleteDirectory($path);
                }
            } catch (\Throwable $cleanupException) {
                report($cleanupException);
            }

            /*
             * KEMBALIKAN RESERVASI STORAGE
             *
             * Hanya jika reservasi sebelumnya berhasil.
             */
            if ($storageReserved) {
                try {
                    $storageService->release($user, $reservedBytes);
                } catch (\Throwable $releaseException) {
                    report($releaseException);
                }
            }

            // Rollback project record.
            $project?->delete();

            throw $e;
        }

        // Bersihkan state form.
        $this->reset(['projectName']);

        $this->dispatch('projects-updated');

        $this->dispatch('close-modal')->to(ref: 'addNewProjectModal');

        $this->dispatch('toast', variant: 'success', title: 'Success!', message: 'Add new project successfully.');

        // Refresh penggunaan storage.
        $this->dispatch('project-storage-updated');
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
