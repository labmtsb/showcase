<?php

use App\Models\User;
use Livewire\Component;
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

        if (!$users || $users->getCollection()->isEmpty()) {
            return false;
        }

        $pageIds = $users->getCollection()->pluck('id')->map(fn($id) => (int) $id)->all();

        return count(array_diff($pageIds, array_map('intval', $this->selectedUserIds))) === 0;
    }

    public function toggleSelectAll(): void
    {
        $users = $this->users;

        if (!$users) {
            return;
        }

        $pageIds = $users->getCollection()->pluck('id')->map(fn($id) => (int) $id)->all();

        $selectedIds = array_map('intval', $this->selectedUserIds);

        // Jika seluruh record halaman ini sudah dipilih,
        // batalkan pilihan pada halaman ini.
        if (count(array_diff($pageIds, $selectedIds)) === 0) {
            $this->selectedUserIds = array_values(array_diff($selectedIds, $pageIds));

            return;
        }

        // Tambahkan seluruh ID halaman ini tanpa duplikasi.
        $this->selectedUserIds = array_values(array_unique([...$selectedIds, ...$pageIds]));
    }
};
?>

<div wire:init="loadUsers" x-on:users-updated.window="$wire.$island('users').loadUsers()">
    {{-- Toolbar --}}
    <div class="flex justify-between items-start mb-4">
        <h2 class="text-xl font-semibold text-heading">
            Users
        </h2>

        <x-button type="button" label=""
            @click="$dispatch('open-modal', {
                name: 'addNewUserModal'
            })">
            <x-lucide-plus class="w-5 h-5 mr-1" />
            Add new user
        </x-button>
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
                @click="$dispatch('open-modal', {
                name: 'deleteSelectedUsersModal'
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
    <livewire:pages::user.delete-user />
</div>
