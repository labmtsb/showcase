<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectFileStreamerService
{
    /**
     * Stream project file to browser.
     */
    public function stream(
        Project $project,
        ?string $path = null
    ): StreamedResponse {

        $disk = Storage::disk('local');

        // Use project entry point when path is empty.
        $path = $path ?: $project->entry_point;

        // Normalize directory URL.
        if (str_ends_with($path, '/')) {
            $path .= 'index.html';
        }

        // Prevent directory traversal.
        $path = rawurldecode($path);

        abort_if(
            str_contains($path, "\0") ||
                str_contains($path, '\\') ||
                str_starts_with($path, '/') ||
                collect(explode('/', $path))->contains(
                    fn ($segment) => in_array($segment, ['.', '..'], true)
                ),
            404
        );

        // Allowed file extensions.
        $allowedExtensions = [
            'html',
            'htm',
            'css',
            'js',
            'mjs',
            'json',
            'xml',
            'txt',
            'png',
            'jpg',
            'jpeg',
            'gif',
            'svg',
            'webp',
            'ico',
            'woff',
            'woff2',
            'ttf',
            'otf',
            'mp4',
            'webm',
        ];

        $extension = strtolower(
            pathinfo($path, PATHINFO_EXTENSION)
        );

        abort_unless(
            in_array($extension, $allowedExtensions, true),
            404
        );

        // Build storage path from database values.
        $filePath = sprintf(
            'projects/%s/%s/%s',
            $project->user_id,
            $project->slug,
            $path
        );

        abort_unless($disk->exists($filePath), 404);

        $stream = $disk->readStream($filePath);

        abort_if($stream === false, 404);

        $mimeType = $disk->mimeType($filePath)
            ?: 'application/octet-stream';

        return response()->stream(
            function () use ($stream) {
                try {
                    fpassthru($stream);
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            },
            200,
            [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'inline',
                'X-Content-Type-Options' => 'nosniff',
                'Referrer-Policy' => 'no-referrer',
                'Cache-Control' => 'no-store',
            ]
        );
    }
}
