<?php

use App\Domains\Catalog\Infrastructure\Models\DinhMucNgoiAmDuong;
use App\Domains\Catalog\Infrastructure\ProductWriter;

test('ngoi am duong detail renders local calculator applications and installation partials', function () {
    $product = app(ProductWriter::class)->create('ngoi_am_duong_ct', [
        'code' => 'NAD-PARTIALS-001',
        'name' => 'Ngói Âm Dương Partials',
        'images' => ['assets/images/ngoi-01.jpg'],
        'price' => 862000,
        'des' => ['Mô tả test'],
        'size' => 'L200 x W200',
        'size_image' => 'assets/images/ngoi-am-duong-size.webp',
        'is_delete' => false,
    ]);
    $product->forceFill(['installation_steps' => [
        'be_tong' => [['title' => 'Chống thấm mái', 'image' => null]],
    ]])->save();

    DinhMucNgoiAmDuong::query()->create([
        'roof_type' => 'Mái gỗ',
        'tile_type' => '15 cặp/m²',
        'ngoi_am' => 15,
        'ngoi_duong' => 15,
        'diem' => 2,
    ]);

    $this->get(route('client.products.ngoi-am-duong.detail', $product->ngoi_am_duong_ct_id))
        ->assertOk()
        ->assertSee('data-weight-calculator', false)
        ->assertSee('ỐP MÁI')
        ->assertSee('MÁI BÊ TÔNG');
});

test('ngoi am duong detail main gallery has no box shadow or border', function () {
    $product = app(ProductWriter::class)->create('ngoi_am_duong_ct', [
        'code' => 'NAD-GALLERY-FRAME-001',
        'name' => 'Ngói Âm Dương Gallery Frame',
        'images' => ['assets/images/ngoi-01.jpg'],
        'price' => 862000,
        'is_delete' => false,
    ]);

    $this->get(route('client.products.ngoi-am-duong.detail', $product->ngoi_am_duong_ct_id))
        ->assertOk()
        ->assertSee('data-gallery-type="image"', false)
        ->assertSee('shadow-none border-0 ring-0', false)
        ->assertSee('box-shadow: none', false)
        ->assertDontSee('md:shadow-lg');
});
