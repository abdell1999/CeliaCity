<?php

declare(strict_types=1);

return [
    'disk' => env('MEDIA_DISK', 'public'),
    'max_image_bytes' => (int) env('MEDIA_MAX_IMAGE_BYTES', 8 * 1024 * 1024), // 8 MiB
    'allowed_image_mimes' => ['image/jpeg', 'image/png', 'image/webp', 'image/avif'],
    'thumbnail_width' => 640,
    'webp_quality' => 82,
    'max_dimension' => 2400,
];
