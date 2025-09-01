<?php

return [
    // Store media on local filesystem by default (public disk),
    // or respect MEDIA_DISK/FILESYSTEM_DISK if provided.
    'disk_name' => env('MEDIA_DISK', 'media'),

    // Use original file names where possible
    'file_namer' => Spatie\MediaLibrary\Support\FileNamer\DefaultFileNamer::class,

    // Keep default conversions disabled unless explicitly used
    'enable_vapor_uploads' => false,

    // Preserve original -> no conversions here
    'media_model' => Spatie\MediaLibrary\MediaCollections\Models\Media::class,

    'queue_connection_name' => env('QUEUE_CONNECTION', null),

    // Responsive images configuration
    'responsive_images' => [
        // Force fixed widths 300/600/1200 via our calculator
        'width_calculator' => App\Support\Media\FixedWidthsCalculator::class,
        // Default tiny placeholder disabled; we handle placeholders via UI spinner
        'use_tiny_placeholders' => false,
    ],
];
