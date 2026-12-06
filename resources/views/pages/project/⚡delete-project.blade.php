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
        <x-form livewire action="deleteProject">

            <div class="space-y-5">

                {{-- Warning --}}
                <div class="flex items-start gap-3 rounded-lg border border-danger/20 bg-danger/5 p-4">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-danger/10 text-danger">
                        <x-lucide-triangle-alert class="size-5" />
                    </div>

                    <div class="min-w-0">
                        <h6 class="text-sm font-semibold text-heading">
                            Permanently delete this project?
                        </h6>

                        <p class="mt-1 text-xs leading-relaxed text-body">
                            Deleting this project will permanently remove its files and associated data.
                            This action cannot be reversed.
                        </p>
                    </div>
                </div>

                {{-- Project information --}}
                <div class="rounded-lg border border-default bg-neutral-secondary-soft p-4">
                    <p class="mb-2 text-xs font-medium text-body">
                        PROJECT TO DELETE
                    </p>

                    <div class="flex items-center gap-3">
                        <div
                            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-neutral-tertiary text-body">
                            <x-lucide-folder class="size-5" />
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-heading">
                                {{ $projectName }}
                            </p>

                            <p class="mt-0.5 text-xs text-body">
                                Project and its associated files
                            </p>
                        </div>

                        <x-lucide-trash-2 class="size-5 shrink-0 text-danger" />
                    </div>
                </div>

                {{-- Confirmation message --}}
                <p class="text-xs leading-relaxed text-body">
                    Please make sure you have backed up any important files before proceeding.
                </p>

            </div>

            {{-- Footer --}}
            <div class="mt-6 flex flex-col-reverse gap-2 border-t border-default pt-4 sm:flex-row sm:justify-end">

                <x-button type="button" label="Cancel" variant="secondary"
                    @click="$dispatch('close-modal', { name: 'deleteProjectModal' })" />

                <x-button type="submit" label="Delete project" loading-label="Deleting project..." variant="danger"
                    target="deleteProject" />

            </div>

        </x-form>
    </x-modal>

</div>
