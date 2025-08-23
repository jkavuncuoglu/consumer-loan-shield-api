<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as ParentVerifyCsrfTokenMiddleware;

class VerifyCsrfToken extends ParentVerifyCsrfTokenMiddleware
{
    protected $except = [
        'stripe/*',
    ];
}
