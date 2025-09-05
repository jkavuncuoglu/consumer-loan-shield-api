<?php

/**
 * Domain Migration Validation Script
 * 
 * This script validates that the migration from app/Domains/* to app/Domain/* 
 * was successful and it's safe to remove the old directory
 */

class MigrationValidator
{
    private string $basePath;
    private array $issues = [];
    private array $warnings = [];

    public function __construct(string $basePath)
    {
        $this->basePath = $basePath;
    }

    public function validate(): bool
    {
        echo "🔍 Validating domain migration...\n\n";

        // 1. Check service providers are registered correctly
        $this->validateServiceProviders();

        // 2. Check for old namespace references
        $this->checkForOldNamespaceReferences();

        // 3. Validate application can boot
        $this->validateApplicationBoot();

        // 4. Check routes are working
        $this->validateRoutes();

        // 5. Check for any remaining references to old structure
        $this->checkForOldStructureReferences();

        // Report results
        $this->reportResults();

        return empty($this->issues);
    }

    private function validateServiceProviders(): void
    {
        echo "📋 Checking service providers...\n";
        
        $providersFile = "{$this->basePath}/bootstrap/providers.php";
        if (!file_exists($providersFile)) {
            $this->issues[] = "Service providers file not found: {$providersFile}";
            return;
        }

        $content = file_get_contents($providersFile);
        
        // Check for new Domain service providers
        $expectedProviders = [
            'App\\Domain\\Cars\\CarsServiceProvider',
            'App\\Domain\\Loans\\LoansServiceProvider',
            'App\\Domain\\Garage\\GarageServiceProvider',
            'App\\Domain\\Billing\\BillingServiceProvider',
            'App\\Domain\\Content\\ContentServiceProvider',
            'App\\Domain\\Media\\MediaServiceProvider',
            'App\\Domain\\Admin\\AdminServiceProvider',
            'App\\Domain\\Vehicles\\VehiclesServiceProvider',
            'App\\Domain\\Waitlist\\WaitlistServiceProvider',
            'App\\Domain\\Editorial\\EditorialServiceProvider',
            'App\\Domain\\CallToAction\\CallToActionServiceProvider',
            'App\\Domain\\SocialPublishing\\SocialPublishingServiceProvider',
        ];

        foreach ($expectedProviders as $provider) {
            if (strpos($content, $provider) === false) {
                $this->issues[] = "Missing service provider: {$provider}";
            } else {
                echo "  ✅ {$provider}\n";
            }
        }

        // Check for old Domains references
        if (strpos($content, 'App\\Domains\\') !== false) {
            $this->warnings[] = "Old 'App\\Domains\\' references found in service providers";
        }
    }

    private function checkForOldNamespaceReferences(): void
    {
        echo "\n🔍 Checking for old namespace references...\n";
        
        $directories = [
            'app/Domain',
            'routes',
            'config',
            'resources/js'
        ];

        foreach ($directories as $dir) {
            $this->scanDirectoryForOldReferences("{$this->basePath}/{$dir}");
        }
    }

    private function scanDirectoryForOldReferences(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (in_array($file->getExtension(), ['php', 'js', 'vue', 'ts'])) {
                $content = file_get_contents($file->getPathname());
                
                // Check for old namespace references
                if (preg_match('/App\\\\Domains\\\\/', $content)) {
                    $relativePath = str_replace($this->basePath . '/', '', $file->getPathname());
                    $this->warnings[] = "Old namespace reference found in: {$relativePath}";
                }
            }
        }
    }

    private function validateApplicationBoot(): void
    {
        echo "\n🚀 Validating application boot...\n";
        
        $output = shell_exec("cd {$this->basePath} && php artisan --version 2>&1");
        
        if (strpos($output, 'Laravel Framework') !== false) {
            echo "  ✅ Application boots successfully\n";
        } else {
            $this->issues[] = "Application failed to boot: {$output}";
        }
    }

    private function validateRoutes(): void
    {
        echo "\n🛣️  Validating routes...\n";
        
        $output = shell_exec("cd {$this->basePath} && php artisan route:list 2>&1");
        
        if (strpos($output, 'Exception') !== false || strpos($output, 'Error') !== false) {
            $this->issues[] = "Route loading failed: {$output}";
        } else {
            echo "  ✅ Routes loaded successfully\n";
            
            // Check for specific domain routes
            if (strpos($output, 'car-value-estimator') !== false) {
                echo "  ✅ Cars domain routes found\n";
            }
            if (strpos($output, 'loan-analyzer') !== false) {
                echo "  ✅ Loans domain routes found\n";
            }
        }
    }

    private function checkForOldStructureReferences(): void
    {
        echo "\n📁 Checking for references to old structure...\n";
        
        // Check composer.json for autoload references
        $composerFile = "{$this->basePath}/composer.json";
        if (file_exists($composerFile)) {
            $content = file_get_contents($composerFile);
            if (strpos($content, 'app/Domains') !== false) {
                $this->warnings[] = "composer.json may contain references to old Domains structure";
            }
        }

        // Check for any hardcoded paths
        $configFiles = glob("{$this->basePath}/config/*.php");
        foreach ($configFiles as $configFile) {
            $content = file_get_contents($configFile);
            if (strpos($content, 'app/Domains') !== false) {
                $relativePath = str_replace($this->basePath . '/', '', $configFile);
                $this->warnings[] = "Old path reference found in: {$relativePath}";
            }
        }
    }

    private function reportResults(): void
    {
        echo "\n" . str_repeat("=", 60) . "\n";
        echo "📊 VALIDATION RESULTS\n";
        echo str_repeat("=", 60) . "\n";

        if (empty($this->issues) && empty($this->warnings)) {
            echo "🎉 SUCCESS: Migration validation passed!\n";
            echo "✅ All domains are using the new structure\n";
            echo "✅ No critical issues found\n";
            echo "✅ Safe to remove old app/Domains directory\n";
        } else {
            if (!empty($this->issues)) {
                echo "❌ CRITICAL ISSUES FOUND:\n";
                foreach ($this->issues as $issue) {
                    echo "  • {$issue}\n";
                }
                echo "\n";
            }

            if (!empty($this->warnings)) {
                echo "⚠️  WARNINGS:\n";
                foreach ($this->warnings as $warning) {
                    echo "  • {$warning}\n";
                }
                echo "\n";
            }

            if (!empty($this->issues)) {
                echo "❌ DO NOT remove old Domains directory yet!\n";
                echo "   Fix the critical issues first.\n";
            } else {
                echo "⚠️  You may proceed with caution.\n";
                echo "   Review warnings and test thoroughly.\n";
            }
        }

        echo "\n";
    }

    public function getRemovalCommand(): string
    {
        return "rm -rf {$this->basePath}/app/Domains";
    }
}

// Run validation
if (php_sapi_name() === 'cli') {
    $basePath = dirname(__DIR__);
    $validator = new MigrationValidator($basePath);
    
    $isValid = $validator->validate();
    
    if ($isValid) {
        echo "🗑️  To remove the old Domains directory, run:\n";
        echo "   " . $validator->getRemovalCommand() . "\n\n";
        echo "⚠️  RECOMMENDATION: Test your application thoroughly before removal!\n";
    }
    
    exit($isValid ? 0 : 1);
}