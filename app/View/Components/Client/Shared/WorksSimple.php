<?php

namespace App\View\Components\Client\Shared;

use App\Domains\Catalog\Infrastructure\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class WorksSimple extends Component
{
    public Collection $works;

    public bool $showNav;

    public function __construct($projects = null, bool $showNav = false, ?Product $product = null)
    {
        $this->works = Works::resolveProjects($projects, $product);
        $this->showNav = $showNav;
    }

    public function render(): View
    {
        return view('components.client.content.shared.works-simple');
    }
}
