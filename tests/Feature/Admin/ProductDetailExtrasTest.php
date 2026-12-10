<?php

use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Catalog\Infrastructure\ProductWriter;
use App\Domains\Content\Infrastructure\Models\Project;
use App\Domains\Content\Infrastructure\Models\ProjectCategory;
use App\Domains\Identity\Infrastructure\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
    $this->admin = User::factory()->create(['role' => 'superadmin']);
    $this->category = ProjectCategory::create(['ten_danh_muc' => 'Công trình']);
});

function makeProject(ProjectCategory $category, string $name): Project
{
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

function makeTile(string $type = 'ngoi_am_duong_ct', string $code = 'NAD-EXTRA-1'): Product
{
    return app(ProductWriter::class)->create($type, [
        'code' => $code,
        'name' => 'Ngói thử '.$code,
        'images' => ['assets/images/ngoi-01.jpg'],
        'price' => 100000,
        'is_delete' => false,
    ]);
}

test('tile edit page shows installation steps and projects card', function () {
    $product = makeTile();
    makeProject($this->category, 'Chùa Thử Nghiệm');

    $this->actingAs($this->admin)
        ->get(route('admin.ngoi-am-duong-ct.edit', $product->public_id))
        ->assertOk()
        ->assertSee('Hướng dẫn thi công (3 bước mỗi loại mái)')
        ->assertSee('installation_titles[be_tong][2]', false)
        ->assertSee('installation_titles[go][0]', false)
        ->assertSee('Chùa Thử Nghiệm');
});

test('non tile edit page shows only the projects part', function () {
    $product = app(ProductWriter::class)->create('gach_trang_tri_ct', [
        'code' => 'GTT-EXTRA-1', 'name' => 'Gạch thử', 'price' => 1000, 'is_delete' => false,
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.gach-trang-tri-ct.edit', $product->public_id))
        ->assertOk()
        ->assertSee('Công trình tiêu biểu')
        ->assertDontSee('installation_titles', false);
});

test('admin saves installation steps with images and projects for one product', function () {
    $product = makeTile();
    $other = makeTile('ngoi_am_duong_ct', 'NAD-EXTRA-2');
    $first = makeProject($this->category, 'Công trình A');
    $second = makeProject($this->category, 'Công trình B');

    $this->actingAs($this->admin)
        ->put(route('admin.products.detail-extras.update', ['type' => 'ngoi_am_duong_ct', 'id' => $product->public_id]), [
            'installation_titles' => [
                'be_tong' => ['Chống thấm mái', 'Cán vữa', 'Lợp ngói'],
                'go' => ['Lắp li tô', '', ''],
            ],
            'installation_images' => [
                'be_tong' => [0 => UploadedFile::fake()->image('b1.jpg')],
            ],
            'project_ids' => [$second->du_an_id, $first->du_an_id],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $steps = $product->fresh()->installation_steps;
    expect($steps['be_tong'][0]['title'])->toBe('Chống thấm mái')
        ->and($steps['be_tong'][0]['image'])->not->toBeNull()
        ->and($steps['go'][0]['title'])->toBe('Lắp li tô')
        ->and($steps['go'][1]['title'])->toBe('');

    expect(app(\App\Domains\Catalog\Infrastructure\Services\ProductDetailExtrasService::class)->projectIds($product))
        ->toBe([(int) $second->du_an_id, (int) $first->du_an_id]);
    expect($other->fresh()->installation_steps)->toBeNull();
});

test('clearing every step stores no installation guide and removes images', function () {
    $product = makeTile();
    $url = route('admin.products.detail-extras.update', ['type' => 'ngoi_am_duong_ct', 'id' => $product->public_id]);

    $this->actingAs($this->admin)->put($url, [
        'installation_titles' => ['be_tong' => ['Bước một', '', '']],
        'installation_images' => ['be_tong' => [0 => UploadedFile::fake()->image('b1.jpg')]],
    ]);
    $path = $product->fresh()->installation_steps['be_tong'][0]['image'];

    $this->actingAs($this->admin)->put($url, [
        'installation_titles' => ['be_tong' => ['', '', '']],
        'installation_remove' => ['be_tong' => [0 => '1']],
    ])->assertSessionHasNoErrors();

    expect($product->fresh()->installation_steps)->toBeNull();
    expect(Storage::disk('public')->exists($path) || Storage::disk('local')->exists($path))->toBeFalse();
});

test('detail extras rejects unknown projects and unknown product types', function () {
    $product = makeTile();

    $this->actingAs($this->admin)
        ->put(route('admin.products.detail-extras.update', ['type' => 'ngoi_am_duong_ct', 'id' => $product->public_id]), [
            'project_ids' => [999999],
        ])
        ->assertSessionHasErrors('project_ids.0');

    $this->actingAs($this->admin)
        ->put(route('admin.products.detail-extras.update', ['type' => 'khong_ton_tai', 'id' => 1]))
        ->assertNotFound();
});

test('guests cannot save detail extras', function () {
    $product = makeTile();

    $this->put(route('admin.products.detail-extras.update', ['type' => 'ngoi_am_duong_ct', 'id' => $product->public_id]), [])
        ->assertRedirect();

    expect(\Illuminate\Support\Facades\DB::table('product_projects')->count())->toBe(0);
});
