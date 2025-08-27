<?php

namespace App\Domains\Cars\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportCarResearchCsv extends Command
{
    protected $signature = 'cars:import-research
        {--path= : Path to CSV file (default: base_path("car_research.csv"))}
        {--batch=1000 : Number of rows to insert per batch}
        {--dry-run : Parse and report without writing to the database}';

    protected $description = 'Import car research CSV into normalized make/model/year/trim and value snapshot tables';

    public function handle(): int
    {
        $path = $this->option('path') ?: base_path('car_research.csv');
        $batchSize = (int) $this->option('batch');
        $dryRun = (bool) $this->option('dry-run');

        if (!is_file($path)) {
            $this->error("CSV file not found: {$path}");
            return self::FAILURE;
        }

        $this->info("Importing CSV: {$path}" . ($dryRun ? ' (dry-run)' : ''));

        $handle = fopen($path, 'r');
        if ($handle === false) {
            $this->error('Unable to open CSV for reading.');
            return self::FAILURE;
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            $this->error('CSV appears to be empty.');
            fclose($handle);
            return self::FAILURE;
        }

        // Map headers (case-insensitive)
        $map = $this->mapHeaders($header);

        $now = now();
        $buffer = [];
        $seen = []; // dedupe within this file run
        $total = 0;
        $inserted = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $total++;

            $makeName = $this->cell($row, $map, 'make');
            $modelName = $this->cell($row, $map, 'model');
            $yearStr = $this->cell($row, $map, 'year');
            $trimRaw = $this->cell($row, $map, 'trim');

            // Skip if essential info missing
            if ($makeName === null || $modelName === null || $yearStr === null) {
                $skipped++;
                continue;
            }

            $type = strtolower((string) $this->cell($row, $map, 'type'));
            $year = (int) $yearStr;
            $trimName = $this->normalizeTrim($trimRaw, $type);

            $price = $this->parseMoney($this->cell($row, $map, 'price'));
            $mileage = $this->parseInt($this->cell($row, $map, 'milage') ?? $this->cell($row, $map, 'mileage'));
            $lowest = $this->parseMoney($this->cell($row, $map, 'lowest'));
            $lower = $this->parseMoney($this->cell($row, $map, 'lower'));
            $average = $this->parseMoney($this->cell($row, $map, 'average'));
            $high = $this->parseMoney($this->cell($row, $map, 'high'));
            $msrpPrice = $this->parseMoney($this->cell($row, $map, 'msrp_price'));
            $deltaVsMsrp = $this->parseInt($this->cell($row, $map, 'delta_vs_msrp'));

            // For MSRP rows, msrp_price can be the price if missing
            if ($type === 'msrp' && $msrpPrice === null && $price !== null) {
                $msrpPrice = $price;
            }

            // Resolve dimension IDs
            $makeId = $this->findOrCreateMake($makeName);
            $modelId = $this->findOrCreateModel($makeId, $modelName);
            $modelYearId = $this->findOrCreateModelYear($modelId, $year);
            $trimId = $this->findOrCreateTrim($modelYearId, $trimName);

            // Dedupe within this import run to avoid duplicate lines in file
            $key = implode('|', [
                $trimId,
                $type,
                $price === null ? 'N' : (string) $price,
                $mileage === null ? 'N' : (string) $mileage,
                $lowest === null ? 'N' : (string) $lowest,
                $lower === null ? 'N' : (string) $lower,
                $average === null ? 'N' : (string) $average,
                $high === null ? 'N' : (string) $high,
                $msrpPrice === null ? 'N' : (string) $msrpPrice,
                $deltaVsMsrp === null ? 'N' : (string) $deltaVsMsrp,
            ]);

            if (isset($seen[$key])) {
                $skipped++;
                continue;
            }
            $seen[$key] = true;

            $buffer[] = [
                'trim_id' => $trimId,
                'price' => $price,
                'mileage' => $mileage,
                'price_lowest' => $lowest,
                'price_lower' => $lower,
                'price_average' => $average,
                'price_high' => $high,
                'listing_type' => $type ?: 'used',
                'msrp_price' => $msrpPrice,
                'delta_vs_msrp' => $deltaVsMsrp,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (!$dryRun && count($buffer) >= $batchSize) {
                $this->flushBatch($buffer, $inserted);
            }
        }

        fclose($handle);

        if (!$dryRun && count($buffer) > 0) {
            $this->flushBatch($buffer, $inserted);
        }

        $this->info(sprintf(
            'Done. Total rows: %d, inserted: %d%s, skipped (duplicates/invalid): %d',
            $total,
            $dryRun ? 0 : $inserted,
            $dryRun ? ' (dry-run)' : '',
            $skipped
        ));

        return self::SUCCESS;
    }

