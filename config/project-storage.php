
<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Storage Limit
    |--------------------------------------------------------------------------
    |
    | Batas penyimpanan untuk setiap member dalam MB.
    | Admin tidak dibatasi, tetapi penggunaan storage tetap dihitung.
    |
    */
    'limit_mb' => (int) env('PROJECT_STORAGE_LIMIT_MB', 128),

    /*
    |--------------------------------------------------------------------------
    | Storage Directory
    |--------------------------------------------------------------------------
    |
    | Lokasi folder penyimpanan proyek di dalam disk local.
    | Contoh:
    | storage/app/private/projects/{user_id}/
    |
    */
    'directory' => 'projects',

    /*
    |--------------------------------------------------------------------------
    | Redis Cache
    |--------------------------------------------------------------------------
    |
    | Cache untuk counter penggunaan storage.
    |
    */
    'cache_store' => 'redis',

    'cache_ttl' => 300,

    'cache_prefix' => 'project-storage',
];
