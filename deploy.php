<?php
namespace Deployer;

require 'recipe/laravel.php';

// Config

set('repository', 'git@github.com:jkavucnuoglu/consumerLoanShieldAuto.git');

add('shared_files', ['.env']);
add('shared_dirs', ['storage', 'bootstrap/cache']);
add('writable_dirs', []);

// Hosts

host('gce')
    ->set('hostname', '35.208.153.233')
    ->set('identity_file', '~/.ssh/id_ed25519')
    ->set('remote_user', 'jkavuncuoglu')
    ->set('deploy_path', '/var/www/consumerloanshield')
    ->set('forward_agent', true);



// npm build
task('deploy:npm_build', function () {
    run('cd {{release_path}} && npm install --legacy-peer-deps'); // install dependencies
    run('cd {{release_path}} && npm run build'); // run build
})->desc('Build frontend assets');


// migrate
task('deploy:artisan_migrate', function () {
    // Run migrations
    run('cd {{release_path}} && php artisan migrate --force');

    // Run seeders (optional, only if needed)
    run('cd {{release_path}} && php artisan db:seed --force');
});

// Hooks
after('deploy:vendors', 'deploy:npm_build');
after('deploy:npm_build', 'deploy:artisan_migrate');
after('deploy:failed', 'deploy:unlock');
