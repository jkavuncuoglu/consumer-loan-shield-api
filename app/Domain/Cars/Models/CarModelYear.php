<?php

namespace App\Domain\Cars\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarModelYear extends Model
{
    protected $table = 'car_model_years';

    protected $fillable = [
        'model_id',
        'year',
    ];

    protected $casts = [
        'id' => 'integer',
        'model_id' => 'integer',
        'year' => 'integer',
    ];

    public function model(): BelongsTo
    {
        return $this->belongsTo(CarModel::class, 'model_id');
    }

    public function trims(): HasMany
    {
        return $this->hasMany(CarTrims::class, 'model_year_id');
    }
}
