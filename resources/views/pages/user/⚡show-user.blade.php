<?php

use App\Models\User;
use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;

new class extends Component {
    use WithPagination;

    public string $title = 'Users';

    public bool $usersLoaded = false;

    public string $search = '';

    public array $selectedUserIds = [];

    public array $breadcrumb = [['name' => 'Users', 'url' => '#']];

    public function rendering($view)
    {
        $view->layoutData([
            'title' => $this->title,
            'breadcrumb' => $this->breadcrumb,
        ]);
    }

    public function loadUsers(): void
    {
        $this->usersLoaded = true;

        // Hapus cache computed property agar query dijalankan kembali.
        unset($this->users);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();

        $this->selectedUserIds = [];

        unset($this->users);
    }

    #[Computed]
    public function users()
    {
        if (!$this->usersLoaded) {
            return null;
        }

        return User::query()
            ->where('role', 'user')
            ->when($this->search !== '', function ($query) {
                $search = trim($this->search);

                $query->where(function ($query) use ($search) {
                    $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10);
    }

    #[Computed]
    public function allCurrentPageSelected(): bool
    {
        $users = $this->users;

        if (!$users || $users->isEmpty()) {
            return false;
        }

        $pageIds = $users->getCollection()->pluck('id')->map(fn($id) => (int) $id)->all();

        $selectedIds = array_map('intval', $this->selectedUserIds);

        return !empty($pageIds) && empty(array_diff($pageIds, $selectedIds));
    }

    public function toggleSelectAll(bool $checked): void
    {
        $users = $this->users;

        if (!$users || $users->isEmpty()) {
            $this->selectedUserIds = [];

            unset($this->allCurrentPageSelected);

            return;
        }

        $pageIds = $users->getCollection()->pluck('id')->map(fn($id) => (int) $id)->all();

        $selectedIds = array_map('intval', $this->selectedUserIds);

        if ($checked) {
            // Tambahkan seluruh ID halaman aktif.
            $this->selectedUserIds = array_values(array_unique([...$selectedIds, ...$pageIds]));
        } else {
            // Hapus pilihan hanya pada halaman aktif.
            $this->selectedUserIds = array_values(array_diff($selectedIds, $pageIds));
        }

        unset($this->allCurrentPageSelected);
    }

    #[On('users-updated')]
    public function refreshUsers(): void
    {
        // Bersihkan seluruh pilihan.
        $this->selectedUserIds = [];

        // Reset pagination.
        $this->resetPage();

        // Invalidasi computed properties.
        unset($this->users);
        unset($this->allCurrentPageSelected);
    }
};
?>

<div wire:init="loadUsers">
    {{-- Toolbar --}}
    <div class="flex justify-between items-start mb-4">
        <h2 class="text-xl font-semibold text-heading">
            Users
        </h2>

        <div>
            <x-button type="button" label="" variant="secondary"
                @click="$dispatch('open-modal', {
                    name: 'bulkCreateUsersModal'
                })">
                <x-lucide-list-end class="w-5 h-5 mr-1" />
                Bulk add users
            </x-button>
            <x-button type="button" label=""
                @click="$dispatch('open-modal', {
                    name: 'addNewUserModal'
                })">
                <x-lucide-plus class="w-5 h-5 mr-1" />
                Add new user
            </x-button>
        </div>

    </div>

    {{-- Data Table --}}
    <x-data-table :data="$this->users" :columns="[
        [
            'label' => 'Avatar',
            'field' => 'avatar',
            'slot' => fn($user) => view('components.avatar', ['user' => $user]),
        ],
        [
            'label' => 'Name',
            'field' => 'name',
        ],
        [
            'label' => 'Email',
            'field' => 'email',
        ],
        [
            'label' => 'NIS',
            'field' => 'nis',
        ],
    ]" :loading="!$usersLoaded" :row-actions="fn($user) => view('pages.user.partials.actions', ['user' => $user])" actions-label="Actions"
        skeleton="3" hoverable empty-title="No users found" searchable
        search-placeholder="Search name, email, or NIS..." wire:model.live.debounce.100ms="search" selectable
        selected-model="selectedUserIds" :all-selected="$this->allCurrentPageSelected" select-all-action="toggleSelectAll" :selected-count="count($selectedUserIds)"
        empty-description="There are currently no registered users." paginate sortable>

        {{-- Selection Actions --}}
        <x-slot:selectionActions>
            <x-button type="button" variant="danger" label=""
                @click="$dispatch('confirm-delete-selected-user', {
                    ids: $wire.selectedUserIds
                })">
                <x-lucide-trash-2 class="w-4 h-4 mr-1" />

                Delete ({{ count($selectedUserIds) }})
            </x-button>
        </x-slot:selectionActions>

        {{-- Empty action --}}
        <x-slot:emptyAction>
            <x-button type="button" label=""
                @click="$dispatch('open-modal', {
                    name: 'addNewUserModal'
                })">
                <x-lucide-plus class="w-5 h-5 mr-1" />
                Add new user
            </x-button>
        </x-slot:emptyAction>
    </x-data-table>

    {{-- Child Components --}}
    <livewire:pages::user.create-user />
    <livewire:pages::user.bulk-create-user />
    <livewire:pages::user.delete-user />
    <livewire:pages::user.delete-selected-user />
</div>
