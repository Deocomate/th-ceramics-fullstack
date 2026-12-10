<?php

namespace App\Domains\Catalog\Http\Admin;

use App\Domains\Catalog\Domain\ProductInstallationSteps;
use App\Domains\Catalog\Domain\ProductTypeRegistry;
use App\Domains\Catalog\Infrastructure\Services\CatalogQueryService;
use App\Domains\Catalog\Infrastructure\Services\ProductDetailExtrasService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductDetailExtrasController extends Controller
{
    public function __construct(
        private readonly CatalogQueryService $queryService,
        private readonly ProductDetailExtrasService $service,
    ) {}

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        abort_unless(ProductTypeRegistry::get($type) !== null, 404);
        $product = $this->queryService->find($type, $id);

        $rules = [
            'project_ids' => ['nullable', 'array', 'max:30'],
            'project_ids.*' => ['integer', 'distinct', Rule::exists('du_an', 'du_an_id')],
        ];
        if (ProductInstallationSteps::supports($type)) {
            $rules += [
                'installation_titles' => ['nullable', 'array'],
                'installation_titles.*' => ['nullable', 'array', 'max:'.ProductInstallationSteps::STEP_COUNT],
                'installation_titles.*.*' => ['nullable', 'string', 'max:255'],
                'installation_images' => ['nullable', 'array'],
                'installation_images.*' => ['nullable', 'array', 'max:'.ProductInstallationSteps::STEP_COUNT],
                'installation_images.*.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                'installation_remove' => ['nullable', 'array'],
            ];
        }

        $data = $request->validate($rules, [
            'project_ids.max' => 'Mỗi sản phẩm gắn tối đa 30 công trình.',
            'project_ids.*.exists' => 'Có công trình không còn tồn tại, vui lòng tải lại trang.',
            'installation_titles.*.*.max' => 'Tiêu đề bước thi công không được vượt quá 255 ký tự.',
            'installation_images.*.*.mimes' => 'Ảnh bước thi công phải có định dạng jpg, jpeg, png hoặc webp.',
            'installation_images.*.*.max' => 'Ảnh bước thi công không được vượt quá 5MB.',
        ]);

        $this->service->syncProjects($product, $data['project_ids'] ?? []);

        if (ProductInstallationSteps::supports($type)) {
            $this->service->updateInstallationSteps(
                $product,
                $data['installation_titles'] ?? [],
                $request->file('installation_images', []),
                (array) $request->input('installation_remove', []),
                $type.'/installation'
            );
        }

        return back()->with('success', 'Đã lưu hướng dẫn thi công và công trình của sản phẩm.');
    }
}
