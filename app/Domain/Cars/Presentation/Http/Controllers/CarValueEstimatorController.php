<?php

namespace App\Domain\Cars\Presentation\Http\Controllers;

use App\Domain\Cars\Application\UseCases\EstimateCarValueUseCase;
use App\Domain\Cars\Application\DTOs\CarValueEstimationRequest;
use App\Domain\Cars\Presentation\Http\Requests\EstimateRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CarValueEstimatorController extends Controller
{
    public function __construct(
        private readonly EstimateCarValueUseCase $estimateCarValueUseCase
    ) {
    }

    public function create(): Response
    {
        return Inertia::render('application/tools/CarValueEstimator', [
            'result' => null,
        ]);
    }

    public function store(EstimateRequest $request): Response|RedirectResponse
    {
        $validated = $request->validated();
        $estimationRequest = CarValueEstimationRequest::fromArray($validated);
        $result = $this->estimateCarValueUseCase->execute($estimationRequest);

        return Inertia::render('application/tools/CarValueEstimator', [
            'result' => $result->toArray(),
            'last_inputs' => $validated,
        ]);
    }
}