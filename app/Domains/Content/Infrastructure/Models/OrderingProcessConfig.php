<?php

namespace App\Domains\Content\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class OrderingProcessConfig extends Model
{
    protected $table = 'page_ordering_process';

    protected $primaryKey = 'page_ordering_process_id';

    protected $fillable = [
        'intro',
        'steps',
    ];

    protected function casts(): array
    {
        return [
            'steps' => 'array',
        ];
    }
}
