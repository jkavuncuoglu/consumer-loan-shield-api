<?php

/**
 * Fix Remaining References Script
 * 
 * This script fixes all remaining references to the old app/Domains structure
 */

class ReferencesFixer
{
    private string $basePath;
    private int $fixedFiles = 0;

    public function __construct(string $basePath)
    {
        $this->basePath = $basePath;
    }

    public function fixAllReferences(): void
    {
        echo "🔧 Fixing remaining old namespace references...\n\n";

        // Fix service providers first
        $this->fixServiceProviders();

        // Fix all PHP files
        $this->fixPhpFiles();

        // Fix route files
        $this->fixRouteFiles();

        // Fix config files
        $this->fixConfigFiles();

        echo "\n✅ Fixed references in {$this->fixedFiles} files\n";
    }

    private function fixServiceProviders(): void
    {
        echo "📋 Fixing service providers...\n";
        
        $providersFile = "{$this->basePath}/bootstrap/providers.php";
        if (file_exists($providersFile)) {
            $content = file_get_contents($providersFile);
            $originalContent = $content;

            // Remove legacy providers that are duplicated
            $content = preg_replace('/\s*\/\/\s*Legacy providers.*?\n.*?\\\\App\\\\Domains\\\\.*?\n.*?\\\\App\\\\Domains\\\\.*?\n/s', '', $content);
            
            if ($content !== $originalContent) {
                file_put_contents($providersFile, $content);
                echo "  ✅ Fixed bootstrap/providers.php\n";
                $this->fixedFiles++;
            }
        }
    }

    private function fixPhpFiles(): void
    {
        echo "🔍 Fixing PHP files...\n";
        
        $directories = [
            'app/Domain',
            'routes'
        ];

        foreach ($directories as $dir) {
            $this->fixDirectoryFiles("{$this->basePath}/{$dir}", ['php']);
        }
    }

    private function fixRouteFiles(): void
    {
        echo "🛣️  Fixing route files...\n";
        
        $this->fixDirectoryFiles("{$this->basePath}/routes", ['php']);
    }

    private function fixConfigFiles(): void
    {
        echo "⚙️  Fixing config files...\n";
        
        $this->fixDirectoryFiles("{$this->basePath}/config", ['php']);
    }

    private function fixDirectoryFiles(string $path, array $extensions): void
    {
        if (!is_dir($path)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (in_array($file->getExtension(), $extensions)) {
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

        if ($content !== $originalContent) {
            file_put_contents($filePath, $content);
            $relativePath = str_replace($this->basePath . '/', '', $filePath);
            echo "  ✅ Fixed {$relativePath}\n";
            $this->fixedFiles++;
        }
    }
}

// Run the fixes
if (php_sapi_name() === 'cli') {
    $basePath = dirname(__DIR__);
    $fixer = new ReferencesFixer($basePath);
    $fixer->fixAllReferences();
}