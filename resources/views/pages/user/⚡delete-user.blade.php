<?php

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\User;

new class extends Component {
    public ?int $userToDelete = null;

    public ?string $userName = null;

    #[On('confirm-delete-user')]
    public function confirmDelete($userId, $userName)
    {
        $this->userToDelete = $userId;

        $this->userName = $userName;

        $this->dispatch('open-modal', name: 'deleteUserModal');
    }

    public function deleteUser()
    {
        $user = User::findOrFail($this->userToDelete);

        $user->delete();

        $this->dispatch('users-updated');

        $this->dispatch('close-modal', name: 'deleteUserModal');

        $this->dispatch('toast', variant: 'success', title: 'Success!', message: 'Delete user successfully.');
    }
};
?>

<div>
    {{-- Delete confirmation modal --}}
    <x-modal name="deleteUserModal" title="Delete user" description="This action cannot be undone." size="md">
        <p class="leading-relaxed text-body mb-5">
            <span class="text-dark dark:text-white block">
                User to delete:
                <span
                    class="bg-warning-soft text-fg-warning text-sm font-medium px-1.5 py-0.5 rounded">{{ $userName }}
                </span>
            </span>

            Are you sure you want to delete this user?
            All associated user data may also be affected.
        </p>

        <x-form livewire action="deleteUser">

            <div class="flex items-center justify-end gap-3">
                <x-button type="button" label="Cancel" variant="secondary"
                    @click="$dispatch('close-modal', {
                        name: 'deleteUserModal'
                    })" />

                <x-button type="submit" label="Delete user" loading-label="Deleting user..." variant="danger"
                    target="deleteUser" />
            </div>
        </x-form>

    </x-modal>
</div>
