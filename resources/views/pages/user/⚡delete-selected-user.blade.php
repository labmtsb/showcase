<?php

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\User;
use Illuminate\Support\Facades\DB;

new class extends Component {
    public array $selectedUserIds = [];

    #[On('confirm-delete-selected-user')]
    public function confirmDelete(array $ids): void
    {
        // Normalisasi ID dan hilangkan duplikasi.
        $this->selectedUserIds = array_values(array_unique(array_filter(array_map('intval', $ids), fn($id) => $id > 0)));

        // Pastikan ada ID yang dipilih.
        if (empty($this->selectedUserIds)) {
            return;
        }

        // Pastikan terdapat user yang sesuai.
        $validUsers = User::query()->where('role', 'user')->whereIn('id', $this->selectedUserIds)->count();

        if ($validUsers === 0) {
            $this->selectedUserIds = [];

            $this->dispatch('toast', variant: 'warning', title: 'Warning!', message: 'No valid users selected.');

            return;
        }

        $this->dispatch('open-modal', name: 'deleteSelectedUsersModal');
    }

    public function deleteUsers(): void
    {
        if (empty($this->selectedUserIds)) {
            return;
        }

        $deletedCount = DB::transaction(function () {
            return User::query()->where('role', 'user')->whereIn('id', $this->selectedUserIds)->delete();
        });

        $this->selectedUserIds = [];

        $this->dispatch('users-updated');

        $this->dispatch('close-modal', name: 'deleteSelectedUsersModal');

        $this->dispatch('toast', variant: 'success', title: 'Success!', message: "{$deletedCount} users deleted successfully.");
    }
};
?>

<div>
    {{-- Delete confirmation modal --}}
    <x-modal name="deleteSelectedUsersModal" title="Delete selected users" description="This action cannot be undone."
        size="md">
        <div class="mb-5">
            <div class="flex items-start gap-3">
                <div class="flex items-center justify-center w-10 h-10 rounded-full bg-danger/10 shrink-0">
                    <x-lucide-trash-2 class="w-5 h-5 text-danger" />
                </div>

                <div>
                    <h3 class="font-semibold text-heading mb-1">
                        Delete {{ count($selectedUserIds) }} selected users?
                    </h3>

                    <p class="text-sm leading-relaxed text-body">
                        Are you sure you want to delete these users?
                        All associated user data may also be affected.
                    </p>
                </div>
            </div>
        </div>

        <x-form livewire action="deleteUsers">
            <div class="flex items-center justify-end gap-3">
                <x-button type="button" label="Cancel" variant="secondary"
                    @click="$dispatch('close-modal', {
                        name: 'deleteSelectedUsersModal'
                    })" />

                <x-button type="submit" label="Delete users" loading-label="Deleting users..." variant="danger"
                    target="deleteUsers">
                </x-button>
            </div>
        </x-form>
    </x-modal>
</div>
