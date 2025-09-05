<?php

namespace App\Domain\Cars\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarTrims extends Model
{
    protected $table = 'car_trims';

    protected $fillable = [
        'model_year_id',
        'name',
    ];

    protected $casts = [
        'id' => 'integer',
        'model_year_id' => 'integer'
    ];

    public function modelYear(): BelongsTo
    {
        return $this->belongsTo(CarModelYear::class, 'model_year_id');
    }

    public function values(): HasMany
    {
        return $this->hasMany(CarValueSnapshot::class, 'trim_id');
    }
}
