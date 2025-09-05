<?php

/**
 * Namespace Update Script
 * 
 * Updates all namespace references from app/Domains/* to app/Domain/*
 * and fixes the DDD layer structure namespaces
 */

class NamespaceUpdater
{
    private string $basePath;
    private array $domains = [
        'Garage', 'Billing', 'Content', 'Media', 'Admin', 
        'Vehicles', 'Waitlist', 'Editorial', 'CallToAction', 'SocialPublishing'
    ];

    public function __construct(string $basePath)
    {
        $this->basePath = $basePath;
    }

    public function updateNamespaces(): void
    {
        echo "Starting namespace updates...\n";

        foreach ($this->domains as $domain) {
            echo "\nUpdating {$domain} domain namespaces...\n";
            $this->updateDomainNamespaces($domain);
        }

        echo "\nNamespace updates completed!\n";
    }

    private function updateDomainNamespaces(string $domain): void
    {
        $domainPath = "{$this->basePath}/app/Domain/{$domain}";
        
        if (!is_dir($domainPath)) {
            echo "  - {$domain} domain not found, skipping...\n";
            return;
        }

        // Update namespaces in all PHP files
        $this->updatePhpFiles($domainPath, $domain);
        
        echo "  - {$domain} namespaces updated\n";
    }

    private function updatePhpFiles(string $path, string $domain): void
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() === 'php') {
                $this->updateFileNamespaces($file->getPathname(), $domain);
            }
        }
    }

    private function updateFileNamespaces(string $filePath, string $domain): void
    {
        $content = file_get_contents($filePath);
        $originalContent = $content;

        // Get the relative path from domain root to determine the correct namespace
        $domainPath = "{$this->basePath}/app/Domain/{$domain}";
        $relativePath = str_replace($domainPath . '/', '', dirname($filePath));
        
        // Skip if it's the domain root
        if ($relativePath === dirname($filePath)) {
            $relativePath = '';
        }

        // Build the correct namespace
        $namespaceParts = ['App', 'Domain', $domain];
        if ($relativePath && $relativePath !== '.') {
            $pathParts = explode('/', $relativePath);
            $namespaceParts = array_merge($namespaceParts, $pathParts);
        }
        $correctNamespace = implode('\\', $namespaceParts);

        // Update old Domains namespace to Domain
        $content = preg_replace(
            '/namespace App\\\\Domains\\\\' . $domain . '(.*?);/',
            'namespace App\\Domain\\' . $domain . '$1;',
            $content
        );

        // Update use statements
        $content = preg_replace(
            '/use App\\\\Domains\\\\' . $domain . '\\\\/',
            'use App\\Domain\\' . $domain . '\\',
            $content
        );

        // Update specific namespace if we can determine the correct one
        if (strpos($content, 'namespace App\\Domain\\' . $domain . ';') !== false && $relativePath && $relativePath !== '.') {
            $content = str_replace(
                'namespace App\\Domain\\' . $domain . ';',
                'namespace ' . $correctNamespace . ';',
                $content
            );
        }

        // Save if changed
        if ($content !== $originalContent) {
            file_put_contents($filePath, $content);
        }
    }
}

// Run the namespace updates
if (php_sapi_name() === 'cli') {
    $basePath = dirname(__DIR__);
    $updater = new NamespaceUpdater($basePath);
    $updater->updateNamespaces();
}