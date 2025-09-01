<?php

namespace App\Support\Media;

use Illuminate\Support\Collection;
use Spatie\MediaLibrary\ResponsiveImages\WidthCalculator\WidthCalculator;

/**
 * Returns fixed responsive widths [300, 600, 1200] px,
 * filtered to not exceed original image width.
 */
class FixedWidthsCalculator implements WidthCalculator
{
    public function calculateWidthsFromFile(string $imagePath): Collection
    {
        [$width, $height] = @getimagesize($imagePath) ?: [0, 0];
        return $this->calculateWidths(0, (int)$width, (int)$height);
    }

    public function calculateWidths(int $fileSize, int $width, int $height): Collection
    {
        $candidates = collect([300, 600, 1200]);
        if ($width > 0) {
            $candidates = $candidates->filter(fn ($w) => $w <= $width)->values();
        }
        // Ensure at least one width exists
        if ($candidates->isEmpty()) {
            $candidates = collect([$width > 0 ? $width : 300]);
        }
        return $candidates;
    }
}
