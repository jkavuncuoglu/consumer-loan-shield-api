<?php

namespace App\Domain\Cars\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarValueSnapshot extends Model
{
    protected $table = 'car_value_snapshot';

    protected $fillable = [
        'trim_id',
        'price',
        'mileage',
        'price_lowest',
        'price_lower',
        'price_average',
        'price_high',
        'listing_type',
        'msrp_price',
        'delta_vs_msrp',
    ];

    protected $casts = [
        'id' => 'integer',
        'trim_id' => 'integer',
        'price' => 'integer',
        'mileage' => 'integer',
        'price_lowest' => 'integer',
        'price_lower' => 'integer',
        'price_average' => 'integer',
        'price_high' => 'integer',
        'msrp_price' => 'integer',
        'delta_vs_msrp' => 'integer',
    ];

    public function trim(): BelongsTo
    {
        return $this->belongsTo(CarTrims::class, 'trim_id');
    }
}
