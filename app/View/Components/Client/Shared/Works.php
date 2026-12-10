<?php

namespace App\View\Components\Client\Shared;

use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Catalog\Infrastructure\Services\ProductDetailExtrasService;
use App\Domains\Content\Infrastructure\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class Works extends Component
{
    public const LATEST_COUNT = 6;

    public Collection $works;

    public function __construct($projects = null, ?Product $product = null)
    {
        $this->works = self::resolveProjects($projects, $product);
    }

    /**
     * Explicit projects win; otherwise the product's own projects in their
     * chosen order; otherwise the latest projects.
     */
    public static function resolveProjects($projects = null, ?Product $product = null): Collection
    {
        if ($projects !== null) {
            return $projects instanceof Collection ? $projects : collect($projects);
        }

        if ($product !== null) {
            $ids = app(ProductDetailExtrasService::class)->projectIds($product);
            if ($ids !== []) {
                $chosen = Project::query()->whereIn('du_an_id', $ids)->get()
                    ->sortBy(fn (Project $project) => array_search((int) $project->du_an_id, $ids, true))
                    ->values();
                if ($chosen->isNotEmpty()) {
                    return $chosen;
                }
            }
        }

        return Project::query()->latest()->take(self::LATEST_COUNT)->get();
    }

    public function render(): View
    {
        return view('components.client.content.shared.works');
    }
}
