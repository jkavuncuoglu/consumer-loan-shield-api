<?php
namespace Deployer;

require 'recipe/laravel.php';

// Config

set('repository', 'git@github.com:jkavucnuoglu/consumerLoanShieldAuto.git');

add('shared_files', []);
add('shared_dirs', []);
add('writable_dirs', []);

// Hosts

host('gce')
    ->set('hostname', '35.208.153.233')
    ->set('identity_file', '~/.ssh/google_compute_engine')
    ->set('remote_user', 'jkavuncuoglu')
    ->set('deploy_path', '/var/www/consumerloanshield');

// Hooks

after('deploy:failed', 'deploy:unlock');
