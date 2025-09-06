<?php

namespace App\Domain\Admin\Settings\Presentation\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class DashboardController
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/Dashboard', [
            'title' => 'Admin Dashboard',
        ]);
    }
}
