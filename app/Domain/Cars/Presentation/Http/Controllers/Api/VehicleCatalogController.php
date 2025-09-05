<?php

namespace App\Domain\Cars\Presentation\Http\Controllers\Api;

use App\Domain\Cars\Queries\GetTrimValues;
use App\Domain\Cars\Models\CarMake;
use App\Domain\Cars\Models\CarModel;
use App\Domain\Cars\Models\CarModelYear;
use App\Domain\Cars\Models\CarTrims;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VehicleCatalogController extends Controller
{
    /**
     * GET /api/vehicles
     * Alias for makes(): returns available makes. Helps avoid 404s for generic "get vehicles" calls.
     */
    public function index(Request $request): JsonResponse
    {
        return $this->makes($request);
    }

    /**
     * GET /api/vehicles/makes
     * Return available makes.
     */
    public function makes(Request $request): JsonResponse
    {
        $q = CarMake::query()->orderBy('name');
        $year = $request->integer('year');
        // Optional: filter by has models/years and specific year if provided
        if ($year) {
            $q->whereHas('models.years', fn ($y) => $y->where('year', $year));
        } elseif ($request->boolean('with_models_only', true)) {
            $q->whereHas('models.years');
        }
        $makes = $q->get(['id', 'name', 'slug']);

        return response()->json($makes);
    }

    /**
     * GET /api/vehicles/makes/{make}/models?year=YYYY
     * Return models for a make (by id or slug). Optional year filter.
     */
    public function models(Request $request, string $make): JsonResponse
    {
        $year = $request->integer('year');
        $makeModel = $this->resolveMake($make);
        if (!$makeModel) {
            return response()->json(['message' => 'Make not found'], 404);
        }

        $q = CarModel::query()->where('make_id', $makeModel->id)->orderBy('name');
        if ($year) {
            $q->whereHas('years', fn ($y) => $y->where('year', $year));
        } else {
            $q->whereHas('years');
        }

        $models = $q->get(['id', 'name', 'slug']);

        return response()->json($models);
    }

    /**
     * GET /api/vehicles/models/{model}/trims?year=YYYY
     * Return trims for a model (by id). Year strongly recommended; if absent, returns latest year.
     */
    public function trims(Request $request, string $model): JsonResponse
    {
        $year = $request->integer('year');
        $modelRow = $this->resolveModel($model);
        if (!$modelRow) {
            return response()->json(['message' => 'Model not found'], 404);
        }

        if (!$year) {
            // choose latest available year if not provided
            $year = (int) CarModelYear::query()->where('model_id', $modelRow->id)->max('year');
        }

        $modelYear = CarModelYear::query()->where('model_id', $modelRow->id)->where('year', $year)->first();
        if (!$modelYear) {
            return response()->json([]);
        }

        $trims = CarTrims::query()
            ->where('model_year_id', $modelYear->id)
            ->orderByRaw('COALESCE(NULLIF(name, \'\')) asc')
            ->get(['id', 'name']);

        // Ensure we return a user-friendly name for selection
        $options = $trims->map(function ($t) use ($year) {
            $name = trim((string)($t->name ?? ''));
            if ($name === '') {
                $bits = array_filter([
                    $t->trans,
                    $t->drive_sys,
                    $t->engine_displ ? ($t->engine_displ . 'L') : null,
                    $t->cylinders ? ($t->cylinders . ' cyl') : null,
                ]);
                $name = implode(' / ', $bits) ?: 'Standard';
            }

            return [
                'id' => $t->id,
                'name' => $name,
            ];
        })->values();

        return response()->json($options);
    }

    public function carValueSnapshot(Request $request, CarTrims $trim): JsonResponse
    {
        $result = app(GetTrimValues::class)($trim);
        return response()->json(array_filter($result));
    }


    private function resolveMake(string $make): ?CarMake
    {
        if (ctype_digit($make)) {
            return CarMake::query()->find((int) $make);
        }

        return CarMake::query()->where('slug', $make)->first();
    }

    private function resolveModel(string $model): ?CarModel
    {
        if (ctype_digit($model)) {
            return CarModel::query()->find((int) $model);
        }

        return CarModel::query()->where('slug', $model)->first();
    }
}
