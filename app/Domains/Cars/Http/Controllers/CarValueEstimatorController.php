<?php

namespace App\Domains\Cars\Http\Controllers;

use App\Domains\Cars\CarValueEstimatorService;
use App\Domains\Cars\Http\Requests\EstimateRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CarValueEstimatorController extends Controller
{
    public function __construct(private readonly CarValueEstimatorService $service)
    {
    }

    public function create(): Response
    {
        return Inertia::render('application/application/tools/CarValueEstimator', [
            'result' => null,
        ]);
    }

    public function store(EstimateRequest $request): Response|RedirectResponse
    {
        $validated = $request->validated();
        $result = $this->service->estimate($validated);

        return Inertia::render('application/tools/CarValueEstimator', [
            'result' => $result,
            'last_inputs' => $validated,
        ]);
    }
}
