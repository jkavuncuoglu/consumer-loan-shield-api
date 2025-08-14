<?php

namespace App\Domains\Cars\Console\Commands;

use App\Domains\Cars\Models\CarMake;
use App\Domains\Cars\Models\CarModel;
use App\Domains\Cars\Models\CarModelYear;
use App\Domains\Cars\Models\CarTrims;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportEpaFuelEconomy extends Command
{
    protected $signature = 'epa:import
        {--path= : Path to local vehicles.csv}
        {--delimiter=, : CSV delimiter (auto if not provided)}
        {--truncate : Truncate tables before import}';

    protected $description = 'Read vehicles.csv and import data into makes, models, model_years and trims tables';

    public function handle(): int
    {
        $path = $this->option('path') ?: base_path('vehicles.csv');
        if (!is_file($path)) {
            $this->error("File not found: {$path}");
            return self::FAILURE;
        }

        $delimiter = $this->option('delimiter') ?: $this->detectDelimiter($path);

        if ($this->option('truncate')) {
            $this->warn('Truncating tables…');
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            CarTrims::truncate();
            CarModelYear::truncate();
            CarModel::truncate();
            CarMake::truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        $this->info("Importing from {$path} (delimiter='{$delimiter}')");

        // Progress bar: count data rows (minus header) up-front
        $totalRows = $this->countDataRows($path);
        $bar = $this->output->createProgressBar($totalRows);
        $bar->setFormat(' [%bar%] %current%/%max% %percent:3s%% | %elapsed:6s% elapsed');
        $bar->start();

        $file = new \SplFileObject($path);
        $file->setFlags(\SplFileObject::READ_CSV | \SplFileObject::SKIP_EMPTY);
        $file->setCsvControl($delimiter);

        $header = null;
        $batchSize = 250;

        $makeRows = [];
        $modelRows = [];
        $modelYearRows = [];
        $trimRows = [];

        $rowCount = 0;

        foreach ($file as $i => $row) {
            if ($row === [null] || $row === false) {
                continue;
            }
            if ($header === null) {
                $header = $this->normalizeHeader($row);
                continue; // don’t count header towards progress
            }

            $data = $this->rowToAssoc($header, $row);
            if (!empty($data)) {
                // required core fields (vehicles.csv headers)
                $make = trim((string)($data['make'] ?? ''));
                $model = trim((string)($data['model'] ?? ''));
                $year  = (int)($data['year'] ?? 0);

                if ($make !== '' && $model !== '' && $year !== 0) {
                    $makeSlug = Str::slug($make);
                    $modelSlug = Str::slug($model);

                    $makeRows[] = [
                        'name'       => $make,
                        'slug'       => $makeSlug,
                        'country'    => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    $modelRows[] = [
                        'make_slug'         => $makeSlug, // temp join
                        'division'          => null,
                        'carline'           => $model,
                        'slug'              => $modelSlug,
                        'car_truck_category'=> null,
                        'carline_class'     => $data['vclass'] ?? null,
                        'carline_class_desc'=> null,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ];

                    $modelYearRows[] = [
                        'make_slug'    => $makeSlug,      // temp join
                        'carline'      => $model,         // temp join
                        'year'         => $year,
                        'descriptor'   => substr((string)($data['basemodel'] ?? ''), 0, 80) ?: null,
                        'release_date' => null,
                        'epa_fe_label_dataset_id' => null,
                        'unique_label' => null,
                        'label_recalc' => null,
                        'relabel'      => null,
                        'relabel_desc' => null,
                        'suppressed'   => null,
                        'police_emerg' => null,
                        'fe_rating'    => null,
                        'ghg_rating'   => $this->toInt($data['ghgscore'] ?? null),
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ];

                    $trimRows[] = $this->mapTrimFromVehicles($data, $year, $makeSlug, $model);
                    $rowCount++;

                    if (count($trimRows) >= $batchSize) {
                        $this->flush($makeRows, $modelRows, $modelYearRows, $trimRows);
                        $makeRows = $modelRows = $modelYearRows = $trimRows = [];
                    }
                }
            }

            // advance progress for every data row read (including those skipped)
            $bar->advance();
        }

        $this->flush($makeRows, $modelRows, $modelYearRows, $trimRows);

        $bar->finish();
        $this->newLine(2);
        $this->info("Imported ~{$rowCount} rows.");
        return self::SUCCESS;
    }

    private function detectDelimiter(string $path): string
    {
        $line = '';
        $h = fopen($path, 'r');
        if ($h !== false) {
            $line = fgets($h, 4096) ?: '';
            fclose($h);
        }
        if (substr_count($line, "\t") > substr_count($line, ',')) return "\t";
        if (substr_count($line, ';') > substr_count($line, ',')) return ';';
        return ',';
    }

    private function countDataRows(string $path): int
    {
        $s = new \SplFileObject($path, 'r');
        $s->seek(PHP_INT_MAX);
        $lines = (int) $s->key(); // zero-based index of last line
        return max(0, $lines);    // minus header handled by skipping advance on header
    }

    private function normalizeHeader(array $row): array
    {
        return array_map(function ($h) {
            $h = trim((string)$h);
            $h = Str::lower($h);
            $h = preg_replace('/[^a-z0-9]+/i', '_', $h ?? '') ?? '';
            $h = trim($h, '_');
            return $h;
        }, $row);
    }

    private function rowToAssoc(array $header, array $row): array
    {
        if (count($row) < 2) return [];
        $row = array_pad($row, count($header), null);
        return array_combine($header, $row) ?: [];
    }

    private function toInt(null|string $v): ?int
    {
        $v = trim((string)$v);
        if ($v === '' || !is_numeric($v)) return null;
        return (int)round((float)$v);
    }

    private function toSmallUInt(null|string $v): ?int
    {
        // EPA CSV uses -1 for "not available". Treat <= 0 as null.
        $v = trim((string)$v);
        if ($v === '' || !is_numeric($v)) return null;
        $num = (float)$v;
        if ($num <= 0) return null;
        // round and clamp to UNSIGNED SMALLINT range (0..65535)
        $n = (int) round($num);
        return max(0, min(65535, $n));
    }

    private function toFloat(null|string $v): ?float
    {
        $v = trim((string)$v);
        if ($v === '' || !is_numeric($v)) return null;
        return (float)$v;
    }

    private function yn(null|string $v): ?bool
    {
        $v = Str::upper(trim((string)$v));
        if ($v === 'Y' || $v === 'T' || $v === 'TRUE') return true;
        if ($v === 'N' || $v === 'F' || $v === 'FALSE') return false;
        return null;
    }

    private function parseTransmission(?string $trany): array
    {
        $trany = trim((string)$trany);
        if ($trany === '') return ['trans' => null, 'gears' => null, 'desc' => null];
        $matches = [];
        $gears = null;
        if (preg_match('/(\d+)\s*-\s*spd/i', $trany, $matches)) {
            $gears = (int)$matches[1];
        }
        $type = null;
        if (stripos($trany, 'automatic') !== false) $type = 'Automatic';
        elseif (stripos($trany, 'manual') !== false) $type = 'Manual';
        elseif (stripos($trany, 'cvt') !== false) $type = 'CVT';
        return ['trans' => $type, 'gears' => $gears, 'desc' => $trany];
    }

    private function mapTrimFromVehicles(array $d, int $year, string $makeSlug, string $model): array
    {
        $transInfo = $this->parseTransmission($d['trany'] ?? null);
        $drive = $d['drive'] ?? null;

        $city_fe  = $this->toFloat($d['city08'] ?? null);
        $hwy_fe   = $this->toFloat($d['highway08'] ?? null);
        $comb_fe  = $this->toFloat($d['comb08'] ?? null);

        $city_u   = $this->toFloat($d['city08u'] ?? null);
        $hwy_u    = $this->toFloat($d['highway08u'] ?? null);
        $comb_u   = $this->toFloat($d['comb08u'] ?? null);

        $city_a   = $this->toFloat($d['citya08'] ?? null);
        $hwy_a    = $this->toFloat($d['highwaya08'] ?? null);
        $comb_a   = $this->toFloat($d['comba08'] ?? null);

        return [
            'join_make_slug'  => $makeSlug,
            'join_carline'    => $model,
            'join_year'       => $year,

            'name'                    => null,
            'verify_mfr_cd'           => $d['mfrcode'] ?? null,
            'model_type_index'        => $this->toInt($d['id'] ?? null),

            'engine_displ'            => $this->toFloat($d['displ'] ?? null),
            'cylinders'               => $this->toInt($d['cylinders'] ?? null),
            'air_aspir_method'        => null,
            'air_aspiration_method_desc' => $d['eng_dscr'] ?? null,

            'trans'                   => $transInfo['trans'],
            'trans_desc'              => $transInfo['desc'],
            'trans_other'             => null,
            'gears'                   => $transInfo['gears'],
            'lockup_torque_converter' => null,
            'trans_creeper_gear'      => null,

            'drive_sys'               => $drive ? (string)$drive : null,
            'drive_desc'              => $drive,

            'max_ethanol_percent'     => null,
            'max_biodiesel_percent'   => null,
            'guzzler'                 => $this->yn($d['guzzler'] ?? null),
            'guzzler_exempt'          => null,
            'guzzler_exempt_desc'     => null,

            'city_fe_guide'           => $city_fe,
            'hwy_fe_guide'            => $hwy_fe,
            'comb_fe_guide'           => $comb_fe,

            'city_unadj_fe'           => $city_u,
            'hwy_unadj_fe'            => $hwy_u,
            'comb_unadj_fe'           => $comb_u,

            'city_unrd_adj_fe'        => null,
            'hwy_unrd_adj_fe'         => null,
            'comb_unrd_adj_fe'        => null,

            'range1'                  => $this->toInt($d['range'] ?? null),
            'fuel_usage1'             => null,
            'fuel_usage_desc1'        => null,
            'fuel_unit1'              => null,
            'fuel_unit_desc1'         => null,
            'annual_fuel_cost1'       => $this->toInt($d['fuelcost08'] ?? null),

            'city2_fe_guide'          => $city_a,
            'hwy2_fe_guide'           => $hwy_a,
            'comb2_fe_guide'          => $comb_a,
            'city2_unadj_fe'          => $this->toFloat($d['citya08u'] ?? null),
            'hwy2_unadj_fe'           => $this->toFloat($d['highwaya08u'] ?? null),
            'comb2_unadj_fe'          => $this->toFloat($d['comba08u'] ?? null),
            'city2_unrd_adj_fe'       => null,
            'hwy2_unrd_adj_fe'        => null,
            'comb2_unrd_adj_fe'       => null,
            'range2'                  => $this->toInt($d['rangea'] ?? null),
            'fuel2_usage'             => null,
            'fuel2_usage_desc'        => null,
            'fuel2_unit'              => null,
            'fuel2_unit_desc'         => null,
            'fuel2_annual_fuel_cost'  => $this->toInt($d['fuelcosta08'] ?? null),

            'city_co2'                => $this->toSmallUInt($d['co2'] ?? null),
            'hwy_co2'                 => null,
            'comb_co2'                => $this->toSmallUInt($d['co2'] ?? null),

            'city2_co2'               => $this->toSmallUInt($d['co2a'] ?? null),
            'hwy2_co2'                => null,
            'comb2_co2'               => $this->toSmallUInt($d['co2a'] ?? null),

            'epa_calculated_annual_fuel_cost'       => null,
            'epa_calculated_gas_guzzler_mpg'        => null,
            'mfr_calculated_gas_guzzler_mpg'        => null,
            'epa_calculated_gas_guzzler_indicator'  => null,

            'charge_time_240v_hours'  => $this->toFloat($d['charge240'] ?? null),
            'charge_time_120v_hours'  => $this->toFloat($d['charge120'] ?? null),
            'phev_total_range'        => null,
            'city_phev_mpge'          => $this->toInt($d['phevcity'] ?? null),
            'hwy_phev_mpge'           => $this->toInt($d['phevhwy'] ?? null),
            'comb_phev_mpge'          => $this->toInt($d['phevcomb'] ?? null),

            'calc_approach_desc'      => null,
            'model_type_desc_mfr'     => null,

            'extras'                  => json_encode(Arr::only($d, [
                'fueltype','fueltype1','fueltype2','trany','drive','vclass','barrels08','barrelsa08'
            ])),
            'created_at'              => now(),
            'updated_at'              => now(),
        ];
    }

    private function flush(array $makeRows, array $modelRows, array $modelYearRows, array $trimRows): void
    {
        if (empty($makeRows) && empty($modelRows) && empty($modelYearRows) && empty($trimRows)) {
            return;
        }

        DB::transaction(function () use ($makeRows, $modelRows, $modelYearRows, $trimRows) {
            if (!empty($makeRows)) {
                $uniqMakes = collect($makeRows)->unique('slug')->values()->all();
                CarMake::query()->upsert($uniqMakes, ['slug'], ['name', 'country', 'updated_at']);
            }

            $makeMap = CarMake::query()
                ->when(!empty($makeRows), fn($q) => $q->whereIn('slug', collect($makeRows)->pluck('slug')->unique()))
                ->pluck('id', 'slug');

            if (!empty($modelRows)) {
                $prepared = collect($modelRows)->map(function ($r) use ($makeMap) {
                    return [
                        'make_id'           => $makeMap[$r['make_slug']] ?? null,
                        'division'          => $r['division'],
                        'carline'           => $r['carline'],
                        'slug'              => $r['slug'],
                        'car_truck_category'=> $r['car_truck_category'],
                        'carline_class'     => $r['carline_class'],
                        'carline_class_desc'=> $r['carline_class_desc'],
                        'created_at'        => $r['created_at'],
                        'updated_at'        => $r['updated_at'],
                    ];
                })->filter(fn($r) => $r['make_id'])->unique(function ($r) {
                    return $r['make_id'].'|'.$r['carline'];
                })->values()->all();

                if (!empty($prepared)) {
                    CarModel::query()->upsert(
                        $prepared,
                        ['make_id', 'carline'],
                        ['division', 'slug', 'car_truck_category', 'carline_class', 'carline_class_desc', 'updated_at']
                    );
                }
            }

            $modelMap = CarModel::query()
                ->select('id','make_id','carline')
                ->get()
                ->groupBy(fn($r) => $r->make_id.'|'.$r->carline);

            if (!empty($modelYearRows)) {
                $prepared = collect($modelYearRows)->map(function ($r) use ($makeMap, $modelMap) {
                    $makeId = $makeMap[$r['make_slug']] ?? null;
                    $modelId = $makeId ? optional($modelMap[$makeId.'|'.$r['carline']] ?? null)->first()->id ?? null : null;
                    if (!$modelId) return null;

                    return [
                        'model_id'                => $modelId,
                        'year'                    => $r['year'],
                        'descriptor'              => $r['descriptor'],
                        'release_date'            => $r['release_date'],
                        'epa_fe_label_dataset_id' => $r['epa_fe_label_dataset_id'],
                        'unique_label'            => $r['unique_label'],
                        'label_recalc'            => $r['label_recalc'],
                        'relabel'                 => $r['relabel'],
                        'relabel_desc'            => $r['relabel_desc'],
                        'suppressed'              => $r['suppressed'],
                        'police_emerg'            => $r['police_emerg'],
                        'fe_rating'               => $r['fe_rating'],
                        'ghg_rating'              => $r['ghg_rating'],
                        'created_at'              => $r['created_at'],
                        'updated_at'              => $r['updated_at'],
                    ];
                })->filter()->unique(function ($r) {
                    return $r['model_id'].'|'.$r['year'];
                })->values()->all();

                if (!empty($prepared)) {
                    CarModelYear::query()->upsert(
                        $prepared,
                        ['model_id','year'],
                        ['descriptor','release_date','epa_fe_label_dataset_id','unique_label','label_recalc','relabel','relabel_desc','suppressed','police_emerg','fe_rating','ghg_rating','updated_at']
                    );
                }
            }

            $modelYearKeyMap = CarModelYear::query()
                ->select('car_model_years.id','car_model_years.year','car_models.make_id','car_models.carline')
                ->join('car_models', 'car_models.id', '=', 'car_model_years.model_id')
                ->get()
                ->groupBy(fn($r) => $r->make_id.'|'.$r->carline.'|'.$r->year);

            if (!empty($trimRows)) {
                $prepared = collect($trimRows)->map(function ($r) use ($makeMap, $modelMap, $modelYearKeyMap) {
                    $makeId = $makeMap[$r['join_make_slug']] ?? null;
                    $modelId = $makeId ? optional($modelMap[$makeId . '|' . $r['join_carline']] ?? null)->first()->id ?? null : null;
                    $modelYearId = $modelId ? optional($modelYearKeyMap[$makeId . '|' . $r['join_carline'] . '|' . $r['join_year']] ?? null)->first()->id ?? null : null;
                    if (!$modelYearId) return null;
                    return array_merge(Arr::except($r, ['join_make_slug', 'join_carline', 'join_year']), [
                        'model_year_id' => $modelYearId,
                    ]);
                })->filter()->values();

                if ($prepared->isNotEmpty()) {
                    $uniqueBy = ['model_year_id', 'model_type_index', 'trans', 'drive_sys', 'engine_displ', 'cylinders'];
                    $updateCols = [
                        'name', 'verify_mfr_cd',
                        'air_aspir_method', 'air_aspiration_method_desc',
                        'trans_desc', 'trans_other', 'gears', 'lockup_torque_converter', 'trans_creeper_gear',
                        'drive_desc', 'max_ethanol_percent', 'max_biodiesel_percent', 'guzzler', 'guzzler_exempt', 'guzzler_exempt_desc',
                        'city_fe_guide', 'hwy_fe_guide', 'comb_fe_guide',
                        'city_unadj_fe', 'hwy_unadj_fe', 'comb_unadj_fe',
                        'city_unrd_adj_fe', 'hwy_unrd_adj_fe', 'comb_unrd_adj_fe',
                        'range1', 'fuel_usage1', 'fuel_usage_desc1', 'fuel_unit1', 'fuel_unit_desc1', 'annual_fuel_cost1',
                        'city2_fe_guide', 'hwy2_fe_guide', 'comb2_fe_guide',
                        'city2_unadj_fe', 'hwy2_unadj_fe', 'comb2_unadj_fe',
                        'city2_unrd_adj_fe', 'hwy2_unrd_adj_fe', 'comb2_unrd_adj_fe',
                        'range2', 'fuel2_usage', 'fuel2_usage_desc', 'fuel2_unit', 'fuel2_unit_desc', 'fuel2_annual_fuel_cost',
                        'city_co2', 'hwy_co2', 'comb_co2', 'city2_co2', 'hwy2_co2', 'comb2_co2',
                        'epa_calculated_annual_fuel_cost', 'epa_calculated_gas_guzzler_mpg', 'mfr_calculated_gas_guzzler_mpg', 'epa_calculated_gas_guzzler_indicator',
                        'charge_time_240v_hours', 'charge_time_120v_hours', 'phev_total_range', 'city_phev_mpge', 'hwy_phev_mpge', 'comb_phev_mpge',
                        'calc_approach_desc', 'model_type_desc_mfr', 'extras', 'updated_at'
                    ];

                    $this->upsertChunked(CarTrims::class, $prepared->all(), $uniqueBy, $updateCols);
                }
            }
        });
    }

    private function upsertChunked(string $modelClass, array $rows, array $uniqueBy, array $updateColumns): void
    {
        if (empty($rows)) return;

        $maxPlaceholders = 60000; // stay under MySQL 65,535
        $insertColumns = array_keys($rows[0]);
        $placeholdersPerRow = count($insertColumns);
        if ($placeholdersPerRow === 0) return;

        $safeChunk = max(50, (int) floor($maxPlaceholders / $placeholdersPerRow));

        foreach (array_chunk($rows, $safeChunk) as $chunk) {
            $modelClass::query()->upsert($chunk, $uniqueBy, $updateColumns);
        }
    }
}
