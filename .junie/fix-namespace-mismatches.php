<?php

/**
 * Fix Namespace Mismatches Script
 * 
 * This script fixes namespace declarations in files to match their actual locations
 */

class NamespaceFixer
{
    private string $basePath;
    private int $fixedFiles = 0;

    public function __construct(string $basePath)
    {
        $this->basePath = $basePath;
    }

    public function fixNamespaces(): void
    {
        echo "🔧 Fixing namespace mismatches...\n\n";

        $domainPath = "{$this->basePath}/app/Domain";
        
        if (!is_dir($domainPath)) {
            echo "❌ Domain directory not found\n";
            return;
        }

        $this->processDirectory($domainPath);

        echo "\n✅ Fixed namespaces in {$this->fixedFiles} files\n";
    }

    private function processDirectory(string $path): void
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() === 'php') {
                $this->fixFileNamespace($file->getPathname());
            }
        }
    }

    private function fixFileNamespace(string $filePath): void
    {
        $content = file_get_contents($filePath);
        $originalContent = $content;

        // Calculate the expected namespace based on file path
        $expectedNamespace = $this->calculateExpectedNamespace($filePath);
        
        if (!$expectedNamespace) {
            return;
        }

        // Find current namespace declaration
        if (preg_match('/^namespace\s+([^;]+);/m', $content, $matches)) {
            $currentNamespace = trim($matches[1]);
            
            if ($currentNamespace !== $expectedNamespace) {
                $content = preg_replace(
                    '/^namespace\s+[^;]+;/m',
                    "namespace {$expectedNamespace};",
                    $content
                );
                
                if ($content !== $originalContent) {
                    file_put_contents($filePath, $content);
                    $relativePath = str_replace($this->basePath . '/', '', $filePath);
                    echo "  ✅ Fixed namespace in: {$relativePath}\n";
                    echo "     {$currentNamespace} → {$expectedNamespace}\n";
                    $this->fixedFiles++;
                }
            }
        }
    }

    private function calculateExpectedNamespace(string $filePath): ?string
    {
        // Remove base path and app/ prefix
        $relativePath = str_replace($this->basePath . '/app/', '', $filePath);
        
        // Remove file extension
        $relativePath = preg_replace('/\.php$/', '', $relativePath);
        
        // Convert path separators to namespace separators
        $namespace = str_replace('/', '\\', $relativePath);
        
        // Remove the class name (last part)
        $parts = explode('\\', $namespace);
        array_pop($parts);
        
        if (empty($parts)) {
            return null;
        }
        
        return 'App\\' . implode('\\', $parts);
    }
}

// Run the fixer
if (php_sapi_name() === 'cli') {
    $basePath = dirname(__DIR__);
    $fixer = new NamespaceFixer($basePath);
    $fixer->fixNamespaces();
}