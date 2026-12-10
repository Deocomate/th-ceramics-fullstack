<?php

namespace App\Domains\Content\Infrastructure\Services;

use App\Domains\Content\Domain\OrderingProcessContent;
use App\Domains\Content\Infrastructure\Models\OrderingProcessConfig;

class OrderingProcessConfigService
{
    /** The page shows the original process until an admin saves their own. */
    public function getFirstRecord(): OrderingProcessConfig
    {
        return OrderingProcessConfig::query()->first()
            ?? new OrderingProcessConfig(['intro' => null, 'steps' => OrderingProcessContent::defaultSteps()]);
    }

    /** @param array{intro?: ?string, steps?: array<int, mixed>} $data */
    public function update(array $data): OrderingProcessConfig
    {
        $model = OrderingProcessConfig::query()->first() ?? new OrderingProcessConfig;
        $intro = trim((string) ($data['intro'] ?? ''));

        $model->fill([
            'intro' => $intro !== '' ? $intro : null,
            'steps' => OrderingProcessContent::normalize($data['steps'] ?? []),
        ])->save();

        return $model;
    }
}
