<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PsaSugarcaneBenchmark extends Model
{
    public const DATASET_REGION_VI = 'PSA-REG06';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'dataset_code',
        'region',
        'crop_name',
        'period',
        'year',
        'quarter',
        'volume_mt',
        'source_citation',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'quarter' => 'integer',
            'volume_mt' => 'decimal:2',
        ];
    }
}
