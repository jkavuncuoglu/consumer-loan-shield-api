<?php
namespace Deployer;

require 'recipe/laravel.php';

// Config
set('repository', 'git@github.com:jkavucnuoglu/consumerLoanShieldAuto.git');

// Shared & writable dirs
add('shared_files', ['.env']);
add('shared_dirs', ['storage']);
add('writable_dirs', ['storage', 'bootstrap/cache']);

// Hosts
host('gce')
    ->set('hostname', '35.208.153.233')
    ->set('identity_file', '~/.ssh/id_ed25519')
    ->set('remote_user', 'jkavuncuoglu')
    ->set('deploy_path', '/var/www/consumerloanshield')
    ->set('forward_agent', true);

// npm build
task('deploy:npm_build', function () {
    run('cd {{release_path}} && npm install --legacy-peer-deps');
    run('cd {{release_path}} && npm run build');
})->desc('Build frontend assets');

// migrate
task('deploy:artisan_migrate', function () {
    run('cd {{release_path}} && php artisan migrate --force');
    run('cd {{release_path}} && php artisan db:seed --force');
});

// storage symlink
task('deploy:storage_link', function () {
    run('cd {{release_path}} && php artisan storage:link');
})->desc('Create storage symlink');

// fix permissions
task('deploy:fix_permissions', function () {
    run('chown -R www-data:www-data {{deploy_path}}/shared/storage {{deploy_path}}/shared/bootstrap/cache');
    run('chmod -R ug+rwX {{deploy_path}}/shared/storage {{deploy_path}}/shared/bootstrap/cache');
})->desc('Fix storage & cache permissions');

// clear & warm caches
task('deploy:artisan_optimize', function () {
    run('cd {{release_path}} && php artisan config:clear');
    run('cd {{release_path}} && php artisan route:clear');
    run('cd {{release_path}} && php artisan view:clear');
    run('cd {{release_path}} && php artisan event:clear');
    run('cd {{release_path}} && php artisan optimize');
})->desc('Clear and optimize caches');

// Maintenance mode (zero downtime)
task('artisan:down', function () {
    run('cd {{release_path}} && php artisan down --render="errors::503" --retry=60');
})->desc('Enable maintenance mode');

task('artisan:up', function () {
    run('cd {{release_path}} && php artisan up');
})->desc('Disable maintenance mode');

// Queue handling
task('queue:restart', function () {
    run('cd {{release_path}} && php artisan queue:restart');
})->desc('Restart Laravel queue workers');

// Hooks
before('deploy:symlink', 'artisan:down');       // Enable maintenance before switching
after('deploy:symlink', 'deploy:storage_link');
after('deploy:symlink', 'deploy:fix_permissions');
after('deploy:symlink', 'deploy:artisan_optimize');
after('deploy:symlink', 'artisan:up');          // Disable maintenance after release
after('deploy:symlink', 'queue:restart');       // Restart queues
after('deploy:failed', 'deploy:unlock');
