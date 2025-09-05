<?php

namespace App\Domain\Garage\Infrastructure\Models;

use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GarageVehicle extends Model
{
    use HasFactory;

    protected $table = 'garage_vehicles';

    protected $fillable = [
        'user_id',
        'vin',
        'make',
        'model',
        'year',
        'trim',
        'mileage',
        'last_analysis',
    ];

    protected function casts(): array
    {
        return [
            'mileage' => 'integer',
            'last_analysis' => 'array',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
