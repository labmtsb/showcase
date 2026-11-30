<?php

use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

new class extends Component {
    public User $user;

    public string $name = '';
    public string $email = '';
    public string $nis = '';
    public string $password = '';

    public string $title = 'Edit User';

    public array $breadcrumb = [['name' => 'Users', 'url' => '/users'], ['name' => 'Edit User', 'url' => '#']];

    public function mount(User $user): void
    {
        abort_unless($user->role === 'user', 404);

        $this->user = $user;

        $this->name = $user->name;
        $this->nis = (string) $user->nis;
        $this->email = $user->email;

        array_push($this->breadcrumb, ['name' => $this->name, 'url' => '#']);
    }

    public function rendering($view): void
    {
        $view->layoutData([
            'title' => $this->title,
            'breadcrumb' => $this->breadcrumb,
        ]);
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],

            'nis' => ['required', 'string', 'regex:/^\d{18}$/', Rule::unique('users', 'nis')->ignore($this->user->id), Rule::unique('users', 'username')->ignore($this->user->id)],

            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user->id)],

            'password' => ['nullable', 'string', 'min:8'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 255 karakter.',

            'nis.required' => 'NIS wajib diisi.',
            'nis.regex' => 'NIS harus terdiri dari tepat 18 digit angka.',
            'nis.unique' => 'NIS sudah digunakan.',

            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan.',

            'password.min' => 'Password minimal 8 karakter.',
        ];
    }

    public function update(): void
    {
        $validated = $this->validate();

        $user = User::query()->whereKey($this->user->id)->where('role', 'user')->firstOrFail();

        $user->name = $validated['name'];
        $user->nis = $validated['nis'];

        // Username tetap mengikuti NIS.
        $user->username = $validated['nis'];

        // Email dapat diubah secara independen.
        $user->email = $validated['email'];

        // Password hanya diubah jika diisi.
        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        $this->password = '';

        $this->dispatch('toast', variant: 'success', title: 'Success!', message: 'User berhasil diperbarui.');
    }
};
?>


