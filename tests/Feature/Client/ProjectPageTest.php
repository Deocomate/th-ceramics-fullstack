<?php

use App\Domains\Content\Infrastructure\Models\Project;
use App\Domains\Content\Infrastructure\Models\ProjectCategory;

test('project listing uses custom pagination and preserves category query string', function () {
    $category = ProjectCategory::query()->create([
        'ten_danh_muc' => 'Gốm Việt',
        'is_delete' => 0,
    ]);

    for ($i = 1; $i <= 9; $i++) {
        Project::query()->create([
            'ten_du_an' => 'Dự án phân trang '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            'dia_diem' => 'Hà Nội',
            'san_pham' => 'Gốm sứ',
            'nam' => 2026,
            'images' => ['assets/images/factory-01.webp'],
            'danh_muc_du_an_id' => $category->danh_muc_du_an_id,
            'slug' => 'du-an-phan-trang-'.$i,
        ]);
    }

    $this->get(route('client.projects.index', ['category' => 'gom-viet']))
        ->assertOk()
        ->assertSee('aria-label="Pagination"', false)
        ->assertSee('data-pagination-region="projects"', false)
        ->assertSee('category=gom-viet', false)
        ->assertSee('page=2', false);
});


test('project detail gallery shows every image and never leaves a lone slot', function (int $total) {
    $category = ProjectCategory::query()->create(['ten_danh_muc' => 'Chùa', 'is_delete' => 0]);
    $images = array_map(fn (int $i) => "du-an/anh-{$i}.webp", range(1, $total));

    $project = Project::query()->create([
        'ten_du_an' => 'Chùa Phật Học',
        'dia_diem' => 'Cần Thơ',
        'san_pham' => 'Ngói âm dương',
        'images' => $images,
        'danh_muc_du_an_id' => $category->danh_muc_du_an_id,
        'slug' => 'chua-phat-hoc',
    ]);

    $rows = $project->galleryRows();

    expect(array_merge(...$rows))->toBe($images);

    foreach ($rows as $row) {
        expect(count($row))->toBeLessThanOrEqual(4)->toBeGreaterThanOrEqual(min(2, $total));
    }

    $html = $this->get(route('client.projects.detail', $project->slug))->assertOk()->getContent();

    expect(substr_count($html, 'data-gallery="project-gallery"'))->toBe($total);
})->with([1, 2, 3, 5, 7, 9, 11, 25]);
