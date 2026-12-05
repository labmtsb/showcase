<?php

use Livewire\Component;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;
use Livewire\Attributes\Locked;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use App\Services\ProjectStorageService;
use Illuminate\Validation\ValidationException;

new class extends Component {
    use WithFileUploads;

    #[Locked]
    public string $rootPath;

    #[Locked]
    public string $currentDirectory;

    #[Locked]
    public ?string $transferSourcePath = null;

    #[Locked]
    public ?string $transferSourceType = null;

    #[Locked]
    public ?string $transferOperation = null;

    #[Locked]
    public string $transferDestination = '';

    #[Locked]
    public array $transferSourcePaths = [];

    #[Locked]
    public ?string $renamePath = null;

    public string $renameName = '';

    public array $expanded = [];

    public array $uploads = [];

    public array $selectedItems = [];

    public array $uploadPaths = [];

    public string $newItemType = 'file';

    public string $newItemName = '';

    public function mount(string $path): void
    {
        $path = trim(str_replace('\\', '/', $path), '/');

        abort_if($path === '' || in_array('..', explode('/', $path), true), 400);

        $disk = Storage::disk('local');

        abort_unless($disk->directoryExists($path), 404);

        $this->rootPath = $path;

        $this->currentDirectory = $path;

        $this->rootPath = $path;

        $this->currentDirectory = $path;

        $this->transferDestination = $path;
    }

    public function toggleFolder(string $path): void
    {
        abort_unless($this->isInsideRoot($path), 403);

        $disk = Storage::disk('local');
        abort_unless($disk->directoryExists($path), 404);

        if (isset($this->expanded[$path])) {
            unset($this->expanded[$path]);

            // Jika folder yang ditutup adalah direktori aktif
            // atau merupakan induk dari direktori aktif,
            // kembalikan direktori aktif ke folder induknya.
            if ($this->currentDirectory === $path || str_starts_with($this->currentDirectory, $path . '/')) {
                $this->currentDirectory = dirname($path);
            }

            // Tutup juga seluruh subfolder di dalamnya.
            foreach (array_keys($this->expanded) as $expandedPath) {
                if (str_starts_with($expandedPath, $path . '/')) {
                    unset($this->expanded[$expandedPath]);
                }
            }
        } else {
            $this->expanded[$path] = true;

            // Jadikan folder yang dibuka sebagai direktori aktif.
            $this->currentDirectory = $path;
        }

        $this->selectedItems = [];
    }

    private function isInsideRoot(string $path): bool
    {
        $path = trim(str_replace('\\', '/', $path), '/');

        return $path === $this->rootPath || str_starts_with($path, $this->rootPath . '/');
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        $units = ['KB', 'MB', 'GB', 'TB'];

        $bytes /= 1024;

        foreach ($units as $unit) {
            if ($bytes < 1024 || $unit === 'TB') {
                return round($bytes, 2) . ' ' . $unit;
            }

            $bytes /= 1024;
        }

        return round($bytes, 2) . ' TB';
    }

    public function with(): array
    {
        return [
            'nodes' => $this->getCurrentDirectoryItems(),
            'breadcrumbs' => $this->getBreadcrumbs(),

            'transferBreadcrumbs' => $this->getTransferBreadcrumbs(),
            'transferDirectories' => $this->getTransferDirectories(),
        ];
    }

    public function navigateTo(string $path): void
    {
        $path = str_replace('\\', '/', $path);

        // Tolak path traversal.
        abort_if(in_array('..', explode('/', $path), true) || in_array('.', explode('/', $path), true), 403);

        $path = trim($path, '/');

        // Pastikan tujuan tidak keluar dari root project.
        abort_unless($this->isInsideRoot($path), 403);

        $disk = Storage::disk('local');

        abort_unless($disk->directoryExists($path), 404);

        $this->currentDirectory = $path;

        $this->currentDirectory = $path;

        $this->selectedItems = [];
    }

    public function goUp(): void
    {
        // Tidak boleh keluar dari root project.
        if ($this->currentDirectory === $this->rootPath) {
            return;
        }

        $parent = dirname($this->currentDirectory);

        // Pengaman tambahan.
        if (!$this->isInsideRoot($parent)) {
            $parent = $this->rootPath;
        }

        $this->currentDirectory = $parent;

        $this->currentDirectory = $parent;

        $this->selectedItems = [];
    }

    private function getCurrentDirectoryItems(): array
    {
        $disk = Storage::disk('local');

        $directories = $disk->directories($this->currentDirectory);
        $files = $disk->files($this->currentDirectory);

        usort($directories, fn($a, $b) => strcasecmp(basename($a), basename($b)));

        usort($files, fn($a, $b) => strcasecmp(basename($a), basename($b)));

        $nodes = [];

        foreach ($directories as $directory) {
            $nodes[] = [
                'name' => basename($directory),
                'path' => $directory,
                'type' => 'folder',
            ];
        }

        foreach ($files as $file) {
            $nodes[] = [
                'name' => basename($file),
                'path' => $file,
                'type' => 'file',
                'extension' => strtolower(pathinfo($file, PATHINFO_EXTENSION)),
                'size' => $this->formatBytes($disk->size($file)),
                'modified' => date('d M Y H:i', $disk->lastModified($file)),
            ];
        }

        return $nodes;
    }

    private function getBreadcrumbs(): array
    {
        $breadcrumbs = [
            [
                'name' => basename($this->rootPath),
                'path' => $this->rootPath,
            ],
        ];

        $relativePath = trim(substr($this->currentDirectory, strlen($this->rootPath)), '/');

        if ($relativePath === '') {
            return $breadcrumbs;
        }

        $currentPath = $this->rootPath;

        foreach (explode('/', $relativePath) as $segment) {
            $currentPath .= '/' . $segment;

            $breadcrumbs[] = [
                'name' => $segment,
                'path' => $currentPath,
            ];
        }

        return $breadcrumbs;
    }

    private function getTransferBreadcrumbs(): array
    {
        $breadcrumbs = [
            [
                'name' => basename($this->rootPath),
                'path' => $this->rootPath,
            ],
        ];

        $relativePath = trim(substr($this->transferDestination, strlen($this->rootPath)), '/');

        if ($relativePath === '') {
            return $breadcrumbs;
        }

        $currentPath = $this->rootPath;

        foreach (explode('/', $relativePath) as $segment) {
            $currentPath .= '/' . $segment;

            $breadcrumbs[] = [
                'name' => $segment,
                'path' => $currentPath,
            ];
        }

        return $breadcrumbs;
    }

    private function getTransferDirectories(): array
    {
        $disk = Storage::disk('local');

        $directories = $disk->directories($this->transferDestination);

        $items = [];

        foreach ($directories as $directory) {
            $items[] = [
                'name' => basename($directory),
                'path' => $directory,
            ];
        }

        usort($items, fn($a, $b) => strcasecmp($a['name'], $b['name']));

        return $items;
    }

    public function createItem(): void
    {
        $this->newItemName = trim($this->newItemName);

        // Validasi input
        try {
            $this->validate(
                [
                    'newItemType' => ['required', 'in:file,folder'],
                    'newItemName' => ['required', 'string', 'max:255', 'not_regex:/[\/\\\\]/', 'not_in:.,..', 'regex:/^[^<>:"|?*\x00-\x1F]+$/u'],
                ],
                [
                    'newItemType.in' => 'Invalid item type.',
                    'newItemName.required' => 'File or folder name must be filled in.',
                    'newItemName.max' => 'Name can be a maximum of 255 characters.',
                    'newItemName.not_regex' => 'The name can not contain slashes.',
                    'newItemName.not_in' => 'That name is not allowed.',
                    'newItemName.regex' => 'The name contains characters that are not allowed.',
                ],
            );
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?? 'The data you entered isn’t valid.';

            $this->dispatch('toast', variant: 'error', title: 'Validation Error!', message: $message);

            return;
        }

        // Validasi keamanan: direktori harus berada di dalam root project.
        abort_unless($this->isInsideRoot($this->currentDirectory), 403);

        $disk = Storage::disk('local');

        // Periksa keberadaan direktori tujuan.
        if (!$disk->directoryExists($this->currentDirectory)) {
            $this->dispatch('toast', variant: 'error', title: 'Directory Not Found!', message: 'Destination directory not found.');

            return;
        }

        $path = $this->currentDirectory . '/' . $this->newItemName;

        // Jangan menimpa file atau folder yang sudah ada.
        if ($disk->exists($path) || $disk->directoryExists($path)) {
            $this->dispatch('toast', variant: 'error', title: 'Already Exists!', message: 'A file or folder with that name already exists.');

            return;
        }

        // Buat file atau folder.
        try {
            if ($this->newItemType === 'folder') {
                $disk->makeDirectory($path);

                $message = 'Folder successfully created.';
            } else {
                $disk->put($path, '');

                $message = 'File successfully created.';
            }
        } catch (\Throwable $e) {
            report($e);

            $this->dispatch('toast', variant: 'error', title: 'Creation Failed!', message: 'There was an error creating the file or folder.');

            return;
        }

        // Reset form.
        $this->reset('newItemName');
        $this->newItemType = 'file';

        // Notifikasi sukses.
        $this->dispatch('toast', variant: 'success', title: 'Success!', message: $message);

        // Refresh daftar file dan folder.
        $this->dispatch('item-created');
    }

    public function uploadFiles(): void
    {
        abort_unless(auth()->check(), 401);

        $this->uploads = array_values($this->uploads);
        $this->uploadPaths = array_values($this->uploadPaths);

        if (empty($this->uploads)) {
            $this->dispatch('toast', variant: 'error', title: 'Upload Failed!', message: 'Select or drop at least one file.');

            return;
        }

        try {
            $this->validate([
                'uploads' => ['required', 'array', 'min:1'],
                'uploads.*' => ['required', 'file', 'max:20480'],
                'uploadPaths' => ['required', 'array', 'min:1'],
                'uploadPaths.*' => ['required', 'string', 'max:2048'],
            ]);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?? 'The uploaded files are not valid.';

            $this->dispatch('toast', variant: 'error', title: 'Upload Failed!', message: $message);

            return;
        }

        if (count($this->uploads) !== count($this->uploadPaths)) {
            $this->dispatch('toast', variant: 'error', title: 'Upload Failed!', message: 'The uploaded file information is incomplete.');

            return;
        }

        /*
         * Pastikan direktori tujuan berada di dalam root project.
         */
        abort_unless($this->isInsideRoot($this->currentDirectory), 403);

        $disk = Storage::disk('local');

        if (!$disk->directoryExists($this->currentDirectory)) {
            $this->dispatch('toast', variant: 'error', title: 'Directory Not Found!', message: 'The upload destination directory was not found.');

            return;
        }

        /*
         * PERIKSA STORAGE LIMIT
         *
         * Hitung total ukuran seluruh file yang akan di-upload.
         */
        $additionalBytes = collect($this->uploads)->sum(fn($file) => (int) $file->getSize());

        try {
            app(ProjectStorageService::class)->reserve(auth()->user(), (int) $additionalBytes);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?? 'Your storage limit has been reached.';

            $this->dispatch('toast', variant: 'error', title: 'Storage Limit Exceeded!', message: $message);

            return;
        }

        $uploadedCount = 0;
        $uploadedBytes = 0;

        $storageService = app(ProjectStorageService::class);

        try {
            foreach ($this->uploads as $index => $file) {
                // Ambil relative path dari browser.
                $relativePath = $this->uploadPaths[$index];

                // Validasi dan sanitasi setiap bagian path.
                $segments = $this->normalizeUploadPath($relativePath);

                // Ambil nama file dan direktori relatif.
                $filename = array_pop($segments);

                $relativeDirectory = implode('/', $segments);

                // Tentukan direktori tujuan.
                $targetDirectory = $this->currentDirectory;

                if ($relativeDirectory !== '') {
                    $targetDirectory .= '/' . $relativeDirectory;
                }

                // Pastikan direktori berada dalam root project.
                abort_unless($this->isInsideRoot($targetDirectory), 403);

                // Buat direktori jika belum tersedia.
                if (!$disk->directoryExists($targetDirectory)) {
                    $disk->makeDirectory($targetDirectory);
                }

                // Hindari menimpa file yang sudah ada.
                $safeName = $filename;

                $extension = pathinfo($safeName, PATHINFO_EXTENSION);

                $name = pathinfo($safeName, PATHINFO_FILENAME);

                $counter = 1;

                while ($disk->exists($targetDirectory . '/' . $safeName) || $disk->directoryExists($targetDirectory . '/' . $safeName)) {
                    $safeName = $name . '-' . $counter++;

                    if ($extension !== '') {
                        $safeName .= '.' . $extension;
                    }
                }

                // Simpan file.
                $storedPath = $file->storeAs($targetDirectory, $safeName, 'local');

                if ($storedPath === false) {
                    throw new \RuntimeException('Failed to store file: ' . $safeName);
                }

                // Catat jumlah file dan ukuran file yang berhasil disimpan.
                $uploadedCount++;
                $uploadedBytes += (int) $file->getSize();
            }
        } catch (\Throwable $e) {
            report($e);

            /*
             * Kembalikan reservasi untuk file yang gagal di-upload.
             *
             * Total reservasi - total file yang berhasil disimpan.
             */
            $failedBytes = max(0, $additionalBytes - $uploadedBytes);

            if ($failedBytes > 0) {
                $storageService->release(auth()->user(), $failedBytes);
            }

            // Refresh penggunaan storage.
            $this->dispatch('project-storage-updated');

            $this->dispatch('toast', variant: 'error', title: 'Upload Failed!', message: $uploadedCount > 0 ? "Some files were uploaded successfully ({$uploadedCount}), but the remaining files could not be uploaded." : 'An error occurred while uploading files.');

            return;
        }

        /*
         * Bersihkan state upload.
         */
        $this->reset(['uploads', 'uploadPaths']);

        /*
         * Tampilkan notifikasi berhasil.
         */
        $this->dispatch('toast', variant: 'success', title: 'Success!', message: "{$uploadedCount} file(s) successfully uploaded.");

        /*
         * Refresh tampilan File Manager dan Storage Usage.
         */
        $this->dispatch('upload-completed');

        $this->dispatch('project-storage-updated');
    }

    private function normalizeUploadPath(string $path): array
    {
        if ($path === '' || str_contains($path, '\\') || str_contains($path, "\0") || str_starts_with($path, '/') || preg_match('/^[A-Za-z]:/', $path)) {
            throw new \RuntimeException('Invalid upload path.');
        }

        $segments = explode('/', $path);

        $safeSegments = [];

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new \RuntimeException('Invalid directory structure.');
            }

            $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $segment);

            $safeName = trim($safeName ?? '', ' .');

            if ($safeName === '') {
                $safeName = Str::uuid()->toString();
            }

            $safeSegments[] = $safeName;
        }

        return $safeSegments;
    }

    public function startTransfer(string $path, string $operation): void
    {
        // Validasi jenis operasi.
        if (!in_array($operation, ['copy', 'move'], true)) {
            $this->dispatch('toast', variant: 'error', title: 'Invalid Operation!', message: 'The type of operation requested is not valid.');

            return;
        }

        // Normalisasi path.
        $path = str_replace('\\', '/', $path);

        // Validasi path traversal.
        abort_if(in_array('..', explode('/', $path), true) || in_array('.', explode('/', $path), true), 403);

        $path = trim($path, '/');

        // Validasi keamanan root project.
        abort_unless($this->isInsideRoot($path), 403);

        // Root project tidak boleh dipindahkan atau disalin.
        abort_if($path === $this->rootPath, 403);

        $disk = Storage::disk('local');

        // Periksa apakah sumber merupakan file atau folder.
        $isDirectory = $disk->directoryExists($path);
        $isFile = $disk->exists($path) && !$isDirectory;

        if (!$isDirectory && !$isFile) {
            $this->dispatch('toast', variant: 'error', title: 'Source Not Found!', message: "The file or folder you want to process can't be found.");

            return;
        }

        // Pastikan direktori tujuan masih berada di dalam root project.
        abort_unless($this->isInsideRoot($this->currentDirectory), 403);

        // Pastikan direktori tujuan masih tersedia.
        if (!$disk->directoryExists($this->currentDirectory)) {
            $this->dispatch('toast', variant: 'error', title: 'Destination Not Found!', message: 'Destination directory not found.');

            return;
        }

        // Simpan informasi sumber transfer.
        $this->transferSourcePath = $path;

        $this->transferSourceType = $isDirectory ? 'folder' : 'file';

        $this->transferOperation = $operation;

        // Atur direktori tujuan awal.
        $this->transferDestination = $this->currentDirectory;

        // Reset validasi sebelumnya.
        $this->resetValidation();

        // Buka modal transfer.
        $this->dispatch('open-transfer-modal');
    }

    public function navigateTransferTo(string $path): void
    {
        // Normalisasi path.
        $path = str_replace('\\', '/', $path);

        // Validasi path traversal.
        abort_if(in_array('..', explode('/', $path), true) || in_array('.', explode('/', $path), true), 403);

        $path = trim($path, '/');

        // Pastikan direktori berada di dalam root project.
        abort_unless($this->isInsideRoot($path), 403);

        $disk = Storage::disk('local');

        // Pastikan direktori tujuan tersedia.
        if (!$disk->directoryExists($path)) {
            $this->dispatch('toast', variant: 'error', title: 'Directory Not Found!', message: 'The target directory was not found or is no longer available.');

            return;
        }

        // Perbarui direktori tujuan transfer.
        $this->transferDestination = $path;
    }

    public function transferGoUp(): void
    {
        if ($this->transferDestination === $this->rootPath) {
            return;
        }

        $parent = dirname($this->transferDestination);

        if (!$this->isInsideRoot($parent)) {
            $parent = $this->rootPath;
        }

        $this->transferDestination = $parent;
    }

    public function confirmTransfer(): void
    {
        if ($this->transferSourceType === 'bulk') {
            $this->confirmBulkTransfer();

            return;
        }

        // Validasi jenis operasi.
        abort_unless(in_array($this->transferOperation, ['copy', 'move'], true), 400);

        // Validasi jenis sumber.
        abort_unless(in_array($this->transferSourceType, ['file', 'folder'], true), 400);

        $source = $this->transferSourcePath;
        $destination = $this->transferDestination;

        // Pastikan sumber tersedia.
        abort_if(!$source, 403);

        // Normalisasi path.
        $source = str_replace('\\', '/', $source);
        $destination = str_replace('\\', '/', $destination);

        // Validasi path traversal.
        abort_if(in_array('..', explode('/', $source), true) || in_array('.', explode('/', $source), true) || in_array('..', explode('/', $destination), true) || in_array('.', explode('/', $destination), true), 403);

        $source = trim($source, '/');
        $destination = trim($destination, '/');

        // Validasi keamanan root project.
        abort_unless($this->isInsideRoot($source), 403);
        abort_if($source === $this->rootPath, 403);

        abort_unless($this->isInsideRoot($destination), 403);

        $disk = Storage::disk('local');

        $storageService = app(ProjectStorageService::class);
        $user = auth()->user();

        // Pastikan direktori tujuan masih tersedia.
        if (!$disk->directoryExists($destination)) {
            $this->dispatch('toast', variant: 'error', title: 'Destination Not Found!', message: 'The target directory was not found or is no longer available.');

            return;
        }

        // Pastikan sumber masih tersedia dan tipenya belum berubah.
        if ($this->transferSourceType === 'folder') {
            if (!$disk->directoryExists($source)) {
                $this->dispatch('toast', variant: 'error', title: 'Source Not Found!', message: "The source folder can't be found or is no longer available.");

                return;
            }
        } else {
            if (!$disk->exists($source) || $disk->directoryExists($source)) {
                $this->dispatch('toast', variant: 'error', title: 'Source Not Found!', message: "The source file can't be found or is no longer available.");

                return;
            }
        }

        // Folder tidak boleh ditransfer ke dirinya sendiri
        // maupun ke salah satu subfolder di dalamnya.
        if ($this->transferSourceType === 'folder') {
            if ($destination === $source || str_starts_with($destination, $source . '/')) {
                $this->dispatch('toast', variant: 'error', title: 'Invalid Destination!', message: "The folder can't be copied or moved into itself.");

                return;
            }
        }

        $filename = basename($source);
        $target = $destination . '/' . $filename;

        // Jangan menimpa item yang sudah ada.
        if ($disk->exists($target) || $disk->directoryExists($target)) {
            $this->dispatch('toast', variant: 'error', title: 'Item Already Exists!', message: 'An item with the same name already exists in the destination folder.');

            return;
        }

        $operation = $this->transferOperation;

        /*
         * HITUNG UKURAN STORAGE
         *
         * Hanya diperlukan untuk operasi copy.
         * Move tidak mengubah penggunaan storage.
         */
        $additionalBytes = 0;

        if ($operation === 'copy') {
            if ($this->transferSourceType === 'file') {
                $additionalBytes = (int) $disk->size($source);
            } else {
                $files = $disk->allFiles($source);

                $additionalBytes = (int) collect($files)->sum(fn($file) => (int) $disk->size($file));
            }

            /*
             * RESERVASI STORAGE
             *
             * Reservasi dilakukan sebelum proses copy.
             */
            try {
                $storageService->reserve($user, $additionalBytes);
            } catch (ValidationException $e) {
                $message = collect($e->errors())->flatten()->first() ?? 'Your storage limit has been reached.';

                $this->dispatch('toast', variant: 'error', title: 'Storage Limit Exceeded!', message: $message);

                return;
            }
        }

        try {
            if ($this->transferSourceType === 'file') {
                // Copy atau Move file.
                $success = $operation === 'copy' ? $disk->copy($source, $target) : $disk->move($source, $target);

                if (!$success) {
                    throw new \RuntimeException('Failed to process file.');
                }
            } else {
                // Transfer folder.
                if ($operation === 'copy') {
                    // Copy folder beserta seluruh isi dan subfolder.
                    $success = File::copyDirectory($disk->path($source), $disk->path($target));
                } else {
                    // Move folder secara langsung menggunakan rename.
                    $success = rename($disk->path($source), $disk->path($target));
                }

                if (!$success) {
                    throw new \RuntimeException($operation === 'copy' ? 'Failed to copy folder.' : 'Failed to move folder.');
                }
            }
        } catch (\Throwable $e) {
            report($e);

            /*
             * KOMPENSASI RESERVASI
             *
             * Jika copy gagal, bersihkan kemungkinan target
             * yang sudah terbuat sebagian.
             */
            if ($operation === 'copy' && $additionalBytes > 0) {
                $cleanupSucceeded = true;

                try {
                    if ($disk->directoryExists($target)) {
                        $cleanupSucceeded = $disk->deleteDirectory($target);
                    } elseif ($disk->exists($target)) {
                        $cleanupSucceeded = $disk->delete($target);
                    }
                } catch (\Throwable $cleanupException) {
                    report($cleanupException);

                    $cleanupSucceeded = false;
                }

                /*
                 * Kembalikan reservasi hanya jika target
                 * berhasil dibersihkan.
                 *
                 * Jika cleanup gagal, reservasi dipertahankan
                 * agar counter tidak lebih kecil dari penggunaan
                 * storage yang mungkin masih tersisa.
                 */
                if ($cleanupSucceeded) {
                    $storageService->release($user, $additionalBytes);
                }
            }

            $this->dispatch('toast', variant: 'error', title: 'Transfer Failed!', message: 'An error occurred while ' . ($operation === 'copy' ? 'copying' : 'moving') . ' the file or folder. Please try again.');

            $this->dispatch('project-storage-updated');

            return;
        }

        // Notifikasi keberhasilan.
        $message = $operation === 'copy' ? 'Item successfully copied.' : 'Item has been moved.';

        $this->dispatch('toast', variant: 'success', title: 'Success!', message: $message);

        // Reset state transfer.
        $this->resetTransfer();

        // Refresh daftar file dan folder.
        $this->dispatch('transfer-completed');

        $this->dispatch('project-storage-updated');
    }

    private function resetTransfer(): void
    {
        $this->transferSourcePath = null;
        $this->transferSourcePaths = [];
        $this->transferSourceType = null;
        $this->transferOperation = null;
        $this->transferDestination = $this->currentDirectory;

        $this->resetValidation();
    }

    public function startRename(string $path): void
    {
        // Normalisasi path.
        $path = str_replace('\\', '/', $path);

        // Validasi path traversal.
        abort_if(in_array('..', explode('/', $path), true) || in_array('.', explode('/', $path), true), 403);

        $path = trim($path, '/');

        // Validasi keamanan root project.
        abort_unless($this->isInsideRoot($path), 403);

        // Root project tidak boleh diubah namanya.
        abort_if($path === $this->rootPath, 403);

        $disk = Storage::disk('local');

        // Periksa apakah sumber merupakan file atau folder.
        $isDirectory = $disk->directoryExists($path);
        $isFile = $disk->exists($path) && !$isDirectory;

        if (!$isDirectory && !$isFile) {
            $this->dispatch('toast', variant: 'error', title: 'Item Not Found!', message: "The file or folder you want to rename can't be found.");

            return;
        }

        // Simpan path dan nama awal.
        $this->renamePath = $path;
        $this->renameName = basename($path);

        // Reset validasi sebelumnya.
        $this->resetValidation();

        // Buka modal rename.
        $this->dispatch('open-rename-modal');
    }

    public function renameItem(): void
    {
        $this->renameName = trim($this->renameName);

        $this->validate(
            [
                'renameName' => ['required', 'string', 'max:255', 'not_regex:/[\/\\\\]/', 'not_in:.,..', 'regex:/^[^<>:"|?*\x00-\x1F]+$/u'],
            ],
            [
                'renameName.required' => 'You have to fill in a new name.',
                'renameName.max' => 'Name can be a maximum of 255 characters.',
                'renameName.not_regex' => "The name can't contain slashes.",
                'renameName.not_in' => 'That name is not allowed.',
                'renameName.regex' => 'The name contains characters that are not allowed.',
            ],
        );

        $source = $this->renamePath;

        abort_unless($source, 403);

        $source = str_replace('\\', '/', $source);

        abort_if(in_array('..', explode('/', $source), true) || in_array('.', explode('/', $source), true), 403);

        $source = trim($source, '/');

        abort_unless($this->isInsideRoot($source), 403);
        abort_if($source === $this->rootPath, 403);

        $disk = Storage::disk('local');

        $isDirectory = $disk->directoryExists($source);
        $isFile = $disk->exists($source) && !$isDirectory;

        abort_unless($isDirectory || $isFile, 404);

        $oldName = basename($source);
        $newName = $this->renameName;

        // Tidak perlu melakukan rename jika nama sama.
        if ($oldName === $newName) {
            $this->resetRename();
            $this->dispatch('rename-completed');

            return;
        }

        $parent = dirname($source);
        $target = $parent . '/' . $newName;

        // Jangan menimpa item yang sudah ada.
        if ($disk->exists($target)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'renameName' => 'Nama tersebut sudah digunakan.',
            ]);
        }

        // Rename file atau folder.
        $success = $disk->move($source, $target);

        abort_unless($success, 500, 'Gagal mengubah nama item.');

        // Perbarui direktori aktif jika berada di dalam folder yang diubah nama.
        if ($this->currentDirectory === $source || str_starts_with($this->currentDirectory, $source . '/')) {
            $this->currentDirectory = $target . substr($this->currentDirectory, strlen($source));
        }

        // Perbarui tujuan transfer jika berada di dalam folder yang diubah nama.
        if ($this->transferDestination === $source || str_starts_with($this->transferDestination, $source . '/')) {
            $this->transferDestination = $target . substr($this->transferDestination, strlen($source));
        }

        $this->dispatch('toast', variant: 'success', title: 'Success', message: 'Name has been updated.');

        $this->resetRename();

        $this->dispatch('rename-completed');
    }

    private function resetRename(): void
    {
        $this->renamePath = null;
        $this->renameName = '';

        $this->resetValidation();
    }

    public function deleteItem(string $path, string $type): void
    {
        abort_unless($this->isInsideRoot($path), 403);

        // Tidak boleh menghapus direktori utama project.
        abort_if($path === $this->rootPath, 403);

        $disk = Storage::disk('local');

        $storageService = app(ProjectStorageService::class);

        $user = auth()->user();

        if ($type === 'folder') {
            abort_unless($disk->directoryExists($path), 404);

            /*
             * HITUNG PENGGUNAAN STORAGE
             *
             * Ambil seluruh file dalam folder secara rekursif,
             * kemudian jumlahkan ukuran masing-masing file.
             */
            $files = $disk->allFiles($path);

            $deletedBytes = collect($files)->sum(fn($file) => (int) $disk->size($file));

            /*
             * HAPUS FOLDER
             *
             * Counter hanya dikurangi jika penghapusan berhasil.
             */
            $deleted = $disk->deleteDirectory($path);

            if (!$deleted) {
                $this->dispatch('toast', variant: 'error', title: 'Delete Failed!', message: 'An error occurred while deleting the folder.');

                return;
            }

            /*
             * KEMBALIKAN STORAGE
             *
             * Kurangi penggunaan storage berdasarkan
             * total ukuran seluruh file yang dihapus.
             */
            if ($deletedBytes > 0) {
                $storageService->release($user, (int) $deletedBytes);
            }

            // Bersihkan state folder yang sudah dihapus.
            foreach (array_keys($this->expanded) as $expandedPath) {
                if ($expandedPath === $path || str_starts_with($expandedPath, $path . '/')) {
                    unset($this->expanded[$expandedPath]);
                }
            }

            $this->dispatch('toast', variant: 'success', title: 'Success!', message: 'Folder successfully deleted.');

            $this->dispatch('project-storage-updated');

            return;
        }

        if ($type === 'file') {
            abort_unless($disk->exists($path) && !$disk->directoryExists($path), 404);

            /*
             * HITUNG UKURAN FILE
             */
            $deletedBytes = (int) $disk->size($path);

            /*
             * HAPUS FILE
             */
            $deleted = $disk->delete($path);

            if (!$deleted) {
                $this->dispatch('toast', variant: 'error', title: 'Delete Failed!', message: 'An error occurred while deleting the file.');

                return;
            }

            /*
             * KEMBALIKAN STORAGE
             */
            if ($deletedBytes > 0) {
                $storageService->release($user, $deletedBytes);
            }

            $this->dispatch('toast', variant: 'success', title: 'Success!', message: 'File successfully deleted.');

            $this->dispatch('project-storage-updated');

            return;
        }

        abort(400);
    }

    public function extractArchive(string $path): void
    {
        // =========================================
        // TAHAP 1: VALIDASI PATH ARSIP
        // =========================================

        $path = str_replace('\\', '/', $path);

        // Tolak path traversal.
        abort_if(in_array('..', explode('/', $path), true) || in_array('.', explode('/', $path), true), 403);

        $path = trim($path, '/');

        // Pastikan arsip berada di dalam root project.
        abort_unless($this->isInsideRoot($path), 403);

        // Root project tidak boleh diproses sebagai arsip.
        abort_if($path === $this->rootPath, 403);

        // Validasi direktori aktif.
        abort_unless($this->isInsideRoot($this->currentDirectory), 403);

        $disk = Storage::disk('local');

        // Pastikan file arsip tersedia.
        if (!$disk->exists($path) || $disk->directoryExists($path)) {
            $this->dispatch('toast', variant: 'error', title: 'Archive Not Found!', message: "The archive file can't be found or is no longer available.");

            return;
        }

        // Hanya mendukung format ZIP.
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'zip') {
            $this->dispatch('toast', variant: 'error', title: 'Unsupported Format!', message: 'Archive format not supported. Use a ZIP file.');

            return;
        }

        // Pastikan ekstensi PHP ZIP tersedia.
        if (!class_exists(\ZipArchive::class)) {
            $this->dispatch('toast', variant: 'error', title: 'ZIP Extension Unavailable!', message: "The ZIP extraction feature isn't available on the server yet.");

            return;
        }

        // Pastikan direktori tujuan tersedia.
        if (!$disk->directoryExists($this->currentDirectory)) {
            $this->dispatch('toast', variant: 'error', title: 'Destination Not Found!', message: 'The extraction destination directory was not found.');

            return;
        }

        // =========================================
        // TAHAP 2: BUKA ARSIP ZIP
        // =========================================

        $archivePath = $disk->path($path);

        $zip = new \ZipArchive();

        $opened = $zip->open($archivePath);

        if ($opened !== true) {
            $this->dispatch('toast', variant: 'error', title: 'Invalid Archive!', message: "The ZIP file is invalid or can't be opened.");

            return;
        }

        // Direktori tujuan adalah direktori yang sedang aktif.
        $targetDirectory = $this->currentDirectory;

        // =========================================
        // TAHAP 3: BATAS KEAMANAN EKSTRAKSI
        // =========================================

        $maxEntries = 1000;
        $maxUncompressedSize = 100 * 1024 * 1024; // 100 MB

        $entries = [];
        $totalSize = 0;

        // Catatan item yang dibuat untuk kebutuhan rollback.
        $createdFiles = [];
        $createdDirectories = [];

        // Storage service.
        $storageService = app(ProjectStorageService::class);
        $user = auth()->user();

        // Status reservasi storage.
        $storageReserved = false;

        try {
            // =========================================
            // TAHAP 4: VALIDASI JUMLAH FILE
            // =========================================

            if ($zip->numFiles > $maxEntries) {
                throw new \RuntimeException('Arsip mengandung terlalu banyak file.');
            }

            // =========================================
            // TAHAP 5: VALIDASI ISI ARSIP
            // =========================================

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);

                if ($stat === false) {
                    throw new \RuntimeException('Informasi file di dalam arsip tidak dapat dibaca.');
                }

                $entryName = $stat['name'];

                // Tolak nama file yang tidak aman.
                if ($entryName === '' || str_contains($entryName, '\\') || str_contains($entryName, "\0") || str_starts_with($entryName, '/') || preg_match('/^[A-Za-z]:/', $entryName)) {
                    throw new \RuntimeException('Arsip mengandung nama file yang tidak aman.');
                }

                $isDirectory = str_ends_with($entryName, '/');

                $relativePath = $isDirectory ? rtrim($entryName, '/') : $entryName;

                $segments = explode('/', $relativePath);

                // Tolak struktur direktori yang tidak aman.
                foreach ($segments as $segment) {
                    if ($segment === '' || $segment === '.' || $segment === '..') {
                        throw new \RuntimeException('Arsip mengandung struktur direktori yang tidak aman.');
                    }
                }

                // =========================================
                // TOLAK SYMBOLIC LINK
                // =========================================

                $opsys = 0;
                $attributes = 0;

                if ($zip->getExternalAttributesIndex($i, $opsys, $attributes)) {
                    if ($opsys === \ZipArchive::OPSYS_UNIX) {
                        $fileType = ($attributes >> 16) & 0170000;

                        if ($fileType === 0120000) {
                            throw new \RuntimeException('Arsip mengandung symbolic link yang tidak diizinkan.');
                        }
                    }
                }

                // =========================================
                // VALIDASI UKURAN FILE
                // =========================================

                $size = (int) ($stat['size'] ?? 0);

                if ($size < 0) {
                    throw new \RuntimeException('Ukuran file di dalam arsip tidak valid.');
                }

                $totalSize += $size;

                if ($totalSize > $maxUncompressedSize) {
                    throw new \RuntimeException('Total ukuran ekstraksi melebihi batas 100 MB.');
                }

                $entries[] = [
                    'name' => $entryName,
                    'path' => $relativePath,
                    'directory' => $isDirectory,
                ];
            }

            // =========================================
            // TAHAP 6: VALIDASI NAMA DUPLIKAT
            // =========================================

            $entryNames = [];
            $entryTypes = [];

            foreach ($entries as $entry) {
                $key = strtolower($entry['path']);

                if (isset($entryNames[$key])) {
                    throw new \RuntimeException('Arsip mengandung nama file atau folder duplikat.');
                }

                $entryNames[$key] = true;

                $entryTypes[$entry['path']] = $entry['directory'] ? 'directory' : 'file';
            }

            // =========================================
            // TAHAP 7: VALIDASI KONFLIK DENGAN FILE EXISTING
            // =========================================

            foreach ($entries as $entry) {
                $destination = $targetDirectory . '/' . $entry['path'];

                if ($entry['directory']) {
                    // Folder boleh menggunakan folder yang sudah tersedia.
                    // Namun, tidak boleh bertabrakan dengan file.
                    if ($disk->exists($destination) && !$disk->directoryExists($destination)) {
                        throw new \RuntimeException('Nama folder bertabrakan dengan file yang sudah tersedia: ' . $entry['path']);
                    }
                } else {
                    // File tidak boleh menimpa file atau folder yang sudah ada.
                    if ($disk->exists($destination) || $disk->directoryExists($destination)) {
                        throw new \RuntimeException('File atau folder dengan nama yang sama sudah tersedia: ' . $entry['path']);
                    }
                }

                // =========================================
                // VALIDASI DIREKTORI INDUK
                // =========================================

                $segments = explode('/', $entry['path']);

                $parentPath = '';

                foreach (array_slice($segments, 0, -1) as $segment) {
                    $parentPath = $parentPath === '' ? $segment : $parentPath . '/' . $segment;

                    // File tidak boleh menjadi direktori induk.
                    if (($entryTypes[$parentPath] ?? null) === 'file') {
                        throw new \RuntimeException('Struktur arsip tidak valid: file digunakan sebagai direktori induk.');
                    }

                    $parentDestination = $targetDirectory . '/' . $parentPath;

                    // Direktori induk tidak boleh bertabrakan dengan file.
                    if ($disk->exists($parentDestination) && !$disk->directoryExists($parentDestination)) {
                        throw new \RuntimeException('Direktori induk bertabrakan dengan file yang sudah tersedia.');
                    }
                }
            }

            // =========================================
            // TAHAP 7.1: RESERVASI STORAGE
            // =========================================

            try {
                $storageService->reserve($user, (int) $totalSize);

                $storageReserved = true;
            } catch (ValidationException $e) {
                // Tutup arsip karena proses ekstraksi tidak dilanjutkan.
                $zip->close();

                $message = collect($e->errors())->flatten()->first() ?? 'Your storage limit has been reached.';

                $this->dispatch('toast', variant: 'error', title: 'Storage Limit Exceeded!', message: $message);

                return;
            }

            // =========================================
            // TAHAP 8: FUNGSI MEMBUAT DIREKTORI
            // =========================================

            $ensureDirectory = function (string $relativePath) use ($disk, $targetDirectory, &$createdDirectories): void {
                $currentPath = $targetDirectory;

                $segments = explode('/', $relativePath);

                foreach ($segments as $segment) {
                    $currentPath .= '/' . $segment;

                    if ($disk->directoryExists($currentPath)) {
                        continue;
                    }

                    // Pastikan tidak ada file dengan nama yang sama.
                    if ($disk->exists($currentPath)) {
                        throw new \RuntimeException('Direktori bertabrakan dengan file yang sudah tersedia.');
                    }

                    if (!$disk->makeDirectory($currentPath)) {
                        throw new \RuntimeException('Gagal membuat direktori hasil ekstraksi.');
                    }

                    // Catat direktori yang dibuat.
                    $createdDirectories[] = $currentPath;
                }
            };

            // =========================================
            // TAHAP 9: PROSES EKSTRAKSI
            // =========================================

            foreach ($entries as $entry) {
                $destination = $targetDirectory . '/' . $entry['path'];

                // =========================================
                // EKSTRAK DIREKTORI
                // =========================================

                if ($entry['directory']) {
                    $ensureDirectory($entry['path']);

                    continue;
                }

                // =========================================
                // PASTIKAN DIREKTORI INDUK TERSEDIA
                // =========================================

                $parentPath = dirname($entry['path']);

                if ($parentPath !== '.') {
                    $ensureDirectory($parentPath);
                }

                // Pemeriksaan ulang sebelum menulis file.
                // Mencegah file lama tertimpa jika terjadi perubahan
                // setelah tahap validasi.
                if ($disk->exists($destination) || $disk->directoryExists($destination)) {
                    throw new \RuntimeException('File atau folder dengan nama yang sama sudah tersedia: ' . $entry['path']);
                }

                // =========================================
                // BACA FILE DARI ARSIP
                // =========================================

                $stream = $zip->getStream($entry['name']);

                if ($stream === false) {
                    throw new \RuntimeException('Gagal membaca file di dalam arsip.');
                }

                // Catat sebelum menulis agar file parsial juga
                // dapat dihapus ketika proses ekstraksi gagal.
                $createdFiles[] = $destination;

                try {
                    $success = $disk->writeStream($destination, $stream);
                } finally {
                    fclose($stream);
                }

                if (!$success) {
                    throw new \RuntimeException('Gagal menyimpan file hasil ekstraksi.');
                }
            }

            // =========================================
            // TAHAP 10: TUTUP ARSIP
            // =========================================

            if (!$zip->close()) {
                throw new \RuntimeException('Gagal menyelesaikan proses pembacaan arsip ZIP.');
            }
        } catch (\Throwable $exception) {
            // =========================================
            // TAHAP 11: ROLLBACK
            // =========================================

            // Tutup arsip jika masih terbuka.
            $zip->close();

            /*
             * HAPUS FILE HASIL EKSTRAKSI
             *
             * Termasuk file yang mungkin hanya tertulis sebagian.
             */
            if (!empty($createdFiles)) {
                try {
                    $disk->delete($createdFiles);
                } catch (\Throwable $deleteException) {
                    report($deleteException);
                }
            }

            /*
             * HITUNG FILE YANG MASIH TERTINGGAL
             *
             * Jika ada file yang gagal dihapus, kapasitasnya
             * harus tetap tercatat dalam counter MySQL.
             */
            $retainedBytes = 0;

            foreach ($createdFiles as $createdFile) {
                try {
                    if ($disk->exists($createdFile) && !$disk->directoryExists($createdFile)) {
                        $retainedBytes += (int) $disk->size($createdFile);
                    }
                } catch (\Throwable $sizeException) {
                    report($sizeException);

                    /*
                     * Jika ukuran file tidak dapat diketahui,
                     * jangan mengembalikan seluruh reservasi.
                     *
                     * Pertahankan seluruh reservasi sebagai
                     * langkah konservatif.
                     */
                    $retainedBytes = (int) $totalSize;

                    break;
                }
            }

            /*
             * HAPUS DIREKTORI YANG DIBUAT
             *
             * Urutkan dari direktori terdalam.
             */
            foreach (array_reverse(array_unique($createdDirectories)) as $directory) {
                try {
                    if ($disk->directoryExists($directory)) {
                        if (!$disk->deleteDirectory($directory)) {
                            report(new \RuntimeException('Gagal melakukan rollback direktori: ' . $directory));
                        }
                    }
                } catch (\Throwable $directoryException) {
                    report($directoryException);
                }
            }

            /*
             * KEMBALIKAN RESERVASI STORAGE
             *
             * Reservasi dikurangi sebesar kapasitas yang
             * tidak lagi digunakan.
             */
            if ($storageReserved) {
                $releaseBytes = max(0, (int) $totalSize - $retainedBytes);

                if ($releaseBytes > 0) {
                    try {
                        $storageService->release($user, $releaseBytes);
                    } catch (\Throwable $releaseException) {
                        report($releaseException);
                    }
                }
            }

            // Catat detail kesalahan.
            report($exception);

            // Notifikasi kepada pengguna.
            $this->dispatch('toast', variant: 'error', title: 'Extraction Failed!', message: 'The archive failed to extract. Make sure the ZIP file is valid, does not contain conflicting names, and is not corrupted.');

            // Refresh penggunaan storage.
            $this->dispatch('project-storage-updated');

            return;
        }

        // =========================================
        // TAHAP 12: BERHASIL
        // =========================================

        $this->dispatch('toast', variant: 'success', title: 'Success!', message: 'The archive was successfully extracted to the current directory.');

        // Beritahu frontend bahwa ekstraksi selesai.
        $this->dispatch('archive-extracted');

        $this->dispatch('project-storage-updated');
    }

    public function clearArchiveError(): void
    {
        $this->resetValidation('archive');
    }

    public function openFileEditor(string $path): void
    {
        // Normalisasi path
        $path = str_replace('\\', '/', $path);

        // Validasi path traversal
        abort_if(in_array('..', explode('/', $path), true) || in_array('.', explode('/', $path), true), 403);

        $path = trim($path, '/');

        // Pastikan file berada di dalam direktori project
        abort_unless($this->isInsideRoot($path), 403);

        // Jangan izinkan root project dibuka sebagai file
        abort_if($path === $this->rootPath, 403);

        $disk = Storage::disk('local');

        // Periksa keberadaan file
        if (!$disk->exists($path) || $disk->directoryExists($path)) {
            $this->dispatch('toast', variant: 'error', title: 'File Not Found!', message: "The file you want to open can't be found.");

            return;
        }

        // Daftar ekstensi yang didukung text editor
        $editableExtensions = ['html', 'htm', 'css', 'scss', 'sass', 'less', 'js', 'mjs', 'cjs', 'ts', 'tsx', 'jsx', 'vue', 'php', 'phtml', 'py', 'json', 'xml', 'svg', 'md', 'txt', 'yml', 'yaml', 'toml', 'ini', 'sql', 'sh', 'bash', 'java', 'c', 'h', 'cpp', 'cs', 'go', 'rs', 'rb', 'dart', 'kt', 'swift'];

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        // Periksa dukungan format file
        if (!in_array($extension, $editableExtensions, true)) {
            $this->dispatch('toast', variant: 'error', title: 'Format Tidak Didukung!', message: 'The file format ' . basename($path) . ' is not supported by the text editor.');

            return;
        }

        // Periksa ukuran file maksimal 5 MB
        if ($disk->size($path) > 5 * 1024 * 1024) {
            $this->dispatch('toast', variant: 'error', title: 'The File Size Is Too Big!', message: 'The file ' . basename($path) . ' exceeds the maximum size limit of 5 MB.');

            return;
        }

        // Buka text editor melalui komponen child
        $this->dispatch('open-project-file-editor', path: $path);
    }

    public function downloadItem(string $path)
    {
        // Normalisasi path.
        $path = str_replace('\\', '/', $path);

        // Validasi path traversal.
        abort_if(in_array('..', explode('/', $path), true) || in_array('.', explode('/', $path), true), 403);

        $path = trim($path, '/');

        // Validasi keamanan root project.
        abort_unless($this->isInsideRoot($path), 403);

        // Root project tidak boleh diunduh melalui action item.
        abort_if($path === $this->rootPath, 403);

        $disk = Storage::disk('local');

        // Periksa sumber.
        $isDirectory = $disk->directoryExists($path);
        $isFile = $disk->exists($path) && !$isDirectory;

        if (!$isDirectory && !$isFile) {
            $this->dispatch('toast', variant: 'error', title: 'Item Not Found!', message: "The file or folder you want to download can't be found.");

            return;
        }

        $absolutePath = $disk->path($path);

        // Tolak symbolic link.
        abort_if(is_link($absolutePath), 403);

        // =========================================
        // DOWNLOAD FILE LANGSUNG
        // =========================================

        if ($isFile) {
            if (!is_file($absolutePath) || !is_readable($absolutePath)) {
                $this->dispatch('toast', variant: 'error', title: 'Download Failed!', message: "The file can't be read or downloaded.");

                return;
            }

            return $disk->download($path, basename($path));
        }

        // =========================================
        // DOWNLOAD FOLDER SEBAGAI ZIP
        // =========================================

        if (!class_exists(\ZipArchive::class)) {
            $this->dispatch('toast', variant: 'error', title: 'ZIP Extension Unavailable!', message: 'The ZIP archive creation feature isn’t available on the server yet.');

            return;
        }

        // Folder sementara di luar direktori project.
        $tempDirectory = storage_path('app/private/download-temp');

        if (!is_dir($tempDirectory) && !mkdir($tempDirectory, 0750, true) && !is_dir($tempDirectory)) {
            $this->dispatch('toast', variant: 'error', title: 'Download Failed!', message: "The server can't prepare the temporary archive file.");

            return;
        }

        $zipFilename = basename($path) . '.zip';

        $zipPath = $tempDirectory . '/' . Str::uuid() . '.zip';

        $zip = new \ZipArchive();

        $opened = $zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

        if ($opened !== true) {
            @unlink($zipPath);

            $this->dispatch('toast', variant: 'error', title: 'Archive Creation Failed!', message: 'The server failed to create a ZIP archive.');

            return;
        }

        $maxEntries = 5000;
        $maxUncompressedSize = 500 * 1024 * 1024; // 500 MB

        $entryCount = 0;
        $totalSize = 0;

        try {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($absolutePath, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST);

            foreach ($iterator as $item) {
                // Jangan mengikuti atau memasukkan symbolic link.
                if ($item->isLink()) {
                    throw new \RuntimeException('Folder mengandung symbolic link yang tidak diizinkan.');
                }

                $entryCount++;

                if ($entryCount > $maxEntries) {
                    throw new \RuntimeException('Folder mengandung terlalu banyak file atau folder.');
                }

                $itemPath = $item->getPathname();

                // Path relatif terhadap folder sumber.
                $relativePath = substr($itemPath, strlen($absolutePath) + 1);

                $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);

                if ($item->isDir()) {
                    // Masukkan direktori ke dalam ZIP.
                    if (!$zip->addEmptyDir(rtrim($relativePath, '/'))) {
                        throw new \RuntimeException('Gagal menambahkan direktori ke arsip.');
                    }

                    continue;
                }

                if (!$item->isFile() || !$item->isReadable()) {
                    throw new \RuntimeException('Terdapat file yang tidak dapat dibaca.');
                }

                $size = $item->getSize();

                $totalSize += $size;

                if ($totalSize > $maxUncompressedSize) {
                    throw new \RuntimeException('Ukuran total folder melebihi batas 500 MB.');
                }

                // Tambahkan file ke dalam ZIP.
                if (!$zip->addFile($itemPath, $relativePath)) {
                    throw new \RuntimeException('Gagal menambahkan file ke arsip.');
                }
            }

            // Selesaikan pembuatan ZIP.
            if (!$zip->close()) {
                throw new \RuntimeException('Gagal menyelesaikan pembuatan arsip ZIP.');
            }
        } catch (\Throwable $exception) {
            // Tutup arsip jika masih terbuka.
            $zip->close();

            // Hapus ZIP sementara jika terjadi kegagalan.
            if (is_file($zipPath)) {
                @unlink($zipPath);
            }

            report($exception);

            $this->dispatch('toast', variant: 'error', title: 'Download Failed!', message: 'The folder failed to be processed into a ZIP archive. Please try again.');

            return;
        }

        // Pastikan arsip berhasil dibuat.
        if (!is_file($zipPath) || !is_readable($zipPath)) {
            @unlink($zipPath);

            $this->dispatch('toast', variant: 'error', title: 'Download Failed!', message: "The ZIP archive couldn't be created.");

            return;
        }

        // Kirim ZIP ke pengguna dan hapus file sementara setelah dikirim.
        return response()
            ->download($zipPath, $zipFilename, [
                'Content-Type' => 'application/zip',
            ])
            ->deleteFileAfterSend(true);
    }

    public function toggleSelectAll(): void
    {
        $nodes = $this->getCurrentDirectoryItems();

        $currentPaths = array_column($nodes, 'path');

        if (empty($currentPaths)) {
            return;
        }

        $selectedPaths = array_intersect($currentPaths, $this->selectedItems);

        // Jika seluruh item sudah dipilih, batalkan pilihan.
        if (count($selectedPaths) === count($currentPaths)) {
            $this->selectedItems = [];

            return;
        }

        // Pilih seluruh item pada direktori aktif.
        $this->selectedItems = $currentPaths;
    }

    public function clearSelection(): void
    {
        $this->selectedItems = [];
    }

    public function bulkDeleteSelected(): void
    {
        if (empty($this->selectedItems)) {
            $this->dispatch('toast', variant: 'error', title: 'No Items Selected!', message: 'Please select at least one file or folder.');

            return;
        }

        abort_unless($this->isInsideRoot($this->currentDirectory), 403);

        $disk = Storage::disk('local');

        $storageService = app(ProjectStorageService::class);

        $user = auth()->user();

        $deletedCount = 0;
        $failedCount = 0;
        $deletedBytes = 0;

        // Hilangkan duplikasi path.
        $selectedPaths = array_unique($this->selectedItems);

        foreach ($selectedPaths as $path) {
            try {
                // Normalisasi path.
                $path = str_replace('\\', '/', $path);

                // Validasi path traversal.
                abort_if(in_array('..', explode('/', $path), true) || in_array('.', explode('/', $path), true), 403);

                $path = trim($path, '/');

                // Pastikan path berada di dalam root project.
                abort_unless($this->isInsideRoot($path), 403);

                // Root project tidak boleh dihapus.
                abort_if($path === $this->rootPath, 403);

                // Hanya izinkan item yang berada langsung
                // di dalam direktori aktif.
                abort_unless(dirname($path) === $this->currentDirectory, 403);

                // Periksa apakah item merupakan folder atau file.
                $isDirectory = $disk->directoryExists($path);

                $isFile = $disk->exists($path) && !$isDirectory;

                if (!$isDirectory && !$isFile) {
                    $failedCount++;

                    continue;
                }

                /*
                 * HITUNG UKURAN ITEM
                 *
                 * Hitung sebelum penghapusan agar ukuran file
                 * masih dapat dibaca.
                 */
                $itemBytes = 0;

                if ($isDirectory) {
                    $files = $disk->allFiles($path);

                    $itemBytes = collect($files)->sum(fn($file) => (int) $disk->size($file));
                } else {
                    $itemBytes = (int) $disk->size($path);
                }

                // Hapus folder beserta seluruh isinya.
                if ($isDirectory) {
                    $success = $disk->deleteDirectory($path);

                    if ($success) {
                        // Bersihkan state folder yang sudah dihapus.
                        foreach (array_keys($this->expanded) as $expandedPath) {
                            if ($expandedPath === $path || str_starts_with($expandedPath, $path . '/')) {
                                unset($this->expanded[$expandedPath]);
                            }
                        }
                    }
                } else {
                    // Hapus file.
                    $success = $disk->delete($path);
                }

                if (!$success) {
                    $failedCount++;

                    continue;
                }

                // Tambahkan ukuran hanya jika penghapusan berhasil.
                $deletedBytes += $itemBytes;

                $deletedCount++;
            } catch (\Throwable $e) {
                report($e);

                $failedCount++;
            }
        }

        /*
         * KEMBALIKAN STORAGE
         *
         * Kurangi counter MySQL berdasarkan total ukuran
         * seluruh item yang berhasil dihapus.
         */
        if ($deletedBytes > 0) {
            try {
                $storageService->release($user, $deletedBytes);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // Reset pilihan setelah proses selesai.
        $this->selectedItems = [];

        // Tampilkan hasil penghapusan.
        if ($failedCount === 0) {
            $this->dispatch('toast', variant: 'success', title: 'Success!', message: $deletedCount . ' item(s) successfully deleted.');
        } elseif ($deletedCount > 0) {
            $this->dispatch('toast', variant: 'error', title: 'Partially Completed!', message: $deletedCount . ' item(s) deleted, but ' . $failedCount . ' item(s) could not be deleted.');
        } else {
            $this->dispatch('toast', variant: 'error', title: 'Delete Failed!', message: 'Unable to delete the selected items.');
        }

        // Beritahu Alpine untuk memperbarui tampilan jika diperlukan.
        $this->dispatch('bulk-delete-completed');

        // Refresh tampilan penggunaan storage.
        $this->dispatch('project-storage-updated');
    }

    public function startBulkTransfer(string $operation): void
    {
        abort_unless(in_array($operation, ['copy', 'move'], true), 400);

        $disk = Storage::disk('local');

        $nodes = $this->getCurrentDirectoryItems();
        $availablePaths = array_column($nodes, 'path');

        // Hanya mengambil item yang tersedia di direktori saat ini.
        $selectedPaths = array_values(array_unique(array_intersect($availablePaths, $this->selectedItems)));

        if (empty($selectedPaths)) {
            $this->dispatch('toast', variant: 'error', title: 'No Items Selected!', message: 'Please select at least one file or folder.');

            return;
        }

        abort_unless($this->isInsideRoot($this->currentDirectory), 403);
        abort_unless($disk->directoryExists($this->currentDirectory), 404);

        $this->transferSourcePaths = $selectedPaths;
        $this->transferSourcePath = null;
        $this->transferSourceType = 'bulk';
        $this->transferOperation = $operation;
        $this->transferDestination = $this->currentDirectory;

        $this->resetValidation();

        $this->dispatch('open-transfer-modal');
    }

    private function confirmBulkTransfer(): void
    {
        abort_unless(in_array($this->transferOperation, ['copy', 'move'], true), 400);

        abort_if(empty($this->transferSourcePaths), 400);

        $disk = Storage::disk('local');

        $storageService = app(ProjectStorageService::class);

        $user = auth()->user();

        $operation = $this->transferOperation;

        $destination = str_replace('\\', '/', $this->transferDestination);

        abort_if(in_array('..', explode('/', $destination), true) || in_array('.', explode('/', $destination), true), 403);

        $destination = trim($destination, '/');

        abort_unless($this->isInsideRoot($destination), 403);

        if (!$disk->directoryExists($destination)) {
            $this->dispatch('toast', variant: 'error', title: 'Destination Not Found!', message: 'The target directory was not found or is no longer available.');

            return;
        }

        $sourceDirectory = $this->currentDirectory;

        $items = [];

        $additionalBytes = 0;

        /*
    |--------------------------------------------------------------------------
    | Preflight Validation
    |--------------------------------------------------------------------------
    | Validasi seluruh sumber dan target sebelum mulai memproses item.
    | Sekaligus menghitung ukuran seluruh item untuk operasi copy.
    */

        foreach (array_unique($this->transferSourcePaths) as $source) {
            $source = str_replace('\\', '/', $source);

            abort_if(in_array('..', explode('/', $source), true) || in_array('.', explode('/', $source), true), 403);

            $source = trim($source, '/');

            abort_unless($this->isInsideRoot($source), 403);

            abort_if($source === $this->rootPath, 403);

            // Sumber harus merupakan item langsung dari direktori asal.
            abort_unless(dirname($source) === $sourceDirectory, 403);

            $isDirectory = $disk->directoryExists($source);

            $isFile = $disk->exists($source) && !$isDirectory;

            if (!$isDirectory && !$isFile) {
                $this->dispatch('toast', variant: 'error', title: 'Source Not Found!', message: 'One or more selected items could not be found.');

                return;
            }

            // Mencegah folder ditransfer ke dalam dirinya sendiri.
            if ($isDirectory && ($destination === $source || str_starts_with($destination, $source . '/'))) {
                $this->dispatch('toast', variant: 'error', title: 'Invalid Destination!', message: 'The destination cannot be inside one of the selected folders.');

                return;
            }

            $target = rtrim($destination, '/') . '/' . basename($source);

            // Jangan menimpa item yang sudah ada.
            if ($disk->exists($target) || $disk->directoryExists($target)) {
                $this->dispatch('toast', variant: 'error', title: 'Item Already Exists!', message: basename($target) . ' already exists in the destination directory.');

                return;
            }

            /*
             * Hitung ukuran item hanya untuk operasi copy.
             *
             * Move tidak menambah penggunaan storage.
             */
            $itemBytes = 0;

            if ($operation === 'copy') {
                if ($isDirectory) {
                    $files = $disk->allFiles($source);

                    $itemBytes = (int) collect($files)->sum(fn($file) => (int) $disk->size($file));
                } else {
                    $itemBytes = (int) $disk->size($source);
                }

                $additionalBytes += $itemBytes;
            }

            $items[] = [
                'source' => $source,
                'target' => $target,
                'type' => $isDirectory ? 'folder' : 'file',
                'bytes' => $itemBytes,
            ];
        }

        if (empty($items)) {
            return;
        }

        /*
    |--------------------------------------------------------------------------
    | Reserve Storage
    |--------------------------------------------------------------------------
    | Reservasi hanya dilakukan untuk operasi copy.
    */

        if ($operation === 'copy' && $additionalBytes > 0) {
            try {
                $storageService->reserve($user, $additionalBytes);
            } catch (ValidationException $e) {
                $message = collect($e->errors())->flatten()->first() ?? 'Your storage limit has been reached.';

                $this->dispatch('toast', variant: 'error', title: 'Storage Limit Exceeded!', message: $message);

                return;
            }
        }

        /*
    |--------------------------------------------------------------------------
    | Execute Transfer
    |--------------------------------------------------------------------------
    */

        $attemptedItems = [];

        try {
            foreach ($items as $item) {
                $source = $item['source'];
                $target = $item['target'];

                // Pemeriksaan ulang untuk menghindari target yang muncul
                // setelah proses preflight.
                if ($disk->exists($target) || $disk->directoryExists($target)) {
                    throw new \RuntimeException('Destination item already exists: ' . $target);
                }

                $attemptedItems[] = $item;

                if ($item['type'] === 'folder') {
                    if ($operation === 'copy') {
                        $success = File::copyDirectory($disk->path($source), $disk->path($target));
                    } else {
                        // Folder berada pada disk lokal yang sama.
                        $success = rename($disk->path($source), $disk->path($target));
                    }
                } else {
                    $success = $operation === 'copy' ? $disk->copy($source, $target) : $disk->move($source, $target);
                }

                if (!$success) {
                    throw new \RuntimeException('Failed to ' . $operation . ' item: ' . $source);
                }
            }
        } catch (\Throwable $e) {
            report($e);

            /*
        |--------------------------------------------------------------------------
        | Rollback
        |--------------------------------------------------------------------------
        | Copy:
        | - Hapus hasil copy.
        | - Kembalikan reservasi untuk hasil yang berhasil dibersihkan.
        | - Pertahankan reservasi untuk hasil yang gagal dibersihkan.
        |
        | Move:
        | - Kembalikan item ke lokasi asal.
        | - Tidak mengubah counter storage.
        */

            $retainedBytes = 0;

            foreach (array_reverse($attemptedItems) as $item) {
                $source = $item['source'];
                $target = $item['target'];

                try {
                    if ($operation === 'copy') {
                        $cleanupSuccess = true;

                        if ($item['type'] === 'folder') {
                            if ($disk->directoryExists($target)) {
                                $cleanupSuccess = $disk->deleteDirectory($target);
                            }

                            // Pastikan hasil copy benar-benar sudah tidak ada.
                            if ($disk->directoryExists($target) || $disk->exists($target)) {
                                $cleanupSuccess = false;
                            }
                        } else {
                            if ($disk->exists($target)) {
                                $cleanupSuccess = $disk->delete($target);
                            }

                            if ($disk->exists($target)) {
                                $cleanupSuccess = false;
                            }
                        }

                        if (!$cleanupSuccess) {
                            // Hasil copy masih tertinggal, pertahankan reservasinya.
                            $retainedBytes += $item['bytes'];

                            report(new \RuntimeException('Copy rollback cleanup failed: ' . $target));
                        }
                    } else {
                        // Rollback move.
                        if ($item['type'] === 'folder') {
                            $rollbackSuccess = rename($disk->path($target), $disk->path($source));
                        } else {
                            $rollbackSuccess = $disk->move($target, $source);
                        }

                        if (!$rollbackSuccess) {
                            report(new \RuntimeException('Rollback failed: ' . $target . ' -> ' . $source));
                        }
                    }
                } catch (\Throwable $rollbackException) {
                    report($rollbackException);

                    /*
                     * Jika cleanup copy mengalami exception,
                     * pertahankan reservasi item tersebut.
                     */
                    if ($operation === 'copy') {
                        $retainedBytes += $item['bytes'];
                    }
                }
            }

            /*
             * Kembalikan reservasi yang tidak lagi digunakan.
             *
             * Termasuk item yang belum sempat diproses dan item
             * yang berhasil dibersihkan ketika rollback.
             */
            if ($operation === 'copy' && $additionalBytes > 0) {
                $releaseBytes = max(0, $additionalBytes - $retainedBytes);

                if ($releaseBytes > 0) {
                    try {
                        $storageService->release($user, $releaseBytes);
                    } catch (\Throwable $releaseException) {
                        report($releaseException);
                    }
                }
            }

            $this->dispatch('toast', variant: 'error', title: 'Transfer Failed!', message: 'An error occurred while processing the selected items. Please try again.');

            $this->dispatch('project-storage-updated');

            return;
        }

        /*
    |--------------------------------------------------------------------------
    | Success
    |--------------------------------------------------------------------------
    */

        $total = count($attemptedItems);

        // Untuk copy, item asal tetap ada.
        // Untuk move, item asal sudah dipindahkan.
        $this->selectedItems = [];

        $this->resetTransfer();

        $this->dispatch('toast', variant: 'success', title: 'Success!', message: $total . ' item(s) successfully ' . ($operation === 'copy' ? 'copied.' : 'moved.'));

        $this->dispatch('transfer-completed');

        $this->dispatch('project-storage-updated');
    }

    public function downloadSelectedItems()
    {
        $disk = Storage::disk('local');

        // Pastikan direktori saat ini masih valid.
        abort_unless($this->isInsideRoot($this->currentDirectory), 403);
        abort_unless($disk->directoryExists($this->currentDirectory), 404);

        // Ambil item yang benar-benar tersedia pada direktori saat ini.
        $nodes = $this->getCurrentDirectoryItems();
        $availablePaths = array_column($nodes, 'path');

        $selectedPaths = array_values(array_unique(array_intersect($availablePaths, $this->selectedItems)));

        if (empty($selectedPaths)) {
            $this->dispatch('toast', variant: 'error', title: 'No Items Selected!', message: 'Please select at least one file or folder.');

            return;
        }

        // Pastikan ekstensi ZIP tersedia.
        if (!class_exists(\ZipArchive::class)) {
            $this->dispatch('toast', variant: 'error', title: 'ZIP Extension Unavailable!', message: 'The ZIP archive creation feature isn’t available on the server yet.');

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Temporary Directory
        |--------------------------------------------------------------------------
        */

        $tempDirectory = storage_path('app/private/download-temp');

        if (!is_dir($tempDirectory) && !mkdir($tempDirectory, 0750, true) && !is_dir($tempDirectory)) {
            $this->dispatch('toast', variant: 'error', title: 'Download Failed!', message: "The server can't prepare the temporary archive file.");

            return;
        }

        $zipFilename = 'project-files-' . date('Ymd-His') . '.zip';
        $zipPath = $tempDirectory . '/' . \Illuminate\Support\Str::uuid() . '.zip';

        $zip = new \ZipArchive();

        $opened = $zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

        if ($opened !== true) {
            @unlink($zipPath);

            $this->dispatch('toast', variant: 'error', title: 'Archive Creation Failed!', message: 'The server failed to create a ZIP archive.');

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Archive Limits
        |--------------------------------------------------------------------------
        */

        $maxEntries = 5000;
        $maxUncompressedSize = 500 * 1024 * 1024; // 500 MB

        $entryCount = 0;
        $totalSize = 0;

        try {
            foreach ($selectedPaths as $source) {
                // Normalisasi dan validasi path.
                $source = str_replace('\\', '/', $source);

                abort_if(in_array('..', explode('/', $source), true) || in_array('.', explode('/', $source), true), 403);

                $source = trim($source, '/');

                abort_unless($this->isInsideRoot($source), 403);
                abort_if($source === $this->rootPath, 403);

                // Item harus merupakan anak langsung direktori saat ini.
                abort_unless(dirname($source) === $this->currentDirectory, 403);

                $isDirectory = $disk->directoryExists($source);
                $isFile = $disk->exists($source) && !$isDirectory;

                if (!$isDirectory && !$isFile) {
                    throw new \RuntimeException('Selected item not found: ' . $source);
                }

                $absolutePath = $disk->path($source);

                // Tolak symbolic link.
                if (is_link($absolutePath)) {
                    throw new \RuntimeException('Symbolic link is not allowed: ' . $source);
                }

                $itemName = basename($source);

                /*
                |--------------------------------------------------------------------------
                | Selected File
                |--------------------------------------------------------------------------
                */

                if ($isFile) {
                    if (!is_file($absolutePath) || !is_readable($absolutePath)) {
                        throw new \RuntimeException('File cannot be read: ' . $source);
                    }

                    $entryCount++;

                    if ($entryCount > $maxEntries) {
                        throw new \RuntimeException('Archive contains too many entries.');
                    }

                    $size = filesize($absolutePath);

                    if ($size === false) {
                        throw new \RuntimeException('Unable to determine file size: ' . $source);
                    }

                    $totalSize += $size;

                    if ($totalSize > $maxUncompressedSize) {
                        throw new \RuntimeException('Total archive size exceeds 500 MB.');
                    }

                    if (!$zip->addFile($absolutePath, $itemName)) {
                        throw new \RuntimeException('Failed to add file to archive: ' . $source);
                    }

                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | Selected Folder
                |--------------------------------------------------------------------------
                | Isi folder dimasukkan ke dalam subfolder dengan nama aslinya.
                */

                $entryCount++;

                if ($entryCount > $maxEntries) {
                    throw new \RuntimeException('Archive contains too many entries.');
                }

                // Tambahkan folder utama, termasuk jika folder kosong.
                if (!$zip->addEmptyDir($itemName)) {
                    throw new \RuntimeException('Failed to add folder to archive: ' . $source);
                }

                $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($absolutePath, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST);

                foreach ($iterator as $item) {
                    // Jangan mengikuti atau memasukkan symbolic link.
                    if ($item->isLink()) {
                        throw new \RuntimeException('Folder contains an unauthorized symbolic link.');
                    }

                    $entryCount++;

                    if ($entryCount > $maxEntries) {
                        throw new \RuntimeException('Archive contains too many entries.');
                    }

                    $itemPath = $item->getPathname();

                    // Path relatif terhadap folder sumber.
                    $relativePath = substr($itemPath, strlen($absolutePath) + 1);

                    $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);

                    // Semua isi folder ditempatkan di bawah nama folder asal.
                    $entryName = $itemName . '/' . $relativePath;

                    if ($item->isDir()) {
                        if (!$zip->addEmptyDir($entryName)) {
                            throw new \RuntimeException('Failed to add directory to archive.');
                        }

                        continue;
                    }

                    if (!$item->isFile() || !$item->isReadable()) {
                        throw new \RuntimeException('A file cannot be read.');
                    }

                    $size = $item->getSize();

                    $totalSize += $size;

                    if ($totalSize > $maxUncompressedSize) {
                        throw new \RuntimeException('Total archive size exceeds 500 MB.');
                    }

                    if (!$zip->addFile($itemPath, $entryName)) {
                        throw new \RuntimeException('Failed to add file to archive.');
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Finish Archive
            |--------------------------------------------------------------------------
            */

            if (!$zip->close()) {
                throw new \RuntimeException('Failed to finish creating ZIP archive.');
            }
        } catch (\Throwable $exception) {
            // Tutup arsip jika masih terbuka.
            $zip->close();

            // Hapus arsip sementara jika proses gagal.
            if (is_file($zipPath)) {
                @unlink($zipPath);
            }

            report($exception);

            $this->dispatch('toast', variant: 'error', title: 'Download Failed!', message: 'The selected items failed to be processed into a ZIP archive. Please try again.');

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Archive
        |--------------------------------------------------------------------------
        */

        if (!is_file($zipPath) || !is_readable($zipPath)) {
            @unlink($zipPath);

            $this->dispatch('toast', variant: 'error', title: 'Download Failed!', message: "The ZIP archive couldn't be created.");

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Download
        |--------------------------------------------------------------------------
        */

        return response()
            ->download($zipPath, $zipFilename, [
                'Content-Type' => 'application/zip',
            ])
            ->deleteFileAfterSend(true);
    }
};
?>

<div
    {{ $attributes->class([
        'w-full overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-x-auto relative',
    ]) }}>

    {{-- Header --}}
    <div class="flex items-center justify-between gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-700">

        <div class="min-w-0">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                Project Files
            </h3>

            <p class="mt-1 truncate text-xs text-gray-500 dark:text-gray-400">
                {{ $rootPath }}/
            </p>
        </div>

        {{-- Operation Section --}}
        <div class="flex justify-end gap-2">
            <button type="button" @click="$dispatch('open-create-modal')"
                class="inline-flex items-center gap-2 rounded bg-blue-600 px-2 py-1.5
               text-sm font-medium text-white text-xs transition-colors
               hover:bg-blue-700 focus:outline-none focus:ring-4
               focus:ring-blue-300 dark:focus:ring-blue-800 cursor-pointer">

                <x-lucide-plus class="w-4 h-4" />
                Create New
            </button>

            <button type="button" @click="$dispatch('open-upload-modal')"
                class="inline-flex items-center gap-2 rounded bg-blue-600 px-2 py-1.5
               text-sm font-medium text-white text-xs transition-colors
               hover:bg-blue-700 focus:outline-none focus:ring-4
               focus:ring-blue-300 dark:focus:ring-blue-800 cursor-pointer">

                <x-lucide-upload class="w-4 h-4" />
                Upload Files
            </button>
        </div>
    </div>

    @error('archive')
        <div class="mb-4 flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-400"
            role="alert">
            <svg class="mt-0.5 size-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 9v4m0 4h.01M10.3 3.86l-8 14A2 2 0 004 21h16a2 2 0 001.7-3.14l-8-14a2 2 0 00-3.4 0z" />
            </svg>

            <div class="flex-1">
                {{ $message }}
            </div>

            <button type="button" wire:click="clearArchiveError" class="text-red-500 hover:text-red-700">
                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @enderror

    @island(name: 'filemanager', lazy: true)

        @placeholder
            <div class="flex flex-col items-center justify-center py-12">

                <svg class="w-20 h-20 text-brand" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">

                    {{-- File --}}
                    <path d="M28 15H55L72 32V85H28V15Z" stroke="currentColor" stroke-width="4" fill="none" />

                    {{-- Fold --}}
                    <path d="M55 15V32H72" stroke="currentColor" stroke-width="4" />

                    {{-- Loading Bar --}}
                    <rect x="35" y="55" width="30" height="6" rx="3" fill="currentColor">

                        <animate attributeName="width" values="0;30;0" dur="1.5s" repeatCount="indefinite" />
                    </rect>

                </svg>

                <p class="mt-3 text-sm text-body animate-pulse">
                    Loading file...
                </p>

            </div>
        @endplaceholder

        {{-- navigasi --}}
        <div class="flex flex-wrap items-center gap-3 border-b border-gray-200 px-3 py-2 dark:border-gray-700">

            {{-- Back Button --}}
            <button type="button" wire:click="goUp" @disabled($currentDirectory === $rootPath)
                class="inline-flex shrink-0 items-center gap-2 rounded border border-gray-100 px-3 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-80 dark:border-gray-600 dark:text-gray-100 dark:hover:bg-gray-700">

                <x-lucide-arrow-left class="w-4 h-4" />
            </button>

            {{-- Breadcrumb --}}
            <nav class="flex min-w-0 items-center gap-1 overflow-x-auto text-sm">

                @foreach ($breadcrumbs as $index => $breadcrumb)
                    @if ($index > 0)
                        <svg class="size-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 18 6-6-6-6" />
                        </svg>
                    @endif

                    @if ($loop->last)
                        <span class="truncate font-semibold text-gray-900 dark:text-white">
                            {{ $breadcrumb['name'] }}
                        </span>
                    @else
                        <button type="button" wire:click="navigateTo(@js($breadcrumb['path']))"
                            class="shrink-0 text-gray-500 transition-colors hover:text-blue-600 dark:text-gray-400 dark:hover:text-blue-400">
                            {{ $breadcrumb['name'] }}
                        </button>
                    @endif
                @endforeach

            </nav>

        </div>


        {{-- Modal Upload --}}
        <div x-data="{
            open: false,
            dragging: false,
            uploading: false,
            progress: 0,
            stage: 'idle',
            error: '',
        
            selectedFiles: [],
            selectedPaths: [],
        
            formatSize(bytes) {
                if (bytes < 1024) return bytes + ' B';
                if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
                return (bytes / 1048576).toFixed(1) + ' MB';
            },
        
            async readEntry(entry, parentPath = '') {
                if (entry.isFile) {
                    return await new Promise((resolve, reject) => {
                        entry.file(
                            file => resolve([{
                                file: file,
                                path: parentPath + entry.name
                            }]),
                            reject
                        );
                    });
                }
        
                if (entry.isDirectory) {
                    const reader = entry.createReader();
                    const children = [];
        
                    // Browser dapat mengembalikan isi folder secara bertahap.
                    while (true) {
                        const batch = await new Promise((resolve, reject) => {
                            reader.readEntries(resolve, reject);
                        });
        
                        if (batch.length === 0) break;
        
                        children.push(...batch);
                    }
        
                    let results = [];
        
                    for (const child of children) {
                        const childResults = await this.readEntry(
                            child,
                            parentPath + entry.name + '/'
                        );
        
                        results.push(...childResults);
                    }
        
                    return results;
                }
        
                return [];
            },
        
            addToQueue(items) {
                const existing = new Set(
                    this.selectedFiles.map((file, index) =>
                        this.selectedPaths[index] + '::' +
                        file.size + '::' +
                        file.lastModified
                    )
                );
        
                let added = 0;
        
                for (const item of items) {
                    const file = item.file;
                    const path = item.path;
        
                    if (!file || !path) continue;
        
                    const key =
                        path + '::' +
                        file.size + '::' +
                        file.lastModified;
        
                    // Hindari file yang sama masuk dua kali.
                    if (existing.has(key)) continue;
        
                    existing.add(key);
        
                    this.selectedFiles.push(file);
                    this.selectedPaths.push(path);
        
                    added++;
                }
        
                if (added > 0) {
                    this.error = '';
                    this.stage = 'idle';
                    this.progress = 0;
                }
        
                return added;
            },
        
            async addDroppedItems(dataTransfer) {
                const items = Array.from(dataTransfer.items || []);
                const collected = [];
        
                for (const item of items) {
                    if (item.kind !== 'file') continue;
        
                    const entry = item.webkitGetAsEntry ?
                        item.webkitGetAsEntry() :
                        null;
        
                    if (entry) {
                        const results = await this.readEntry(entry);
                        collected.push(...results);
                    } else {
                        const file = item.getAsFile();
        
                        if (file) {
                            collected.push({
                                file: file,
                                path: file.name
                            });
                        }
                    }
                }
        
                // Fallback jika browser tidak menyediakan DataTransferItem.
                if (collected.length === 0 && dataTransfer.files?.length) {
                    for (const file of Array.from(dataTransfer.files)) {
                        collected.push({
                            file: file,
                            path: file.webkitRelativePath || file.name
                        });
                    }
                }
        
                return collected;
            },
        
            handleDrop(event) {
                event.preventDefault();
        
                this.dragging = false;
        
                if (this.uploading) return;
        
                const dataTransfer = event.dataTransfer;
                const items = Array.from(dataTransfer.items || []);
        
                // PENTING:
                // Ambil seluruh entry sebelum menjalankan await.
                const entries = [];
        
                for (const item of items) {
                    if (item.kind !== 'file') continue;
        
                    const entry = item.webkitGetAsEntry ?
                        item.webkitGetAsEntry() :
                        null;
        
                    if (entry) {
                        entries.push({
                            type: 'entry',
                            value: entry
                        });
        
                        continue;
                    }
        
                    const file = item.getAsFile();
        
                    if (file) {
                        entries.push({
                            type: 'file',
                            value: file
                        });
                    }
                }
        
                // Fallback jika browser tidak menyediakan items.
                if (entries.length === 0 && dataTransfer.files?.length) {
                    for (const file of Array.from(dataTransfer.files)) {
                        entries.push({
                            type: 'file',
                            value: file
                        });
                    }
                }
        
                // Semua entry sudah diamankan.
                // Sekarang baru lakukan proses asynchronous.
                this.processDroppedEntries(entries);
            },
        
            async processDroppedEntries(entries) {
                if (!entries.length) {
                    this.error = 'No valid files or folders were found.';
                    return;
                }
        
                try {
                    const collected = [];
        
                    // Baca seluruh entry yang sudah dikumpulkan.
                    for (const item of entries) {
                        if (item.type === 'entry') {
                            const results = await this.readEntry(item.value);
        
                            collected.push(...results);
                        } else {
                            collected.push({
                                file: item.value,
                                path: item.value.name
                            });
                        }
                    }
        
                    if (collected.length === 0) {
                        this.error = 'The selected items do not contain any files.';
                        return;
                    }
        
                    // Tambahkan seluruh hasil ke antrean.
                    const added = this.addToQueue(collected);
        
                    if (added === 0) {
                        this.error = 'The selected files are already in the upload list.';
                    }
        
                } catch (error) {
                    console.error('Drop processing error:', error);
        
                    this.error = 'Unable to read the selected files or folders.';
                }
            },
        
            addPickedFiles(event) {
                const files = Array.from(event.target.files || []);
        
                const collected = files.map(file => ({
                    file: file,
                    path: file.webkitRelativePath || file.name
                }));
        
                const added = this.addToQueue(collected);
        
                if (files.length && added === 0) {
                    this.error = 'The selected files are already in the upload list.';
                }
        
                // Reset input agar file yang sama dapat dipilih kembali.
                event.target.value = '';
            },
        
            removeFile(index) {
                if (this.uploading) return;
        
                this.selectedFiles.splice(index, 1);
                this.selectedPaths.splice(index, 1);
        
                this.error = '';
                this.progress = 0;
                this.stage = 'idle';
            },
        
            clearQueue() {
                if (this.uploading) return;
        
                this.selectedFiles = [];
                this.selectedPaths = [];
                this.progress = 0;
                this.error = '';
                this.stage = 'idle';
            },
        
            async startUpload() {
                if (this.uploading || this.selectedFiles.length === 0) {
                    return;
                }
        
                this.uploading = true;
                this.progress = 0;
                this.error = '';
                this.stage = 'uploading';
        
                try {
                    // Bersihkan temporary upload sebelumnya.
                    await $wire.set('uploads', []);
        
                    // Kirim relative path dengan urutan yang sama.
                    await $wire.set('uploadPaths', this.selectedPaths);
        
                    // Upload semua file dalam satu permintaan.
                    $wire.uploadMultiple(
                        'uploads',
                        this.selectedFiles,
        
                        // Upload temporary berhasil.
                        async () => {
                                this.progress = 100;
                                this.stage = 'saving';
        
                                try {
                                    // Simpan seluruh file ke storage.
                                    await $wire.call('uploadFiles');
        
                                    // Jika modal masih terbuka, berarti proses
                                    // belum menghasilkan event upload-completed.
                                    if (this.open) {
                                        this.uploading = false;
                                        this.stage = 'idle';
                                        this.error = 'Files could not be saved. Please check the notification and try again.';
                                    }
                                } catch (error) {
                                    console.error(error);
        
                                    this.uploading = false;
                                    this.stage = 'idle';
                                    this.error = 'An error occurred while saving files.';
                                }
                            },
        
                            // Upload temporary gagal.
                            (error) => {
                                console.error(error);
        
                                this.uploading = false;
                                this.stage = 'idle';
                                this.error = 'Temporary upload failed. Please try again.';
                            },
        
                            // Progress upload.
                            (event) => {
                                this.progress = event.detail.progress;
                            },
        
                            // Upload dibatalkan.
                            () => {
                                this.uploading = false;
                                this.stage = 'idle';
                            }
                    );
                } catch (error) {
                    console.error(error);
        
                    this.uploading = false;
                    this.stage = 'idle';
                    this.error = 'Unable to start the upload process.';
                }
            },
        
            resetUpload() {
                this.dragging = false;
                this.uploading = false;
                this.progress = 0;
                this.stage = 'idle';
                this.error = '';
                this.selectedFiles = [];
                this.selectedPaths = [];
            },
        
            resetUploadState() {
                this.uploading = false;
                this.dragging = false;
        
                this.selectedFiles = [];
                this.selectedPaths = [];
        
                this.error = '';
        
                // Reset progress.
                this.progress = 0;
        
                // Reset status upload jika properti ini digunakan.
                this.uploadStage = '';
            },
        }" x-on:open-upload-modal.window="open = true"
            x-on:upload-completed.window="
                open = false;
                resetUploadState();
                $wire.$island('filemanager').$refresh();
            "
            x-on:keydown.escape.window="open = false">
            {{-- Hidden File Input --}}
            <input type="file" multiple x-ref="filePicker" x-on:change="addPickedFiles($event)" class="hidden">

            {{-- Modal --}}
            <div x-show="open" x-cloak x-transition.opacity
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-900/50 p-4"
                @click.self="if (!uploading) open = false">
                <div x-show="open" x-transition class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl dark:bg-gray-800">
                    {{-- Header --}}
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                Upload Files & Folders
                            </h3>

                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Select or drag files and folders into the area below.
                            </p>
                        </div>

                        <button type="button" @click="if (!uploading) open = false"
                            class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-700 dark:hover:text-white">
                            <x-lucide-x class="size-5" />
                        </button>
                    </div>

                    {{-- Destination --}}
                    <div
                        class="mb-4 rounded border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-700/50">
                        <div class="flex items-center gap-2">
                            <x-lucide-folder class="size-4 text-blue-600 dark:text-blue-400" />

                            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                Upload destination
                            </span>
                        </div>

                        <p class="mt-1 break-all text-sm font-medium text-gray-800 dark:text-gray-200">
                            {{ $currentDirectory }}
                        </p>
                    </div>

                    {{-- Dropzone --}}
                    <div x-on:click="$refs.filePicker.click()" x-on:dragenter.prevent="if (!uploading) dragging = true"
                        x-on:dragover.prevent="if (!uploading) dragging = true"
                        x-on:dragleave.prevent="
                    if (!$el.contains($event.relatedTarget)) {
                        dragging = false;
                    }
                "
                        x-on:drop="handleDrop($event)"
                        x-bind:class="dragging
                            ?
                            'border-blue-500 bg-blue-50 dark:bg-blue-500/10' :
                            'border-gray-300 bg-gray-50 dark:border-gray-600 dark:bg-gray-700/30'"
                        x-bind:class="uploading ? 'pointer-events-none opacity-60' : 'cursor-pointer'"
                        class="flex min-h-44 flex-col items-center justify-center rounded-xl border-2 border-dashed p-6 text-center transition-colors">
                        <div
                            class="mb-3 flex size-14 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-500/10">
                            <x-lucide-cloud-upload class="size-7 text-blue-600 dark:text-blue-400" />
                        </div>

                        <p class="font-medium text-gray-800 dark:text-white">
                            <span x-show="!dragging">
                                Drop files and folders here
                            </span>

                            <span x-show="dragging" x-cloak>
                                Release to add files
                            </span>
                        </p>

                        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                            Or click here to browse files
                        </p>

                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Supports multiple files, folders and subfolders.
                        </p>
                    </div>

                    {{-- Error --}}
                    <p x-show="error" x-text="error" x-cloak class="mt-3 text-sm text-red-600"></p>

                    {{-- Selected Files --}}
                    <div x-show="selectedFiles.length > 0" x-cloak class="mt-5">
                        <div class="mb-2 flex items-center justify-between">
                            <div class="text-sm font-semibold text-gray-800 dark:text-white">
                                Selected items
                                <span class="ml-1 text-gray-500 dark:text-gray-400"
                                    x-text="'(' + selectedFiles.length + ')'"></span>
                            </div>

                            <button type="button" x-on:click.stop="clearQueue()" x-bind:disabled="uploading"
                                class="text-xs font-medium text-red-600 hover:text-red-700 disabled:opacity-50">
                                Clear all
                            </button>
                        </div>

                        <div
                            class="max-h-52 space-y-1 overflow-y-auto rounded-lg border border-gray-200 p-2 dark:border-gray-700">
                            <template x-for="(path, index) in selectedPaths" :key="index">
                                <div
                                    class="flex items-center gap-2 rounded-md px-2 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                    <div
                                        class="flex size-8 shrink-0 items-center justify-center rounded bg-gray-100 dark:bg-gray-700">
                                        <template x-if="path.includes('/')">
                                            <x-lucide-file class="size-4 text-blue-600 dark:text-blue-400" />
                                        </template>

                                        <template x-if="!path.includes('/')">
                                            <x-lucide-file class="size-4 text-gray-500 dark:text-gray-400" />
                                        </template>
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-xs font-medium text-gray-800 dark:text-gray-200"
                                            x-text="path" x-bind:title="path"></p>

                                        <p class="text-[11px] text-gray-500 dark:text-gray-400"
                                            x-text="formatSize(selectedFiles[index].size)"></p>
                                    </div>

                                    <button type="button" x-on:click.stop="removeFile(index)"
                                        x-bind:disabled="uploading"
                                        class="rounded p-1 text-gray-400 hover:bg-red-50 hover:text-red-600 disabled:opacity-50 dark:hover:bg-red-500/10"
                                        title="Remove file">
                                        <x-lucide-x class="size-4" />
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Progress --}}
                    <div x-show="uploading" x-cloak class="mt-4">
                        <div class="mb-2 flex items-center justify-between text-xs text-gray-600 dark:text-gray-300">
                            <span>
                                <span x-show="stage === 'uploading'">
                                    Uploading temporary files...
                                </span>

                                <span x-show="stage === 'saving'">
                                    Saving files to project...
                                </span>
                            </span>

                            <span x-text="Math.round(progress) + '%'"></span>
                        </div>

                        <div class="h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                            <div class="h-full rounded-full bg-blue-600 transition-all"
                                x-bind:style="'width: ' + progress + '%'"></div>
                        </div>
                    </div>

                    {{-- Validation --}}
                    @error('uploads')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    @error('uploads.*')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    @error('uploadPaths.*')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    {{-- Footer --}}
                    <div class="mt-5 flex justify-end gap-3">
                        <button type="button" @click="if (!uploading) open = false"
                            class="rounded border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                            Cancel
                        </button>

                        <button type="button" x-on:click="startUpload()"
                            x-bind:disabled="uploading || selectedFiles.length === 0"
                            class="inline-flex items-center gap-2 rounded bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                            <x-lucide-upload class="size-4" />

                            <span x-show="!uploading">
                                Upload
                            </span>

                            <span x-show="uploading" x-cloak>
                                Uploading...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- modal create item --}}
        <div x-data="{ open: false }" x-on:open-create-modal.window="open = true" x-on:item-created.window="open = false"
            x-on:keydown.escape.window="open = false">
            <div x-show="open" x-cloak x-transition.opacity
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-900/50 p-4"
                @click.self="open = false">
                <div x-show="open" x-transition
                    class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl dark:bg-gray-800">
                    {{-- Header --}}
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                Create New
                            </h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Create a new file or folder.
                            </p>
                        </div>

                        <button type="button" @click="open = false"
                            class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-700 dark:hover:text-white">
                            <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form wire:submit="createItem">

                        {{-- Item Type --}}
                        <div class="mb-5">
                            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Item Type
                            </label>

                            <div class="grid grid-cols-2 gap-3">
                                <label class="cursor-pointer">
                                    <input type="radio" wire:model.live="newItemType" value="file"
                                        class="peer sr-only">

                                    <div
                                        class="flex items-center justify-center gap-2 rounded-lg border border-gray-300 p-3 text-sm font-medium text-gray-600 transition-colors peer-checked:border-blue-600 peer-checked:bg-blue-50 peer-checked:text-blue-600 dark:border-gray-600 dark:text-gray-300 dark:peer-checked:border-blue-500 dark:peer-checked:bg-blue-500/10 dark:peer-checked:text-blue-400">
                                        <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5l5 5v11a2 2 0 01-2 2z" />
                                        </svg>
                                        New File
                                    </div>
                                </label>

                                <label class="cursor-pointer">
                                    <input type="radio" wire:model.live="newItemType" value="folder"
                                        class="peer sr-only">

                                    <div
                                        class="flex items-center justify-center gap-2 rounded-lg border border-gray-300 p-3 text-sm font-medium text-gray-600 transition-colors peer-checked:border-blue-600 peer-checked:bg-blue-50 peer-checked:text-blue-600 dark:border-gray-600 dark:text-gray-300 dark:peer-checked:border-blue-500 dark:peer-checked:bg-blue-500/10 dark:peer-checked:text-blue-400">
                                        <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M3 7a2 2 0 012-2h5l2 2h7a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" />
                                        </svg>
                                        New Folder
                                    </div>
                                </label>
                            </div>
                        </div>

                        {{-- Item Name --}}
                        <div class="mb-5">
                            <label for="new-item-name"
                                class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Name
                            </label>

                            <input id="new-item-name" type="text" wire:model="newItemName"
                                placeholder="Enter file or folder name" autocomplete="off"
                                class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white">

                            @error('newItemName')
                                <p class="mt-2 text-sm text-red-600 dark:text-red-400">
                                    {{ $message }}
                                </p>
                            @enderror

                            @error('newItemType')
                                <p class="mt-2 text-sm text-red-600 dark:text-red-400">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Destination --}}
                        <div
                            class="mb-5 rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-700/50">
                            <p class="mb-1 text-xs font-medium text-gray-500 dark:text-gray-400">
                                Location
                            </p>

                            <p class="break-all text-sm font-medium text-gray-800 dark:text-gray-200">
                                {{ $currentDirectory }}
                            </p>
                        </div>

                        {{-- Footer --}}
                        <div class="flex justify-end gap-3">
                            <button type="button" @click="open = false"
                                class="rounded border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                                Cancel
                            </button>

                            <button type="submit" wire:loading.attr="disabled" wire:target="createItem"
                                class="inline-flex items-center gap-2 rounded bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                                <span wire:loading.remove wire:target="createItem">
                                    Create
                                </span>

                                <span wire:loading wire:target="createItem">
                                    Creating...
                                </span>
                            </button>
                        </div>

                    </form>
                </div>
            </div>
        </div>

        {{-- modal move / copy --}}
        <div x-data="{ open: false }" x-on:open-transfer-modal.window="open = true"
            x-on:transfer-completed.window="open = false" x-on:keydown.escape.window="open = false">
            <div x-show="open" x-cloak x-transition.opacity
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-900/50 p-4"
                @click.self="open = false">
                <div x-show="open" x-transition
                    class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl dark:bg-gray-800">
                    {{-- Header --}}
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                @if ($transferSourceType === 'bulk')
                                    {{ $transferOperation === 'copy' ? 'Copy' : 'Move' }}
                                    {{ count($transferSourcePaths) }} Items
                                @else
                                    {{ $transferOperation === 'copy' ? 'Copy Item' : 'Move Item' }}
                                @endif
                            </h3>

                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Choose the destination directory.
                            </p>
                        </div>

                        <button type="button" @click="open = false"
                            class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-700 dark:hover:text-white">
                            <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    {{-- Source Information --}}
                    <div
                        class="mb-5 rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-700/50">
                        <p class="mb-1 text-xs font-medium text-gray-500 dark:text-gray-400">
                            Source
                        </p>

                        <div class="flex items-center gap-2">
                            @if ($transferSourceType === 'folder')
                                <svg class="size-5 shrink-0 text-yellow-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M2 4a2 2 0 012-2h4l2 2h6a2 2 0 012 2v9a2 2 0 01-2 2H4a2 2 0 01-2-2V4z" />
                                </svg>
                            @else
                                <svg class="size-5 shrink-0 text-blue-500" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5l5 5v11a2 2 0 01-2 2z" />
                                </svg>
                            @endif

                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-gray-800 dark:text-gray-200">
                                    {{ basename($transferSourcePath ?? '') }}
                                </p>

                                <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                                    {{ $transferSourcePath }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Destination Browser --}}
                    <div class="mb-5">
                        <div class="mb-3 flex items-center justify-between">
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                Destination
                            </label>

                            <button type="button" wire:click="transferGoUp" @disabled($transferDestination === $rootPath)
                                class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-medium text-gray-600 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-40 dark:text-gray-300 dark:hover:bg-gray-700">
                                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="m15 19-7-7 7-7" />
                                </svg>
                                Back
                            </button>
                        </div>

                        {{-- Breadcrumb --}}
                        <div
                            class="mb-3 flex flex-wrap items-center gap-1 rounded-lg border border-gray-200 p-3 text-sm dark:border-gray-700">
                            @foreach ($transferBreadcrumbs as $breadcrumb)
                                @if (!$loop->first)
                                    <svg class="size-4 shrink-0 text-gray-400" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="m9 18 6-6-6-6" />
                                    </svg>
                                @endif

                                @if ($loop->last)
                                    <span class="font-semibold text-gray-900 dark:text-white">
                                        {{ $breadcrumb['name'] }}
                                    </span>
                                @else
                                    <button type="button" wire:click="navigateTransferTo(@js($breadcrumb['path']))"
                                        class="text-gray-500 hover:text-blue-600 dark:text-gray-400 dark:hover:text-blue-400">
                                        {{ $breadcrumb['name'] }}
                                    </button>
                                @endif
                            @endforeach
                        </div>

                        {{-- Folder List --}}
                        <div class="max-h-56 overflow-y-auto rounded-lg border border-gray-200 dark:border-gray-700">

                            @forelse ($transferDirectories as $directory)
                                <button type="button" wire:click="navigateTransferTo(@js($directory['path']))"
                                    wire:key="transfer-folder-{{ md5($directory['path']) }}"
                                    class="flex w-full items-center gap-3 border-b border-gray-100 px-3 py-3 text-left transition-colors last:border-b-0 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700/50">
                                    <svg class="size-5 shrink-0 text-yellow-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M2 4a2 2 0 012-2h4l2 2h6a2 2 0 012 2v9a2 2 0 01-2 2H4a2 2 0 01-2-2V4z" />
                                    </svg>

                                    <span
                                        class="min-w-0 flex-1 truncate text-sm font-medium text-gray-700 dark:text-gray-200">
                                        {{ $directory['name'] }}
                                    </span>

                                    <svg class="size-4 shrink-0 text-gray-400" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="m9 18 6-6-6-6" />
                                    </svg>
                                </button>
                            @empty
                                <div class="flex flex-col items-center justify-center py-8 text-center">
                                    <svg class="mb-2 size-8 text-gray-400" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                            d="M3 7a2 2 0 012-2h5l2 2h7a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" />
                                    </svg>

                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        No subfolders found.
                                    </p>
                                </div>
                            @endforelse

                        </div>

                        @error('transferDestination')
                            <p class="mt-2 text-sm text-red-600 dark:text-red-400">
                                {{ $message }}
                            </p>
                        @enderror

                        <p class="mt-2 break-all text-xs text-gray-500 dark:text-gray-400">
                            Selected: {{ $transferDestination }}
                        </p>
                    </div>

                    {{-- Footer --}}
                    <div class="flex justify-end gap-3">
                        <button type="button" @click="open = false"
                            class="rounded border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                            Cancel
                        </button>

                        <button type="button" wire:click="confirmTransfer"
                            wire:confirm="{{ $transferSourceType === 'bulk'
                                ? 'Are you sure you want to ' . $transferOperation . ' ' . count($transferSourcePaths) . ' selected items?'
                                : ($transferOperation === 'move'
                                    ? 'Are you sure you want to move this item?'
                                    : 'Are you sure you want to copy this item?') }}"
                            wire:loading.attr="disabled" wire:target="confirmTransfer"
                            class="inline-flex items-center gap-2 rounded px-4 py-2 text-sm font-medium text-white disabled:cursor-not-allowed disabled:opacity-50 {{ $transferOperation === 'move' ? 'bg-amber-600 hover:bg-amber-700' : 'bg-blue-600 hover:bg-blue-700' }}">
                            <span wire:loading.remove wire:target="confirmTransfer">
                                @if ($transferOperation === 'copy')
                                    Copy Here
                                @else
                                    Move Here
                                @endif
                            </span>

                            <span wire:loading wire:target="confirmTransfer">
                                Processing...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- modal rename --}}
        <div x-data="{ open: false }" x-on:open-rename-modal.window="open = true"
            x-on:rename-completed.window="open = false" x-on:keydown.escape.window="open = false">
            <div x-show="open" x-cloak x-transition.opacity
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-900/50 p-4"
                @click.self="open = false">
                <div x-show="open" x-transition
                    class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl dark:bg-gray-800">
                    {{-- Header --}}
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                Rename Item
                            </h3>

                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Enter a new name for this item.
                            </p>
                        </div>

                        <button type="button" @click="open = false"
                            class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-700 dark:hover:text-white">
                            <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form wire:submit="renameItem">

                        {{-- Current Name --}}
                        <div
                            class="mb-4 rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-700/50">
                            <p class="mb-1 text-xs font-medium text-gray-500 dark:text-gray-400">
                                Current Name
                            </p>

                            <p class="break-all text-sm font-medium text-gray-800 dark:text-gray-200">
                                {{ basename($renamePath ?? '') }}
                            </p>
                        </div>

                        {{-- New Name --}}
                        <div class="mb-5">
                            <label for="rename-item-name"
                                class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                New Name
                            </label>

                            <input id="rename-item-name" type="text" wire:model="renameName" autocomplete="off"
                                placeholder="Enter new name"
                                class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white">

                            @error('renameName')
                                <p class="mt-2 text-sm text-red-600 dark:text-red-400">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Footer --}}
                        <div class="flex justify-end gap-3">
                            <button type="button" @click="open = false"
                                class="rounded border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                                Cancel
                            </button>

                            <button type="submit" wire:loading.attr="disabled" wire:target="renameItem"
                                class="inline-flex items-center gap-2 rounded bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                                <span wire:loading.remove wire:target="renameItem">
                                    Rename
                                </span>

                                <span wire:loading wire:target="renameItem">
                                    Renaming...
                                </span>
                            </button>
                        </div>

                    </form>
                </div>
            </div>
        </div>

        {{-- modal editor --}}
        <livewire:pages::project.manage.editor :root-path="$rootPath" />

        {{-- Bulk Action Toolbar --}}
        @if (count($selectedItems) > 0)
            <div
                class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 bg-blue-50 px-5 py-3 dark:border-gray-700 dark:bg-blue-500/10">

                {{-- Selected Information --}}
                <div class="flex items-center gap-2 text-sm text-blue-700 dark:text-blue-300">
                    <x-lucide-check-circle class="size-4" />

                    <span class="font-medium">
                        {{ count($selectedItems) }} item(s) selected
                    </span>
                </div>

                {{-- Bulk Actions --}}
                <div class="flex items-center gap-2">

                    {{-- Clear Selection --}}
                    <button type="button" wire:click="clearSelection" wire:loading.attr="disabled"
                        wire:target="bulkDeleteSelected"
                        class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 transition-colors hover:bg-gray-100 disabled:opacity-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">

                        <x-lucide-x class="size-3" />

                        <span>Clear</span>
                    </button>

                    {{-- Download Selected --}}
                    <button type="button" wire:click="downloadSelectedItems" wire:loading.attr="disabled"
                        wire:target="downloadSelectedItems"
                        class="cursor-pointer inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-medium text-white transition-colors hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">

                        <span wire:loading.remove wire:target="downloadSelectedItems"
                            class="inline-flex items-center gap-2">
                            <x-lucide-download class="size-3" />
                            Download
                        </span>

                        <span wire:loading wire:target="downloadSelectedItems" class="inline-flex items-center gap-2">
                            <x-lucide-loader-circle class="size-3 animate-spin inline" />
                            Preparing ZIP...
                        </span>
                    </button>

                    {{-- Copy Selected --}}
                    <button type="button" wire:click="startBulkTransfer('copy')" wire:loading.attr="disabled"
                        wire:target="startBulkTransfer"
                        class="cursor-pointer inline-flex items-center gap-2 rounded-lg bg-blue-600 px-2.5 py-1.5 text-xs font-medium text-white transition-colors hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">

                        <span wire:loading.remove wire:target="startBulkTransfer" class="inline-flex items-center gap-2">
                            <x-lucide-copy class="size-3" />
                            Copy
                        </span>

                        <span wire:loading wire:target="startBulkTransfer" class="inline-flex items-center gap-2">
                            <x-lucide-loader-circle class="size-3 animate-spin inline" />
                            Preparing...
                        </span>
                    </button>

                    {{-- Move Selected --}}
                    <button type="button" wire:click="startBulkTransfer('move')" wire:loading.attr="disabled"
                        wire:target="startBulkTransfer"
                        class="cursor-pointer inline-flex items-center gap-2 rounded-lg bg-amber-500 px-2.5 py-1.5 text-xs font-medium text-white transition-colors hover:bg-amber-600 disabled:cursor-not-allowed disabled:opacity-50">

                        <span wire:loading.remove wire:target="startBulkTransfer" class="inline-flex items-center gap-2">
                            <x-lucide-folder-input class="size-3" />
                            Move
                        </span>

                        <span wire:loading wire:target="startBulkTransfer" class="inline-flex items-center gap-2">
                            <x-lucide-loader-circle class="size-3 animate-spin inline" />
                            Preparing...
                        </span>
                    </button>

                    {{-- Delete Selected --}}
                    <button type="button" wire:click="bulkDeleteSelected"
                        wire:confirm="Are you sure you want to delete {{ count($selectedItems) }} selected item(s)? All contents inside selected folders will also be deleted."
                        wire:loading.attr="disabled" wire:target="bulkDeleteSelected"
                        class="cursor-pointer inline-flex items-center gap-2 rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-medium text-white transition-colors hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50">

                        <span wire:loading.remove wire:target="bulkDeleteSelected" class="inline-flex items-center gap-2">
                            <x-lucide-trash-2 class="size-3" />
                            Delete
                        </span>

                        <span wire:loading wire:target="bulkDeleteSelected" class="inline-flex items-center gap-2">
                            <x-lucide-loader-circle class="size-3 animate-spin" />
                            Deleting...
                        </span>
                    </button>

                </div>
            </div>
        @endif

        {{-- Column Header --}}
        @php
            $allSelected =
                count($nodes) > 0 &&
                count(array_intersect(array_column($nodes, 'path'), $selectedItems)) === count($nodes);
        @endphp

        <div
            class="grid grid-cols-[36px_minmax(0,1fr)_70px_120px_70px] items-center gap-3 border-b border-gray-200 bg-gray-50 px-5 py-2.5 text-xs font-medium text-gray-500 dark:border-gray-700 dark:bg-gray-700/40 dark:text-gray-400">

            {{-- Select All --}}
            <div class="flex items-center justify-center">
                <input type="checkbox" @checked($allSelected) wire:click="toggleSelectAll"
                    wire:loading.attr="disabled" wire:target="toggleSelectAll" aria-label="Select all items"
                    class="size-4 cursor-pointer rounded border-gray-300 text-blue-600 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-800 dark:ring-offset-gray-800">
            </div>

            <span>Name</span>

            <span class="text-right">Size</span>

            <span class="text-right">Modified</span>

            <span class="text-right">Actions</span>
        </div>

        {{-- File Tree --}}
        <div class="divide-y divide-gray-100 dark:divide-gray-700/70 min-h-[350px]">

            @forelse ($nodes as $node)
                <div wire:key="file-node-{{ md5($node['path']) }}" @class([
                    'grid grid-cols-[36px_minmax(0,1fr)_70px_120px_70px] items-center gap-3 px-5 py-2.5 transition-colors',
                    'bg-blue-50 dark:bg-blue-500/10' => in_array(
                        $node['path'],
                        $selectedItems,
                        true),
                    'hover:bg-gray-50 dark:hover:bg-gray-700/40' => !in_array(
                        $node['path'],
                        $selectedItems,
                        true),
                ])>

                    {{-- Selection Checkbox --}}
                    <div class="flex items-center justify-center">
                        <input type="checkbox" wire:model.live="selectedItems" value="{{ $node['path'] }}"
                            aria-label="Select {{ $node['name'] }}"
                            class="size-4 cursor-pointer rounded border-gray-300 text-blue-600 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-800 dark:ring-offset-gray-800">
                    </div>


                    {{-- Name --}}
                    <div class="flex min-w-0 items-center gap-2">

                        @if ($node['type'] === 'folder')
                            <button type="button" wire:click="navigateTo(@js($node['path']))"
                                class="inline-flex min-w-0 items-center gap-2 text-left font-medium text-gray-800 hover:text-blue-600 dark:text-gray-200 dark:hover:text-blue-400 cursor-pointer">
                                <svg class="size-5 shrink-0 text-yellow-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M2 4a2 2 0 012-2h4l2 2h6a2 2 0 012 2v9a2 2 0 01-2 2H4a2 2 0 01-2-2V4z" />
                                </svg>

                                <span class="truncate">{{ $node['name'] }}</span>
                            </button>
                        @else
                            @php
                                $extension = $node['extension'];

                                $iconColor = match (true) {
                                    in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])
                                        => 'text-purple-500',
                                    $extension === 'pdf' => 'text-red-500',
                                    in_array($extension, ['zip', 'rar', '7z', 'tar', 'gz']) => 'text-yellow-600',
                                    in_array($extension, ['php', 'js', 'ts', 'html', 'css', 'json', 'py'])
                                        => 'text-blue-500',
                                    in_array($extension, ['doc', 'docx', 'txt', 'md']) => 'text-sky-500',
                                    default => 'text-gray-400',
                                };
                            @endphp

                            {{-- <span class="w-4 shrink-0"></span> --}}

                            <button type="button" wire:click="openFileEditor('{{ $node['path'] }}')"
                                class="inline-flex min-w-0 items-center gap-2 text-left cursor-pointer">
                                <svg class="size-5 shrink-0 {{ $iconColor }}" xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 24 24" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M6 2.25A2.25 2.25 0 0 0 3.75 4.5v15A2.25 2.25 0 0 0 6 21.75h12a2.25 2.25 0 0 0 2.25-2.25V8.56a2.25 2.25 0 0 0-.66-1.59l-4.31-4.31A2.25 2.25 0 0 0 13.69 2H6Zm7.5 1.5v4.5h4.5l-4.5-4.5Z"
                                        clip-rule="evenodd" />
                                </svg>

                                <span class="truncate text-sm text-gray-700 dark:text-gray-300 hover:underline">
                                    {{ $node['name'] }}
                                </span>
                            </button>
                        @endif

                    </div>

                    {{-- Size --}}
                    <div class="truncate text-right text-xs text-gray-500 dark:text-gray-400">
                        {{ $node['type'] === 'file' ? $node['size'] : '—' }}
                    </div>

                    {{-- Modified --}}
                    <div class="truncate text-right text-xs text-gray-500 dark:text-gray-400">
                        {{ $node['type'] === 'file' ? $node['modified'] : '—' }}
                    </div>

                    {{-- Actions --}}
                    <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false"
                        class="relative flex items-center justify-end">
                        {{-- Dropdown Trigger --}}
                        <button type="button" @click="open = !open" :aria-expanded="open" aria-label="File actions"
                            title="More actions"
                            class="inline-flex size-8 items-center justify-center rounded-lg
                                    text-gray-500 transition-colors
                                    hover:bg-gray-100 hover:text-gray-900
                                    focus:outline-none focus:ring-2 focus:ring-primary-500
                                    dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white">
                            <x-lucide-ellipsis-vertical class="size-4" />
                        </button>

                        {{-- Dropdown Menu --}}
                        <div x-cloak x-show="open" x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                            class="absolute right-0 top-full z-50 mt-1 w-48
                                    overflow-hidden rounded-xl border border-gray-200
                                    bg-white py-1 shadow-lg
                                    dark:border-gray-700 dark:bg-gray-800"
                            @click="open = false">

                            {{-- Download --}}
                            <button type="button" wire:click="downloadItem(@js($node['path']))"
                                wire:loading.attr="disabled" wire:target="downloadItem"
                                class="flex w-full items-center gap-3 px-3 py-2
                                        text-sm text-gray-700 transition-colors
                                        hover:bg-indigo-50 hover:text-indigo-600
                                        disabled:opacity-50
                                        dark:text-gray-300 dark:hover:bg-indigo-500/10
                                        dark:hover:text-indigo-400">
                                <x-lucide-download class="size-4" />
                                <span>Download</span>
                            </button>

                            {{-- Edit --}}
                            @if (
                                $node['type'] === 'file' &&
                                    in_array(strtolower($node['extension'] ?? ''),
                                        [
                                            'html',
                                            'htm',
                                            'css',
                                            'scss',
                                            'sass',
                                            'less',
                                            'js',
                                            'mjs',
                                            'cjs',
                                            'ts',
                                            'tsx',
                                            'jsx',
                                            'vue',
                                            'php',
                                            'phtml',
                                            'py',
                                            'json',
                                            'xml',
                                            'svg',
                                            'md',
                                            'txt',
                                            'yml',
                                            'yaml',
                                            'toml',
                                            'ini',
                                            'sql',
                                            'sh',
                                            'bash',
                                            'java',
                                            'c',
                                            'h',
                                            'cpp',
                                            'cs',
                                            'go',
                                            'rs',
                                            'rb',
                                            'dart',
                                            'kt',
                                            'swift',
                                        ],
                                        true))
                                <button type="button" wire:click="openFileEditor(@js($node['path']))"
                                    wire:loading.attr="disabled" wire:target="openFileEditor"
                                    class="flex w-full items-center gap-3 px-3 py-2
                                            text-sm text-gray-700 transition-colors
                                            hover:bg-blue-50 hover:text-blue-600
                                            disabled:opacity-50
                                            dark:text-gray-300 dark:hover:bg-blue-500/10
                                            dark:hover:text-blue-400">
                                    <x-lucide-pencil-line class="size-4" />
                                    <span>Edit</span>
                                </button>
                            @endif

                            {{-- Extract --}}
                            @if ($node['type'] === 'file' && strtolower($node['extension'] ?? '') === 'zip')
                                <button type="button" wire:click="extractArchive(@js($node['path']))"
                                    wire:loading.attr="disabled" wire:target="extractArchive"
                                    class="flex w-full items-center gap-3 px-3 py-2
                                            text-sm text-gray-700 transition-colors
                                            hover:bg-purple-50 hover:text-purple-600
                                            disabled:opacity-50
                                            dark:text-gray-300 dark:hover:bg-purple-500/10
                                            dark:hover:text-purple-400">
                                    <x-lucide-archive-restore class="size-4" />
                                    <span>Extract Archive</span>
                                </button>
                            @endif

                            {{-- Rename --}}
                            <button type="button" wire:click="startRename(@js($node['path']))"
                                wire:loading.attr="disabled" wire:target="startRename"
                                class="flex w-full items-center gap-3 px-3 py-2
                                        text-sm text-gray-700 transition-colors
                                        hover:bg-emerald-50 hover:text-emerald-600
                                        disabled:opacity-50
                                        dark:text-gray-300 dark:hover:bg-emerald-500/10
                                        dark:hover:text-emerald-400">
                                <x-lucide-text-cursor-input class="size-4" />
                                <span>Rename</span>
                            </button>

                            {{-- Copy --}}
                            <button type="button" wire:click="startTransfer(@js($node['path']), 'copy')"
                                wire:loading.attr="disabled" wire:target="startTransfer"
                                class="flex w-full items-center gap-3 px-3 py-2
                                        text-sm text-gray-700 transition-colors
                                        hover:bg-blue-50 hover:text-blue-600
                                        disabled:opacity-50
                                        dark:text-gray-300 dark:hover:bg-blue-500/10
                                        dark:hover:text-blue-400">
                                <x-lucide-copy class="size-4" />
                                <span>Copy</span>
                            </button>

                            {{-- Move --}}
                            <button type="button" wire:click="startTransfer(@js($node['path']), 'move')"
                                wire:loading.attr="disabled" wire:target="startTransfer"
                                class="flex w-full items-center gap-3 px-3 py-2
                                        text-sm text-gray-700 transition-colors
                                        hover:bg-amber-50 hover:text-amber-600
                                        disabled:opacity-50
                                        dark:text-gray-300 dark:hover:bg-amber-500/10
                                        dark:hover:text-amber-400">
                                <x-lucide-folder-input class="size-4" />
                                <span>Move</span>
                            </button>

                            {{-- Divider --}}
                            <div class="my-1 border-t border-gray-100 dark:border-gray-700"></div>

                            {{-- Delete --}}
                            <button type="button"
                                wire:click="deleteItem(@js($node['path']), @js($node['type']))"
                                wire:confirm="Yakin ingin menghapus {{ $node['name'] }}? {{ $node['type'] === 'folder' ? 'Seluruh isi folder juga akan dihapus.' : '' }}"
                                wire:loading.attr="disabled" wire:target="deleteItem"
                                class="flex w-full items-center gap-3 px-3 py-2
                                        text-sm text-red-600 transition-colors
                                        hover:bg-red-50 disabled:opacity-50
                                        dark:text-red-400 dark:hover:bg-red-500/10">
                                <x-lucide-trash-2 class="size-4" />
                                <span>Delete</span>
                            </button>

                        </div>
                    </div>

                </div>

            @empty

                <div class="flex flex-col items-center justify-center px-5 py-15 text-center">
                    <x-lucide-folder class="mb-3 size-10 text-gray-300 dark:text-gray-600" />

                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300">
                        Folder is empty
                    </p>

                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        There are no files or folders in this directory yet.
                    </p>
                </div>
            @endforelse

        </div>

        <div
            class="border-t border-gray-200 bg-gray-50 px-5 py-3 dark:border-gray-700 dark:bg-gray-700/30 absolute bottom-0 w-full">
            <p class="text-xs text-gray-500 dark:text-gray-400">
                {{ count($nodes) }} item(s) shown
            </p>
        </div>
    @endisland

</div>
