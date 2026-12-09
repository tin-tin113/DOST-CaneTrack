<?php

namespace Database\Seeders;

use App\Models\PsaSugarcaneBenchmark;
use Illuminate\Database\Seeder;

/**
 * Official Philippine Statistics Authority (PSA) OpenSTAT quarterly dataset:
 * "Major Crops: Volume of Production, by Region, Quarter, and Semester"
 * Crop: Sugarcane for Centrifugal Sugar
 * Geolocation: Region VI (Western Visayas — includes Negros Occidental pre-2024 NIR split)
 * Period: 2015 Q1 – 2023 Q4 (36 continuous quarters, Unit: Metric Tons)
 */
class PsaBenchmarkSeeder extends Seeder
{
    public function run(): void
    {
        $source = 'Philippine Statistics Authority (PSA OpenSTAT) — Major Crops: Volume of Production (2015–2023)';
        $region = 'Region VI (Western Visayas)';
        $crop = 'Sugarcane for Centrifugal Sugar';

        $rows = [
            ['2015-Q1', 2015, 1, 5588889.00],
            ['2015-Q2', 2015, 2, 1223851.00],
            ['2015-Q3', 2015, 3, 743507.94],
            ['2015-Q4', 2015, 4, 5791368.00],
            ['2016-Q1', 2016, 1, 5702281.00],
            ['2016-Q2', 2016, 2, 1918402.00],
            ['2016-Q3', 2016, 3, 327442.00],
            ['2016-Q4', 2016, 4, 5333501.00],
            ['2017-Q1', 2017, 1, 6551027.00],
            ['2017-Q2', 2017, 2, 4223827.00],
            ['2017-Q3', 2017, 3, 425921.00],
            ['2017-Q4', 2017, 4, 5684623.00],
            ['2018-Q1', 2018, 1, 5327549.00],
            ['2018-Q2', 2018, 2, 3187764.00],
            ['2018-Q3', 2018, 3, 847475.00],
            ['2018-Q4', 2018, 4, 5260055.00],
            ['2019-Q1', 2019, 1, 6014049.00],
            ['2019-Q2', 2019, 2, 1429567.00],
            ['2019-Q3', 2019, 3, 251676.68],
            ['2019-Q4', 2019, 4, 4872368.00],
            ['2020-Q1', 2020, 1, 6458324.00],
            ['2020-Q2', 2020, 2, 2811838.00],
            ['2020-Q3', 2020, 3, 346010.00],
            ['2020-Q4', 2020, 4, 5583222.00],
            ['2021-Q1', 2021, 1, 6180078.00],
            ['2021-Q2', 2021, 2, 3235016.00],
            ['2021-Q3', 2021, 3, 893494.00],
            ['2021-Q4', 2021, 4, 5393162.00],
            ['2022-Q1', 2022, 1, 5263110.00],
            ['2022-Q2', 2022, 2, 1245727.00],
            ['2022-Q3', 2022, 3, 1738480.00],
            ['2022-Q4', 2022, 4, 5881578.00],
            ['2023-Q1', 2023, 1, 4348486.00],
            ['2023-Q2', 2023, 2, 1332201.00],
            ['2023-Q3', 2023, 3, 1212847.00],
            ['2023-Q4', 2023, 4, 6207468.00],
        ];

        foreach ($rows as [$period, $year, $quarter, $volumeMt]) {
            PsaSugarcaneBenchmark::query()->updateOrCreate(
                [
                    'dataset_code' => PsaSugarcaneBenchmark::DATASET_REGION_VI,
                    'period' => $period,
                ],
                [
                    'region' => $region,
                    'crop_name' => $crop,
                    'year' => $year,
                    'quarter' => $quarter,
                    'volume_mt' => $volumeMt,
                    'source_citation' => $source,
                ]
            );
        }
    }
}
