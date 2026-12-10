<?php

namespace App\Domains\Content\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Project extends Model
{
    protected $table = 'du_an';

    protected $primaryKey = 'du_an_id';

    protected $fillable = [
        'ten_du_an',
        'dia_diem',
        'san_pham',
        'nam',
        'dien_tich',
        'images',
        'danh_muc_du_an_id',
        'slug',
    ];

    protected function casts(): array
    {
        return [
            'images' => 'array',
            'nam' => 'integer',
            'dien_tich' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProjectCategory::class, 'danh_muc_du_an_id', 'danh_muc_du_an_id');
    }

    public function danhMuc(): BelongsTo
    {
        return $this->category();
    }

    /**
     * Splits every image into gallery rows, alternating rows of 2 and 4.
     * A row is only left with one image when the project has a single image,
     * so no row ever ends with an empty slot.
     *
     * @return list<list<string>>
     */
    public function galleryRows(): array
    {
        $remaining = array_values($this->images ?? []);
        $rows = [];

        while ($remaining !== []) {
            $count = count($remaining);
            $size = min(count($rows) % 2 === 0 ? 2 : 4, $count);

            if ($count - $size === 1) {
                $size = 3;
            }

            $rows[] = array_splice($remaining, 0, $size);
        }

        return $rows;
    }

    /** Area for display, e.g. "1.250 m²" or "85,5 m²"; null when unknown. */
    public function formattedArea(): ?string
    {
        if ($this->dien_tich === null || $this->dien_tich === '') {
            return null;
        }

        $area = (float) $this->dien_tich;
        $decimals = floor($area) == $area ? 0 : (round($area, 1) == $area ? 1 : 2);

        return number_format($area, $decimals, ',', '.').' m²';
    }
}
