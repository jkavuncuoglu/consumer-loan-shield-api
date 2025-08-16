<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use Inertia\Response;

class ReportsController
{
    public function index(): Response
    {
        // Placeholder data for charts
        $chartData = [
            'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            'series' => [
                [10, 20, 15, 30, 25, 40],
            ],
        ];

        return Inertia::render('admin/Reports', [
            'title' => 'Reports',
            'chartData' => $chartData,
        ]);
    }
}
