<?php

namespace App\Domain\Garage\Domain\Services;

use App\Domain\Garage\Models\GarageVehicle;
use App\Domain\Users\Enums\SubscriptionTier;
use App\Domain\Users\Models\User;

class GarageService
{
    public function capacityFor(User $user): int
    {
        $tier = $user->subscription_tier;
        if (!$tier instanceof SubscriptionTier) {
            $raw = (string) $tier;
            if ($raw === 'enterprise') {
                $tier = SubscriptionTier::Business;
            } else {
                try {
                    $tier = SubscriptionTier::from($raw);
                } catch (\Throwable $e) {
                    $tier = SubscriptionTier::Free;
                }
            }
        }

        return $tier->garageCapacity();
    }

    public function countVehiclesFor(User $user): int
    {
        return GarageVehicle::query()->where('user_id', $user->id)->count();
    }

    public function canStoreVehicle(User $user): bool
    {
        return $this->countVehiclesFor($user) < $this->capacityFor($user);
    }

    /**
     * @param array{vin?:string,make?:string,model?:string,year?:int,trim?:string,mileage?:int|null} $car
     */
    public function addVehicle(User $user, array $car, ?array $lastAnalysis = null): GarageVehicle
    {
        if (!$this->canStoreVehicle($user)) {
            throw new \RuntimeException('Garage capacity reached for current subscription tier.');
        }

        return GarageVehicle::create([
            'user_id' => $user->id,
            'vin' => $car['vin'] ?? null,
            'make' => $car['make'] ?? null,
            'model' => $car['model'] ?? null,
            'year' => $car['year'] ?? null,
            'trim' => $car['trim'] ?? null,
            'mileage' => $car['mileage'] ?? null,
            'last_analysis' => $lastAnalysis,
        ]);
    }

    public function list(User $user)
    {
        return GarageVehicle::query()->where('user_id', $user->id)->latest()->get();
    }

    public function remove(User $user, int $vehicleId): bool
    {
        return (bool) GarageVehicle::query()->where('user_id', $user->id)->where('id', $vehicleId)->delete();
    }
}
