<?php

use Livewire\Component;
use App\Models\Project;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Auth;
use App\Services\ProjectStorageService;

new class extends Component {
    public ?int $projectToDelete = null;

    public ?string $projectName = null;

    #[On('confirm-delete-project')]
    public function confirmDelete($projectId, $projectName)
    {
        // Verify project ownership.
        Project::where('user_id', Auth::id())->findOrFail($projectId);

        $this->projectToDelete = $projectId;

        $this->projectName = $projectName;

        $this->dispatch('open-modal', name: 'deleteProjectModal');
    }

    public function deleteProject()
    {
        $user = Auth::user();

        $project = Project::where('user_id', $user->id)->findOrFail($this->projectToDelete);

        $path = 'projects/' . $user->id . '/' . $project->slug . '/';

        $disk = Storage::disk('local');

        $storageService = app(ProjectStorageService::class);

        /*
         * HITUNG TOTAL UKURAN STORAGE
         *
         * Hitung seluruh file di dalam project,
         * termasuk file dalam subfolder.
         */
        $deletedBytes = 0;

        if ($disk->directoryExists($path)) {
            $files = $disk->allFiles($path);

            $deletedBytes = (int) collect($files)->sum(fn($file) => (int) $disk->size($file));

            /*
             * HAPUS DIREKTORI PROJECT
             */
            $deleted = $disk->deleteDirectory($path);

            if (!$deleted) {
                $this->dispatch('toast', variant: 'error', title: 'Delete Failed!', message: 'Failed to delete project files. Please try again.');

                return;
            }
        }

        /*
         * KEMBALIKAN STORAGE
         *
         * Hanya dilakukan setelah direktori berhasil dihapus.
         */
        if ($deletedBytes > 0) {
            try {
                $storageService->release($user, $deletedBytes);
            } catch (\Throwable $e) {
                report($e);

                $this->dispatch('toast', variant: 'error', title: 'Storage Update Failed!', message: 'Project files were deleted, but storage usage could not be updated.');

                return;
            }
        }

        /*
         * HAPUS RECORD PROJECT
         */
        $project->delete();

        // Bersihkan state.
        $this->projectToDelete = null;

        $this->dispatch('projects-updated');

        $this->dispatch('close-modal', name: 'deleteProjectModal');

        $this->dispatch('toast', variant: 'success', title: 'Success!', message: 'Delete project successfully.');

        $this->dispatch('project-storage-updated');
    }
};
?>

<div>
    {{-- Delete confirmation modal --}}
    <x-modal name="deleteProjectModal" title="Delete project" description="This action cannot be undone." size="md">
        <p class="leading-relaxed text-body mb-5">
            <span class="text-dark dark:text-white block">
                Project to delete:
                <span
                    class="bg-warning-soft text-fg-warning text-sm font-medium px-1.5 py-0.5 rounded">{{ $projectName }}
                </span>
            </span>

            Are you sure you want to delete this project?
            All associated project data may also be affected.
        </p>

        <x-form livewire action="deleteProject">

            <div class="flex items-center justify-end gap-3">
                <x-button type="button" label="Cancel" variant="secondary"
                    @click="$dispatch('close-modal', {
                        name: 'deleteProjectModal'
                    })" />

                <x-button type="submit" label="Delete project" loading-label="Deleting project..." variant="danger"
                    target="deleteProject" />
            </div>
        </x-form>

    </x-modal>
</div>
