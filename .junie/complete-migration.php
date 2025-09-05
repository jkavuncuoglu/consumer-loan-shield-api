<?php

/**
 * Complete Domain Migration Script
 * 
 * This script ensures all files are moved from app/Domains/* to app/Domain/*
 * and all references use the new Domain namespace
 */

class CompleteMigration
{
    private string $basePath;
    private int $movedFiles = 0;
    private int $fixedReferences = 0;

    public function __construct(string $basePath)
    {
        $this->basePath = $basePath;
    }

    public function execute(): void
    {
        echo "🚀 Starting complete domain migration...\n\n";

        // Step 1: Move any remaining files from Domains to Domain
        $this->moveRemainingFiles();

        // Step 2: Fix all namespace references
        $this->fixAllReferences();

        // Step 3: Update composer autoload
        $this->updateComposerAutoload();

        echo "\n✅ Migration completed!\n";
        echo "📁 Moved {$this->movedFiles} files\n";
        echo "🔧 Fixed {$this->fixedReferences} references\n";
    }

    private function moveRemainingFiles(): void
    {
        echo "📁 Moving remaining files from Domains to Domain...\n";

        $oldDomainsPath = "{$this->basePath}/app/Domains";
        $newDomainPath = "{$this->basePath}/app/Domain";

        if (!is_dir($oldDomainsPath)) {
            echo "  ℹ️  No old Domains directory found\n";
            return;
        }

        $this->moveDirectoryContents($oldDomainsPath, $newDomainPath);
    }

    private function moveDirectoryContents(string $source, string $destination): void
    {
        if (!is_dir($source)) {
            return;
        }

        $iterator = new DirectoryIterator($source);
        
        foreach ($iterator as $item) {
            if ($item->isDot()) {
                continue;
            }

            $sourcePath = $item->getPathname();
            $itemName = $item->getFilename();
            $destinationPath = $destination . '/' . $itemName;

            if ($item->isDir()) {
                // Check if destination context already exists
                if (is_dir($destinationPath)) {
                    echo "  ⚠️  Context {$itemName} already exists in Domain, merging...\n";
                    $this->mergeDirectories($sourcePath, $destinationPath);
                } else {
                    // Move entire context directory
                    if (!is_dir($destination)) {
                        mkdir($destination, 0755, true);
                    }
                    rename($sourcePath, $destinationPath);
                    echo "  ✅ Moved context: {$itemName}\n";
                    $this->movedFiles++;
                }
            } else {
                // Move individual file
                if (!is_dir($destination)) {
                    mkdir($destination, 0755, true);
                }
                rename($sourcePath, $destinationPath);
                echo "  ✅ Moved file: {$itemName}\n";
                $this->movedFiles++;
            }
        }
    }

    private function mergeDirectories(string $source, string $destination): void
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $relativePath = substr($item->getPathname(), strlen($source) + 1);
            $destinationPath = $destination . '/' . $relativePath;

            if ($item->isDir()) {
                if (!is_dir($destinationPath)) {
                    mkdir($destinationPath, 0755, true);
                }
            } else {
                if (!file_exists($destinationPath)) {
                    $destinationDir = dirname($destinationPath);
                    if (!is_dir($destinationDir)) {
                        mkdir($destinationDir, 0755, true);
                    }
                    rename($item->getPathname(), $destinationPath);
                    echo "    ✅ Merged file: {$relativePath}\n";
                    $this->movedFiles++;
                } else {
                    echo "    ⚠️  File already exists: {$relativePath}\n";
                }
            }
        }

        // Remove empty source directory
        $this->removeEmptyDirectories($source);
    }

    private function removeEmptyDirectories(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isDir() && $this->isDirectoryEmpty($item->getPathname())) {
                rmdir($item->getPathname());
            }
        }

        if ($this->isDirectoryEmpty($path)) {
            rmdir($path);
        }
    }

    private function isDirectoryEmpty(string $path): bool
    {
        return count(scandir($path)) === 2; // Only . and ..
    }

    private function fixAllReferences(): void
    {
        echo "\n🔧 Fixing all namespace references...\n";

        $directories = [
            'app',
            'routes',
            'config',
            'database',
            'tests'
        ];

        foreach ($directories as $dir) {
            $fullPath = "{$this->basePath}/{$dir}";
            if (is_dir($fullPath)) {
                $this->fixDirectoryReferences($fullPath);
            }
        }
    }

    private function fixDirectoryReferences(string $path): void
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (in_array($file->getExtension(), ['php'])) {
                $this->fixFileReferences($file->getPathname());
            }
        }
    }

    private function fixFileReferences(string $filePath): void
    {
        $content = file_get_contents($filePath);
        $originalContent = $content;

        // Fix namespace declarations
        $content = preg_replace('/namespace App\\\\Domains\\\\/', 'namespace App\\Domain\\', $content);

        // Fix use statements
        $content = preg_replace('/use App\\\\Domains\\\\/', 'use App\\Domain\\', $content);

        // Fix class references in strings (like route definitions)
        $content = preg_replace('/App\\\\Domains\\\\/', 'App\\Domain\\', $content);

        // Fix specific patterns for route files
        $content = preg_replace('/\'App\\\\Domains\\\\/', '\'App\\Domain\\', $content);
        $content = preg_replace('/"App\\\\Domains\\\\/', '"App\\Domain\\', $content);

        // Fix array references
        $content = preg_replace('/\[\'App\\\\Domains\\\\/', '[\'App\\Domain\\', $content);
        $content = preg_replace('/\["App\\\\Domains\\\\/', '["App\\Domain\\', $content);

        // Fix class references with single backslash (for route definitions)
        $content = preg_replace('/\\\\App\\\\Domains\\\\/', '\\App\\Domain\\', $content);

        if ($content !== $originalContent) {
            file_put_contents($filePath, $content);
            $relativePath = str_replace($this->basePath . '/', '', $filePath);
            echo "  ✅ Fixed references in: {$relativePath}\n";
            $this->fixedReferences++;
        }
    }

    private function updateComposerAutoload(): void
    {
        echo "\n📦 Updating composer autoload...\n";
        
        $output = shell_exec("cd {$this->basePath} && composer dump-autoload 2>&1");
        
        if (strpos($output, 'Generated autoload files') !== false) {
            echo "  ✅ Composer autoload updated successfully\n";
        } else {
            echo "  ⚠️  Composer autoload update output: {$output}\n";
        }
    }

    public function cleanupOldDirectory(): void
    {
        $oldDomainsPath = "{$this->basePath}/app/Domains";
        
        if (is_dir($oldDomainsPath) && $this->isDirectoryEmpty($oldDomainsPath)) {
            rmdir($oldDomainsPath);
            echo "🗑️  Removed empty Domains directory\n";
        } elseif (is_dir($oldDomainsPath)) {
            echo "⚠️  Domains directory still contains files - manual review needed\n";
        }
    }
}

// Run the migration
if (php_sapi_name() === 'cli') {
    $basePath = dirname(__DIR__);
    $migration = new CompleteMigration($basePath);
    $migration->execute();
    $migration->cleanupOldDirectory();
}