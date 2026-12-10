<?php

use App\Domains\Catalog\Infrastructure\ProductWriter;
use App\Domains\Catalog\Infrastructure\Services\ProductDetailExtrasService;
use App\Domains\Content\Infrastructure\Models\Project;
use App\Domains\Content\Infrastructure\Models\ProjectCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function clientTile(string $type, string $code, array $steps = null)
{
    $product = app(ProductWriter::class)->create($type, [
        'code' => $code,
        'name' => 'Ngói khách '.$code,
        'images' => ['assets/images/ngoi-01.jpg'],
        'price' => 100000,
        'is_delete' => false,
    ]);
    if ($steps !== null) {
        $product->forceFill(['installation_steps' => $steps])->save();
    }

    return $product;
}

function clientProject(string $name): Project
{
    $category = ProjectCategory::firstOrCreate(['ten_danh_muc' => 'Công trình']);

    return Project::create([
        'danh_muc_du_an_id' => $category->danh_muc_du_an_id,
        'ten_du_an' => $name,
        'slug' => \Illuminate\Support\Str::slug($name),
        'dia_diem' => 'Hà Nội',
        'san_pham' => 'Ngói',
        'nam' => 2026,
        'images' => ['assets/images/work-01.jpg'],
    ]);
}

test('tile detail shows its own installation steps per roof type', function () {
    $product = clientTile('ngoi_am_duong_ct', 'NAD-VIEW-1', [
        'be_tong' => [['title' => 'Chống thấm riêng', 'image' => null], ['title' => 'Bước hai riêng', 'image' => null], ['title' => '', 'image' => null]],
        'go' => [['title' => 'Lắp li tô riêng', 'image' => null]],
    ]);

    $this->get(route('client.products.ngoi-am-duong.detail', $product->public_id))
        ->assertOk()
        ->assertSee('data-roof-installation', false)
        ->assertSee('MÁI BÊ TÔNG')
        ->assertSee('MÁI GỖ')
        ->assertSee('Chống thấm riêng')
        ->assertSee('Lắp li tô riêng')
        ->assertSee('ỐP MÁI');
});

test('tile detail without steps hides the installation guide but keeps applications', function () {
    $product = clientTile('ngoi_am_duong_ct', 'NAD-VIEW-2');

    $this->get(route('client.products.ngoi-am-duong.detail', $product->public_id))
        ->assertOk()
        ->assertDontSee('data-roof-installation', false)
        ->assertDontSee('Chống thấm mái, tóc khô cắt')
        ->assertSee('ỐP MÁI');
});

test('ngoi hai co detail shows only the roof types that have steps', function () {
    $product = clientTile('ngoi_hai_co_ct', 'NHC-VIEW-1', [
        'go' => [['title' => 'Bước gỗ hài cổ', 'image' => null]],
    ]);

    $this->get(route('client.products.ngoi-hai-co.detail', $product->public_id))
        ->assertOk()
        ->assertSee('Bước gỗ hài cổ')
        ->assertSee('MÁI GỖ')
        ->assertDontSee('MÁI BÊ TÔNG');
});

test('detail page shows the projects chosen for that product', function () {
    $product = clientTile('ngoi_am_duong_ct', 'NAD-VIEW-3');
    $chosen = clientProject('Đình Được Chọn');
    clientProject('Thư Viện Mới Nhất');

    app(ProductDetailExtrasService::class)->syncProjects($product, [$chosen->du_an_id]);

    $this->get(route('client.products.ngoi-am-duong.detail', $product->public_id))
        ->assertOk()
        ->assertSee('ĐÌNH ĐƯỢC CHỌN')
        ->assertDontSee('THƯ VIỆN MỚI NHẤT');
});

test('detail page without chosen projects falls back to the latest projects', function () {
    $product = clientTile('ngoi_hai_van_mieu_ct', 'NHVM-VIEW-1');
    clientProject('Thư Viện Mới Nhất');

    $this->get(route('client.products.ngoi-hai-van-mieu.detail', $product->public_id))
        ->assertOk()
        ->assertSee('Thư Viện Mới Nhất');
});
