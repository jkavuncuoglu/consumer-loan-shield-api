<?php

namespace App\Domain\Admin\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class AccessControlController extends Controller
{
    /**
     * Render the Access Control admin page.
     */
    public function index(): Response
    {
        return Inertia::render('admin/AccessControl');
    }
}
