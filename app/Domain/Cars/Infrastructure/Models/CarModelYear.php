<?php

namespace App\Domain\Cars\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarModelYear extends Model
{
    protected $table = 'car_model_years';

    protected $fillable = [
        'model_id',
        'year',
        'descriptor',
        'release_date',
        'epa_fe_label_dataset_id',
        'unique_label',
        'label_recalc',
        'relabel',
        'relabel_desc',
        'suppressed',
        'police_emerg',
        'fe_rating',
        'ghg_rating',
    ];

    protected $casts = [
        'id' => 'integer',
        'model_id' => 'integer',
        'year' => 'integer',
        'release_date' => 'date',
        'unique_label' => 'boolean',
        'label_recalc' => 'boolean',
        'relabel' => 'boolean',
        'suppressed' => 'boolean',
        'police_emerg' => 'boolean',
        'fe_rating' => 'integer',
        'ghg_rating' => 'integer',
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
