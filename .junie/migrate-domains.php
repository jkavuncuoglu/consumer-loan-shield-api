<?php

/**
 * Domain Migration Script
 * 
 * This script helps migrate domains from app/Domains/* to app/Domain/* 
 * with proper DDD structure
 */

class DomainMigrator
{
    private string $basePath;
    private array $domainsToMigrate = [
        'Garage',
        'Billing', 
        'Content',
        'Media',
        'Admin',
        'Vehicles',
        'Waitlist',
        'Editorial',
        'CallToAction',
        'SocialPublishing'
    ];

    public function __construct(string $basePath)
    {
        $this->basePath = $basePath;
    }

    public function migrate(): void
    {
        echo "Starting domain migration...\n";

        foreach ($this->domainsToMigrate as $domain) {
            echo "\nMigrating {$domain} domain...\n";
            $this->migrateDomain($domain);
        }

        echo "\nMigration completed!\n";
        echo "Next steps:\n";
        echo "1. Update namespace references in all files\n";
        echo "2. Register new service providers in bootstrap/providers.php\n";
        echo "3. Test all functionality\n";
        echo "4. Remove old app/Domains directory when confirmed working\n";
    }

    private function migrateDomain(string $domain): void
    {
        $oldPath = "{$this->basePath}/app/Domains/{$domain}";
        $newPath = "{$this->basePath}/app/Domain/{$domain}";

        if (!is_dir($oldPath)) {
            echo "  - {$domain} domain not found, skipping...\n";
            return;
        }

        // Create new DDD structure
        $this->createDDDStructure($newPath);

        // Migrate existing files
        $this->migrateExistingFiles($oldPath, $newPath);

        // Create service provider if not exists
        $this->createServiceProvider($domain, $newPath);

        echo "  - {$domain} domain migrated successfully\n";
    }

    private function createDDDStructure(string $path): void
    {
        $directories = [
            'Domain/Entities',
            'Domain/ValueObjects', 
            'Domain/Aggregates',
            'Domain/Services',
            'Domain/Events',
            'Domain/Repositories',
            'Application/UseCases',
            'Application/Commands',
            'Application/Queries', 
            'Application/Handlers',
            'Application/DTOs',
            'Application/Services',
            'Infrastructure/Repositories',
            'Infrastructure/Migrations',
            'Infrastructure/Models',
            'Infrastructure/Clients',
            'Infrastructure/Mappers',
            'Presentation/Http/Controllers',
            'Presentation/Http/Requests',
            'Presentation/Http/Resources',
            'Presentation/Console/Commands',
            'Presentation/Jobs'
        ];

        foreach ($directories as $dir) {
            $fullPath = "{$path}/{$dir}";
            if (!is_dir($fullPath)) {
                mkdir($fullPath, 0755, true);
            }
        }
    }

    private function migrateExistingFiles(string $oldPath, string $newPath): void
    {
        // Map old structure to new structure
        $mappings = [
            'Http/Controllers' => 'Presentation/Http/Controllers',
            'Http/Requests' => 'Presentation/Http/Requests', 
            'Http/Resources' => 'Presentation/Http/Resources',
            'Models' => 'Infrastructure/Models',
            'Database/migrations' => 'Infrastructure/Migrations',
            'Console/Commands' => 'Presentation/Console/Commands',
            'Jobs' => 'Presentation/Jobs'
        ];

        foreach ($mappings as $oldDir => $newDir) {
            $oldDirPath = "{$oldPath}/{$oldDir}";
            $newDirPath = "{$newPath}/{$newDir}";

            if (is_dir($oldDirPath)) {
                $this->copyDirectory($oldDirPath, $newDirPath);
            }
        }

        // Move service files to appropriate layers
        $this->moveServiceFiles($oldPath, $newPath);
    }

    private function copyDirectory(string $source, string $destination): void
    {
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $target = $destination . DIRECTORY_SEPARATOR . $iterator->getSubPathName();
            
            if ($item->isDir()) {
                if (!is_dir($target)) {
                    mkdir($target, 0755, true);
                }
            } else {
                copy($item, $target);
            }
        }
    }

    private function moveServiceFiles(string $oldPath, string $newPath): void
    {
        // Look for service files and move them to Domain/Services
        $files = glob("{$oldPath}/*Service.php");
        
        foreach ($files as $file) {
            $filename = basename($file);
            $destination = "{$newPath}/Domain/Services/{$filename}";
            copy($file, $destination);
        }
    }

    private function createServiceProvider(string $domain, string $path): void
    {
        $serviceProviderPath = "{$path}/{$domain}ServiceProvider.php";
        
        if (file_exists($serviceProviderPath)) {
            return; // Already exists
        }

        $template = $this->getServiceProviderTemplate($domain);
        file_put_contents($serviceProviderPath, $template);
    }

    private function getServiceProviderTemplate(string $domain): string
    {
        return "<?php

namespace App\\Domain\\{$domain};

use Illuminate\\Support\\ServiceProvider;

class {$domain}ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register domain services, repositories, and use cases here
    }

    public function boot(): void
    {
        // Load migrations
        \$this->loadMigrationsFrom(__DIR__ . '/Infrastructure/Migrations');

        // Load routes if they exist
        if (file_exists(__DIR__ . '/Presentation/Http/routes.php')) {
            \$this->loadRoutesFrom(__DIR__ . '/Presentation/Http/routes.php');
        }

        // Register console commands if any
        if (\$this->app->runningInConsole()) {
            // Register console commands here when needed
        }
    }
}
";
    }
}

// Run the migration
if (php_sapi_name() === 'cli') {
    $basePath = dirname(__DIR__);
    $migrator = new DomainMigrator($basePath);
    $migrator->migrate();
}