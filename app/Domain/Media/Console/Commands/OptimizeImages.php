<?php

namespace App\Domain\Media\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Spatie\LaravelImageOptimizer\Facades\ImageOptimizer;

class OptimizeImages extends Command
{
    protected $signature = 'images:optimize {--path= : Directory to optimize (defaults to public/storage and storage/app/public)}';

    protected $description = 'Optimize images (jpeg, png, gif, svg) using spatie/laravel-image-optimizer';

    public function handle(): int
    {
        $paths = [];

        if ($this->option('path')) {
            $paths[] = base_path(trim($this->option('path')));
        } else {
            $paths[] = public_path('storage');
            $paths[] = storage_path('app/public');
            $paths[] = public_path('images');
        }

        $extensions = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp'];

        $count = 0;

        foreach ($paths as $dir) {
            if (! $dir || ! is_dir($dir)) {
                continue;
            }
            $this->info("Optimizing images in: {$dir}");

            $files = File::allFiles($dir);
            foreach ($files as $file) {
                if (! in_array(strtolower($file->getExtension()), $extensions, true)) {
                    continue;
                }

                try {
                    ImageOptimizer::optimize($file->getPathname());
                    $count++;
                } catch (\Throwable $e) {
                    $this->warn("Failed to optimize {$file->getFilename()}: {$e->getMessage()}");
                }
            }
        }

        $this->info("Optimization completed. Files processed: {$count}");

        return self::SUCCESS;
    }
}
