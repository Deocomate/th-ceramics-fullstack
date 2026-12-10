<?php

namespace App\Domains\Catalog\Infrastructure\Services;

use App\Domains\Catalog\Domain\ProductInstallationSteps;
use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Media\Infrastructure\FileUploadHelper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Per-product content of the detail page that the main product form does not
 * cover: the roof installation steps and the projects shown under the product.
 */
class ProductDetailExtrasService
{
    public const PROJECT_TABLE = 'product_projects';

    /** @return list<int> project ids in display order */
    public function projectIds(Product $product): array
    {
        return DB::table(self::PROJECT_TABLE)
            ->where('product_id', $product->id)
            ->orderBy('sort_order')
            ->pluck('du_an_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /** @param list<int> $projectIds */
    public function syncProjects(Product $product, array $projectIds): void
    {
        $projectIds = array_values(array_unique(array_map('intval', $projectIds)));
        $now = now();

        DB::transaction(function () use ($product, $projectIds, $now): void {
            DB::table(self::PROJECT_TABLE)->where('product_id', $product->id)->delete();
            DB::table(self::PROJECT_TABLE)->insert(array_map(fn (int $id, int $index) => [
                'product_id' => $product->id,
                'du_an_id' => $id,
                'sort_order' => $index,
                'created_at' => $now,
                'updated_at' => $now,
            ], $projectIds, array_keys($projectIds)));
        });
    }

    /**
     * @param  array<string, array<int, mixed>>  $titles  roof => step index => title
     * @param  array<string, array<int, mixed>>  $images  roof => step index => uploaded file
     * @param  array<string, array<int, mixed>>  $remove  roof => step index => truthy to drop the image
     */
    public function updateInstallationSteps(Product $product, array $titles, array $images, array $remove, string $directory): void
    {
        $current = ProductInstallationSteps::normalize($product->installation_steps);
        $uploaded = [];
        $obsolete = [];

        try {
            foreach ($current as $roof => $steps) {
                foreach ($steps as $index => $step) {
                    $current[$roof][$index]['title'] = trim((string) ($titles[$roof][$index] ?? ''));

                    $file = $images[$roof][$index] ?? null;
                    if ($file instanceof UploadedFile) {
                        $path = FileUploadHelper::upload($file, $directory);
                        $uploaded[] = $path;
                        $obsolete[] = $step['image'];
                        $current[$roof][$index]['image'] = $path;
                    } elseif (! empty($remove[$roof][$index])) {
                        $obsolete[] = $step['image'];
                        $current[$roof][$index]['image'] = null;
                    }
                }
            }

            $isEmpty = ProductInstallationSteps::filled($current) === [];
            $product->forceFill(['installation_steps' => $isEmpty ? null : $current])->save();
        } catch (\Throwable $e) {
            array_walk($uploaded, fn (string $path) => FileUploadHelper::delete($path));
            throw $e;
        }

        foreach (array_filter($obsolete) as $path) {
            FileUploadHelper::delete($path);
        }
    }
}