<div>

    {{-- Page Header --}}
    <div class="flex justify-between items-start mb-4">
        <h2 class="text-xl font-semibold text-heading">
            Edit user
        </h2>


        <a href="{{ route('users') }}" wire:navigate
            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium text-body bg-neutral-primary-soft border border-default rounded-base hover:bg-neutral-secondary-soft transition-colors">
            <x-lucide-arrow-left class="w-4 h-4" />
            Back to Users
        </a>
    </div>

    {{-- Main Content --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        {{-- Edit Form --}}
        <div class="lg:col-span-2">
            <div class="bg-neutral-primary-soft border border-default rounded-base shadow-xs overflow-hidden">

                {{-- Card Header --}}
                <div class="p-5 border-b border-default">
                    <div class="flex items-center gap-3">
                        <div class="flex items-center justify-center w-10 h-10 rounded-lg bg-brand/10 text-brand">
                            <x-lucide-user-round class="w-5 h-5" />
                        </div>

                        <div>
                            <h2 class="text-base font-semibold text-heading">
                                User Information
                            </h2>

                            <p class="text-xs text-body mt-1">
                                Edit personal information and account details.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Form --}}
                <form wire:submit="update" class="p-5 space-y-5">

                    {{-- Name --}}
                    <div>
                        <label for="name" class="block mb-2 text-sm font-medium text-heading">
                            Full Name
                            <span class="text-danger-600">*</span>
                        </label>

                        <div class="relative">
                            <div
                                class="absolute inset-y-0 start-0 flex items-center ps-3 pointer-events-none text-body">
                                <x-lucide-user class="w-4 h-4" />
                            </div>

                            <input id="name" type="text" wire:model="name" autocomplete="name"
                                placeholder="Enter full name"
                                class="block w-full ps-10 p-2.5 text-sm text-body bg-neutral-primary-soft border border-default rounded-base focus:ring-brand focus:border-brand" />
                        </div>

                        @error('name')
                            <p class="mt-2 text-sm text-danger-600 dark:text-danger-400">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- NIS --}}
                    <div>
                        <label for="nis" class="block mb-2 text-sm font-medium text-heading">
                            NIS
                            <span class="text-danger-600">*</span>
                        </label>

                        <div class="relative">
                            <div
                                class="absolute inset-y-0 start-0 flex items-center ps-3 pointer-events-none text-body">
                                <x-lucide-id-card class="w-4 h-4" />
                            </div>

                            <input id="nis" type="text" wire:model="nis" inputmode="numeric" maxlength="18"
                                autocomplete="off" placeholder="Enter 18 digit NIS"
                                class="block w-full ps-10 p-2.5 text-sm text-body bg-neutral-primary-soft border border-default rounded-base focus:ring-brand focus:border-brand" />
                        </div>

                        @error('nis')
                            <p class="mt-2 text-sm text-danger-600 dark:text-danger-400">
                                {{ $message }}
                            </p>
                        @enderror

                        <p class="mt-1.5 text-xs text-body">
                            NIS must contain exactly 18 numeric digits.
                        </p>
                    </div>

                    {{-- Email --}}
                    <div>
                        <label for="email" class="block mb-2 text-sm font-medium text-heading">
                            Email Address
                            <span class="text-danger-600">*</span>
                        </label>

                        <div class="relative">
                            <div
                                class="absolute inset-y-0 start-0 flex items-center ps-3 pointer-events-none text-body">
                                <x-lucide-mail class="w-4 h-4" />
                            </div>

                            <input id="email" type="email" wire:model="email" autocomplete="email"
                                placeholder="Enter email address"
                                class="block w-full ps-10 p-2.5 text-sm text-body bg-neutral-primary-soft border border-default rounded-base focus:ring-brand focus:border-brand" />
                        </div>

                        @error('email')
                            <p class="mt-2 text-sm text-danger-600 dark:text-danger-400">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- Account Information --}}
                    <div class="p-4 bg-neutral-secondary-soft border border-default rounded-base space-y-4">

                        <div class="flex items-center gap-2">
                            <x-lucide-shield-check class="w-4 h-4 text-brand" />

                            <h3 class="text-sm font-semibold text-heading">
                                Account Information
                            </h3>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                            {{-- Username --}}
                            <div class="min-w-0">
                                <p class="text-xs text-body mb-1.5">
                                    Username
                                </p>

                                <div class="flex items-center gap-2">
                                    <x-lucide-at-sign class="w-4 h-4 shrink-0 text-body" />

                                    <p class="text-sm font-medium text-heading break-all">
                                        {{ $nis ?: '-' }}
                                    </p>
                                </div>

                                <p class="text-xs text-body mt-1">
                                    Automatically follows NIS.
                                </p>
                            </div>

                            {{-- Role --}}
                            <div>
                                <p class="text-xs text-body mb-1.5">
                                    User Role
                                </p>

                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium rounded-full bg-brand/10 text-brand">
                                    <x-lucide-user-round class="w-3.5 h-3.5" />
                                    User
                                </span>
                            </div>

                        </div>
                    </div>

                    {{-- Password Section --}}
                    <div class="border-t border-default pt-5 space-y-4">

                        <div class="flex items-start gap-3">
                            <div
                                class="flex items-center justify-center w-9 h-9 rounded-lg bg-neutral-secondary-soft text-body shrink-0">
                                <x-lucide-lock-keyhole class="w-4 h-4" />
                            </div>

                            <div>
                                <h3 class="text-sm font-semibold text-heading">
                                    Change Password
                                </h3>

                                <p class="text-xs text-body mt-1">
                                    Leave this field empty if you don't want to change the current password.
                                </p>
                            </div>
                        </div>

                        <div>
                            <label for="password" class="block mb-2 text-sm font-medium text-heading">
                                New Password
                            </label>

                            <div class="relative" x-data="{ showPassword: false }">
                                <div
                                    class="absolute inset-y-0 start-0 flex items-center ps-3 pointer-events-none text-body">
                                    <x-lucide-lock class="w-4 h-4" />
                                </div>

                                <input id="password" x-bind:type="showPassword ? 'text' : 'password'"
                                    wire:model="password" autocomplete="new-password" placeholder="Enter new password"
                                    class="block w-full ps-10 pe-11 p-2.5 text-sm text-body bg-neutral-primary-soft border border-default rounded-base focus:ring-brand focus:border-brand" />

                                <button type="button" x-on:click="showPassword = !showPassword"
                                    class="absolute inset-y-0 end-0 flex items-center px-3 text-body hover:text-heading"
                                    tabindex="-1">
                                    <x-lucide-eye x-show="!showPassword" class="w-4 h-4" />
                                    <x-lucide-eye-off x-show="showPassword" x-cloak class="w-4 h-4" />
                                </button>
                            </div>

                            @error('password')
                                <p class="mt-2 text-sm text-danger-600 dark:text-danger-400">
                                    {{ $message }}
                                </p>
                            @enderror

                            <p class="mt-1.5 text-xs text-body">
                                Minimum 8 characters.
                            </p>
                        </div>
                    </div>

                    {{-- Form Actions --}}
                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-5 border-t border-default">

                        <a href="{{ route('users') }}" wire:navigate
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium text-body bg-neutral-primary-soft border border-default rounded-base hover:bg-neutral-secondary-soft transition-colors">
                            Cancel
                        </a>

                        <x-button type="submit" label="Update" loading-label="Updating user..." target="update" />

                    </div>

                </form>
            </div>
        </div>

        {{-- Sidebar --}}
        <div class="space-y-5">

            {{-- User Preview --}}
            <div class="bg-neutral-primary-soft border border-default rounded-base shadow-xs overflow-hidden">

                <div class="p-4 border-b border-default">
                    <h3 class="text-sm font-semibold text-heading">
                        Account Preview
                    </h3>

                    <p class="text-xs text-body mt-1">
                        Current account information.
                    </p>
                </div>

                <div class="p-5 space-y-4">

                    {{-- Avatar --}}
                    <div class="flex flex-col items-center text-center">
                        @if ($user->avatar)
                            <img src="{{ asset($user->avatar) }}" alt="{{ $user->name }}"
                                class="w-20 h-20 rounded-full object-cover border border-default" />
                        @else
                            <div
                                class="flex items-center justify-center w-20 h-20 rounded-full bg-neutral-secondary-soft border border-default">
                                <x-lucide-user-round class="w-9 h-9 text-body" />
                            </div>
                        @endif

                        <h3 class="text-base font-semibold text-heading mt-3">
                            {{ $name ?: 'User Name' }}
                        </h3>

                        <p class="text-sm text-body break-all">
                            {{ $email ?: 'Email address' }}
                        </p>
                    </div>

                    <div class="border-t border-default"></div>

                    {{-- Preview Details --}}
                    <div class="space-y-3">

                        <div>
                            <p class="text-xs text-body mb-1">
                                NIS
                            </p>

                            <p class="text-sm font-medium text-heading break-all">
                                {{ $nis ?: '-' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-body mb-1">
                                Username
                            </p>

                            <p class="text-sm font-medium text-heading break-all">
                                {{ $nis ?: '-' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-body mb-1">
                                Email
                            </p>

                            <p class="text-sm font-medium text-heading break-all">
                                {{ $email ?: '-' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-body mb-1">
                                Account Created
                            </p>

                            <p class="text-sm font-medium text-heading">
                                {{ $user->created_at?->format('d M Y') ?? '-' }}
                            </p>
                        </div>

                    </div>
                </div>
            </div>

            {{-- Information Card --}}
            <div class="p-4 bg-brand/5 border border-brand/20 rounded-base">
                <div class="flex items-start gap-3">
                    <x-lucide-info class="w-5 h-5 text-brand shrink-0 mt-0.5" />

                    <div>
                        <h3 class="text-sm font-semibold text-heading">
                            Important Information
                        </h3>

                        <ul class="mt-2 space-y-2 text-xs text-body list-disc ms-3">
                            <li>NIS must contain exactly 18 digits.</li>
                            <li>Username automatically follows NIS.</li>
                            <li>Email can be changed independently.</li>
                            <li>Leaving the password empty preserves the current password.</li>
                        </ul>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
