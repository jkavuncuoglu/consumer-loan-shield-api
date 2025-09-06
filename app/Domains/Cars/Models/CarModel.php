<?php

namespace App\Domains\Cars\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarModel extends Model
{
    protected $table = 'car_models';

    protected $fillable = [
        'make_id',
        'name',
        'slug',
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
