<?php

namespace App\Domain\Cars\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarMake extends Model
{
    protected $table = 'car_makes';

    protected $fillable = [
        'name',
        'slug',
        'country',
    ];

    protected $casts = [
        'id' => 'integer',
    ];

    public function models(): HasMany
    {
        return $this->hasMany(CarModel::class, 'make_id');
    }
}
