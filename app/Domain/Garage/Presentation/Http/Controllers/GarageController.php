<?php

namespace App\Domain\Garage\Presentation\Http\Controllers;

use App\Domain\Garage\GarageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class GarageController
{
    public function index(GarageService $garage)
    {
        $user = Auth::user();
        $vehicles = $garage->list($user)->map(function ($v) {
            return [
                'id' => $v->id,
                'vin' => $v->vin,
                'make' => $v->make,
                'model' => $v->model,
                'year' => $v->year,
                'trim' => $v->trim,
                'mileage' => $v->mileage,
                'created_at' => optional($v->created_at)->toDateTimeString(),
            ];
        });

        return Inertia::render('application/garage/Garage', [
            'vehicles' => $vehicles,
            'capacity' => $garage->capacityFor($user),
            'can_add' => $garage->canStoreVehicle($user),
        ]);
    }

    public function store(Request $request, GarageService $garage)
    {
        $data = $request->validate([
            'vin' => ['nullable', 'string', 'max:32'],
            'make' => ['nullable', 'string', 'max:64'],
            'model' => ['nullable', 'string', 'max:64'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:' . ((int) date('Y') + 1)],
            'trim' => ['nullable', 'string', 'max:64'],
            'mileage' => ['nullable', 'integer', 'min:0'],
        ]);

        $user = Auth::user();
        $garage->addVehicle($user, $data);

        return redirect()->route('garage.index')->with('success', 'Vehicle added to garage.');
    }

    public function destroy(int $id, GarageService $garage)
    {
        $user = Auth::user();
        $garage->remove($user, $id);

        return redirect()->route('garage.index')->with('success', 'Vehicle removed from garage.');
    }
}