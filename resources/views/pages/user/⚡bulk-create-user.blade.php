<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;
use Livewire\Attributes\On;

new class extends Component {
    public string $rawData = '';

    public array $previewRows = [];

    public bool $previewGenerated = false;

    public bool $canSave = false;

    #[On('open-bulk-create-user-modal')]
    public function openModal(): void
    {
        $this->reset(['rawData', 'previewRows', 'previewGenerated', 'canSave']);

        $this->dispatch('open-modal', name: 'bulkCreateUsersModal');
    }

    /**
     * Membaca data hasil paste dari Excel.
     */
    private function parseInput(): array
    {
        $lines = preg_split('/\R/u', trim($this->rawData));

        $rows = [];

        foreach ($lines as $index => $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $name = '';
            $nis = '';
            $errors = [];

            // Format utama: kolom Excel dipisahkan TAB.
            if (str_contains($line, "\t")) {
                $columns = explode("\t", $line);

                $name = trim($columns[0] ?? '');
                $nis = trim($columns[1] ?? '');

                if (count($columns) !== 2) {
                    $errors[] = 'Jumlah kolom harus tepat 2.';
                }
            } else {
                // Alternatif: nama diikuti NIS yang dipisahkan spasi.
                if (preg_match('/^(.*?)\s+(\d+)$/u', $line, $matches)) {
                    $name = trim($matches[1]);
                    $nis = trim($matches[2]);
                } else {
                    $name = $line;
                    $errors[] = 'Format baris tidak dikenali.';
                }
            }

            if ($name === '') {
                $errors[] = 'Nama wajib diisi.';
            }

            if (!preg_match('/^\d{18}$/D', $nis)) {
                $errors[] = 'NIS harus terdiri dari tepat 18 digit angka.';
            }

            $rows[] = [
                'line' => $index + 1,
                'name' => $name,
                'nis' => $nis,
                'username' => $nis,
                'email' => $nis !== '' ? "{$nis}@lab.net" : '',
                'errors' => $errors,
            ];
        }

        return $rows;
    }

    /**
     * Memvalidasi duplikasi di input dan database.
     */
    private function buildPreview(): array
    {
        $rows = $this->parseInput();

        if (empty($rows)) {
            return [];
        }

        // Deteksi NIS duplikat dalam data yang ditempel.
        $nisCounts = [];

        foreach ($rows as $row) {
            if (preg_match('/^\d{18}$/D', $row['nis'])) {
                $nisCounts[$row['nis']] = ($nisCounts[$row['nis']] ?? 0) + 1;
            }
        }

        // Ambil NIS yang formatnya valid.
        $validNis = collect($rows)->pluck('nis')->filter(fn($nis) => preg_match('/^\d{18}$/D', $nis))->unique()->values()->all();

        // Periksa kemungkinan bentrok dengan NIS, username, atau email.
        $existingUsers = collect();

        if (!empty($validNis)) {
            $emails = array_map(fn($nis) => "{$nis}@lab.net", $validNis);

            $existingUsers = User::query()
                ->whereIn('nis', $validNis)
                ->orWhereIn('username', $validNis)
                ->orWhereIn('email', $emails)
                ->get(['nis', 'username', 'email']);
        }

        $existingNis = $existingUsers->pluck('nis')->filter()->map(fn($value) => (string) $value)->all();

        $existingUsernames = $existingUsers->pluck('username')->filter()->map(fn($value) => (string) $value)->all();

        $existingEmails = $existingUsers->pluck('email')->filter()->map(fn($value) => (string) $value)->all();

        foreach ($rows as &$row) {
            $nis = $row['nis'];
            $email = $row['email'];

            if (($nisCounts[$nis] ?? 0) > 1) {
                $row['errors'][] = 'NIS duplikat dalam data yang ditempel.';
            }

            if (in_array($nis, $existingNis, true) || in_array($nis, $existingUsernames, true) || in_array($email, $existingEmails, true)) {
                $row['errors'][] = 'NIS, username, atau email sudah digunakan.';
            }

            $row['valid'] = empty($row['errors']);
        }

        unset($row);

        return $rows;
    }

    /**
     * Membuat preview sebelum penyimpanan.
     */
    public function generatePreview(): void
    {
        $this->previewRows = $this->buildPreview();
        $this->previewGenerated = true;

        $this->canSave = !empty($this->previewRows) && collect($this->previewRows)->every(fn($row) => $row['valid']);

        if (empty($this->previewRows)) {
            $this->dispatch('toast', variant: 'warning', title: 'Data kosong!', message: 'Silakan tempel data pengguna terlebih dahulu.');
        }
    }

    /**
     * Simpan seluruh akun setelah validasi ulang.
     */
    public function bulkCreate(): void
    {
        // Validasi ulang agar preview lama tidak bisa langsung dipercaya.
        $this->previewRows = $this->buildPreview();
        $this->previewGenerated = true;

        $this->canSave = !empty($this->previewRows) && collect($this->previewRows)->every(fn($row) => $row['valid']);

        if (!$this->canSave) {
            $this->dispatch('toast', variant: 'warning', title: 'Data belum valid!', message: 'Periksa kembali data pada bagian preview.');

            return;
        }

        $password = Hash::make('123456');

        try {
            $createdCount = DB::transaction(function () use ($password) {
                $count = 0;

                foreach ($this->previewRows as $row) {
                    User::create([
                        'name' => $row['name'],
                        'nis' => $row['nis'],
                        'username' => $row['username'],
                        'email' => $row['email'],
                        'password' => $password,
                        'role' => 'user',
                    ]);

                    $count++;
                }

                return $count;
            });
        } catch (\Illuminate\Database\QueryException $exception) {
            report($exception);

            $this->dispatch('toast', variant: 'danger', title: 'Gagal menyimpan!', message: 'Terjadi konflik data atau kesalahan database. Periksa kembali data pengguna.');

            return;
        }

        $this->reset(['rawData', 'previewRows', 'previewGenerated', 'canSave']);

        $this->dispatch('close-modal', name: 'bulkCreateUsersModal');

        $this->dispatch('users-updated');

        $this->dispatch('toast', variant: 'success', title: 'Berhasil!', message: "{$createdCount} akun pengguna berhasil dibuat.");
    }
};
?>

