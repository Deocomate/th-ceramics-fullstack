<?php

namespace App\View\Components\Admin\Catalog;

use App\Domains\Catalog\Domain\ProductInstallationSteps;
use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Catalog\Infrastructure\Services\ProductDetailExtrasService;
use App\Domains\Content\Infrastructure\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

/** Admin card for a product's installation steps and attached projects. */
class ProductDetailExtras extends Component
{
    public bool $showInstallation;

    /** @var array<string, list<array{title: string, image: ?string}>> */
    public array $installationSteps;

    public Collection $projects;

    /** @var list<int> */
    public array $selectedProjectIds;

    public function __construct(public Product $product, ProductDetailExtrasService $service)
    {
        $this->showInstallation = ProductInstallationSteps::supports($product->type_key);
        $this->installationSteps = ProductInstallationSteps::normalize($product->installation_steps);
        $this->selectedProjectIds = array_map('intval', old('project_ids', $service->projectIds($product)));
        $this->projects = Project::query()
            ->orderByDesc('created_at')
            ->get(['du_an_id', 'ten_du_an', 'dia_diem', 'san_pham']);
    }

    public function render(): View
    {
        return view('components.admin.catalog.product-detail-extras');
    }
}
