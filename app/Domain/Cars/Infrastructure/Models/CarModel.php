<?php

namespace App\Domain\Cars\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarModel extends Model
{
    protected $table = 'car_models';

    protected $fillable = [
        'make_id',
        'division',
        'carline',
        'slug',
        'car_truck_category',
        'carline_class',
        'carline_class_desc',
    ];

    protected $casts = [
        'id' => 'integer',
        'make_id' => 'integer',
    ];

    public function make(): BelongsTo
    {
        return $this->belongsTo(CarMake::class, 'make_id');
    }

    public function years(): HasMany
    {
        return $this->hasMany(CarModelYear::class, 'model_id');
    }
}