<div>
    <x-modal name="bulkCreateUsersModal" title="Bulk Create Users" size="4xl">
        <x-form livewire action="bulkCreate">
            <div class="space-y-4">

                <div>
                    <label class="block mb-2 text-sm font-medium text-heading">
                        Data pengguna
                    </label>

                    <textarea wire:model="rawData" rows="7" x-ref="autofocus"
                        placeholder="Tempel data dari Excel di sini...&#10;&#10;Adinda Rahma Hafizahputri    121235150056240004&#10;Ahmad Fatan Musthofa          121235150056240007"
                        class="block w-full p-3 text-sm text-body bg-neutral-primary-soft border border-default rounded-base focus:ring-brand focus:border-brand"></textarea>

                    <p class="mt-2 text-xs text-body">
                        Tempel dua kolom dari Excel: Nama dan NIS.
                        NIS harus terdiri dari 18 digit angka.
                    </p>
                </div>

                <div class="flex justify-end">
                    <x-button type="button" variant="secondary" label="Preview Data" wire:click="generatePreview">
                    </x-button>
                </div>

                @if ($previewGenerated)
                    <div class="border border-default rounded-base overflow-hidden">

                        <div class="flex items-center justify-between gap-3 p-3 bg-neutral-primary-soft">
                            <div>
                                <h3 class="font-semibold text-heading text-sm">
                                    Preview Data
                                </h3>

                                <p class="text-xs text-body mt-1">
                                    {{ count($previewRows) }} baris ditemukan.
                                </p>
                            </div>

                            @php
                                $validCount = collect($previewRows)->where('valid', true)->count();

                                $invalidCount = count($previewRows) - $validCount;
                            @endphp

                            <div class="flex gap-2 text-xs">
                                <span class="text-success-700 dark:text-success-400">
                                    {{ $validCount }} valid
                                </span>

                                <span class="text-danger-700 dark:text-danger-400">
                                    {{ $invalidCount }} error
                                </span>
                            </div>
                        </div>

                        <div class="overflow-x-auto max-h-80">
                            <table class="w-full text-sm text-left">
                                <thead class="text-xs text-body uppercase bg-neutral-secondary-soft sticky top-0">
                                    <tr>
                                        <th class="px-3 py-3">No.</th>
                                        <th class="px-3 py-3">Nama</th>
                                        <th class="px-3 py-3">NIS</th>
                                        <th class="px-3 py-3">Username</th>
                                        <th class="px-3 py-3">Email</th>
                                        <th class="px-3 py-3">Status</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @forelse ($previewRows as $index => $row)
                                        <tr wire:key="preview-user-{{ $index }}"
                                            class="border-t text-body border-default {{ $row['valid'] ? '' : 'bg-danger-50 dark:bg-danger-950/20' }}">
                                            <td class="px-3 py-3">
                                                {{ $index + 1 }}
                                            </td>

                                            <td class="px-3 py-3 whitespace-nowrap">
                                                {{ $row['name'] ?: '-' }}
                                            </td>

                                            <td class="px-3 py-3 font-mono whitespace-nowrap">
                                                {{ $row['nis'] ?: '-' }}
                                            </td>

                                            <td class="px-3 py-3 font-mono whitespace-nowrap">
                                                {{ $row['username'] ?: '-' }}
                                            </td>

                                            <td class="px-3 py-3 whitespace-nowrap">
                                                {{ $row['email'] ?: '-' }}
                                            </td>

                                            <td class="px-3 py-3">
                                                @if ($row['valid'])
                                                    <span class="text-success-700 dark:text-success-400 font-medium">
                                                        Valid
                                                    </span>
                                                @else
                                                    <span class="text-danger-700 dark:text-danger-400 font-medium">
                                                        Error
                                                    </span>

                                                    <ul
                                                        class="mt-1 text-xs text-danger-700 dark:text-danger-400 list-disc list-inside min-w-40">
                                                        @foreach ($row['errors'] as $error)
                                                            <li>{{ $error }}</li>
                                                        @endforeach
                                                    </ul>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-3 py-6 text-center text-body">
                                                Tidak ada data untuk ditampilkan.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="p-3 rounded-base bg-neutral-primary-soft border border-default text-sm">
                        <h4 class="font-medium text-heading mb-2">
                            Informasi akun yang akan dibuat
                        </h4>

                        <div class="grid grid-cols-2 gap-2 text-body">
                            <span>Username</span>
                            <span class="font-medium">Sama dengan NIS</span>

                            <span>Email</span>
                            <span class="font-medium">NIS@lab.net</span>

                            <span>Password awal</span>
                            <span class="font-medium">123456</span>

                            <span>Role</span>
                            <span class="font-medium">user</span>
                        </div>
                    </div>
                @endif

                <div class="flex justify-end gap-2 pt-2">
                    <x-button type="button" variant="secondary" label=""
                        @click="$dispatch('close-modal', { name: 'bulkCreateUsersModal' })">
                        Cancel
                    </x-button>

                    <x-button type="submit" variant="primary" :disabled="!$canSave" label="Save"
                        loading-label="Saving user..." target="bulkCreate">
                    </x-button>
                </div>

            </div>
        </x-form>
    </x-modal>
</div>