    protected function flushBatch(array &$buffer, int &$inserted): void
    {
        // Insert in a small transaction to persist in chunks
        DB::transaction(function () use (&$buffer, &$inserted) {
            DB::table('car_value_snapshot')->insert($buffer);
            $inserted += count($buffer);
            $buffer = [];
        });
    }

    protected function cell(array $row, array $map, string $name): ?string
    {
        if (!isset($map[$name])) {
            return null;
        }
        $idx = $map[$name];
        if (!array_key_exists($idx, $row)) {
            return null;
        }
        $val = trim((string) $row[$idx]);
        return $val === '' ? null : $val;
    }

    protected function mapHeaders(array $header): array
    {
        $map = [];
        foreach ($header as $i => $col) {
            $k = strtolower(trim((string) $col));
            $map[$k] = $i;
        }
        // Normalize known aliases
        if (isset($map['mileage']) && !isset($map['milage'])) {
            $map['milage'] = $map['mileage'];
        }
        return $map;
    }

    protected function parseMoney(?string $raw): ?int
    {
        if ($raw === null) {
            return null;
        }
        $s = trim($raw);
        if ($s === '') {
            return null;
        }
        $s = str_replace([',', '$', ' '], '', $s);
        $mult = 1;
        if (stripos($s, 'k') !== false) {
            $s = str_ireplace('k', '', $s);
            $mult = 1000;
        }
        if ($s === '' || $s === '-' || !is_numeric($s)) {
            // handle cases like "$-" or malformed
            $num = floatval(preg_replace('/[^0-9\.\-]/', '', $s));
        } else {
            $num = (float) $s;
        }
        return (int) round($num * $mult);
    }

    protected function parseInt(?string $raw): ?int
    {
        if ($raw === null) {
            return null;
        }
        $s = trim($raw);
        if ($s === '') {
            return null;
        }
        $s = str_replace([',', ' '], '', $s);
        if ($s === '' || !preg_match('/^-?\d+$/', $s)) {
            $s = preg_replace('/[^0-9\-]/', '', $s);
        }
        if ($s === '' || $s === '-' || $s === '+') {
            return null;
        }
        return (int) $s;
    }

    protected function normalizeTrim(?string $trim, string $type): string
    {
        $t = trim((string) $trim);
        if ($t !== '') {
            return $t;
        }
        return $type === 'summary' ? 'summary' : 'base';
    }

    protected function findOrCreateMake(string $name): int
    {
        $slug = Str::slug(mb_strtolower($name));
        $existing = DB::table('car_makes')->where('slug', $slug)->value('id');
        if ($existing) {
            return (int) $existing;
        }
        // Try fallback by lowercase name if slug not set previously
        $existing = DB::table('car_makes')->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->value('id');
        if ($existing) {
            // Update slug if missing
            DB::table('car_makes')->where('id', $existing)->update(['slug' => $slug, 'updated_at' => now()]);
            return (int) $existing;
        }
        return (int) DB::table('car_makes')->insertGetId([
            'name' => $name,
            'slug' => $slug,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function findOrCreateModel(int $makeId, string $name): int
    {
        $slug = Str::slug(mb_strtolower($name));
        $existing = DB::table('car_models')
            ->where('make_id', $makeId)
            ->where('slug', $slug)
            ->value('id');
        if ($existing) {
            return (int) $existing;
        }
        $existing = DB::table('car_models')
            ->where('make_id', $makeId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->value('id');
        if ($existing) {
            DB::table('car_models')->where('id', $existing)->update(['slug' => $slug, 'updated_at' => now()]);
            return (int) $existing;
        }
        return (int) DB::table('car_models')->insertGetId([
            'make_id' => $makeId,
            'name' => $name,
            'slug' => $slug,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function findOrCreateModelYear(int $modelId, int $year): int
    {
        $existing = DB::table('car_model_years')
            ->where('model_id', $modelId)
            ->where('year', $year)
            ->value('id');
        if ($existing) {
            return (int) $existing;
        }
        return (int) DB::table('car_model_years')->insertGetId([
            'model_id' => $modelId,
            'year' => $year,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function findOrCreateTrim(int $modelYearId, string $name): int
    {
        $existing = DB::table('car_trims')
            ->where('model_year_id', $modelYearId)
            ->where('name', $name)
            ->value('id');
        if ($existing) {
            return (int) $existing;
        }
        return (int) DB::table('car_trims')->insertGetId([
            'model_year_id' => $modelYearId,
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
