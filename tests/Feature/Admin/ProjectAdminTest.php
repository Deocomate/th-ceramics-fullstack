<?php

use App\Domains\Content\Infrastructure\Models\Project;
use App\Domains\Content\Infrastructure\Models\ProjectCategory;
use App\Domains\Identity\Infrastructure\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'superadmin']);
    Storage::fake('public');
    $this->category = ProjectCategory::query()->create(['ten_danh_muc' => 'Chùa']);
});

function adminProjectPayload(array $overrides = []): array
{
    return [
        'danh_muc_du_an_id' => test()->category->getKey(),
        'ten_du_an' => 'Chùa Long Nguyên',
        'dia_diem' => 'Bà Rịa - Vũng Tàu',
        'san_pham' => 'Ngói âm dương',
        'nam' => 2019,
        ...$overrides,
    ];
}

function seedAdminProject(string $name, array $images): Project
{
    foreach ($images as $path) {
        Storage::disk('public')->put($path, 'x');
    }

    return Project::query()->create([
        'ten_du_an' => $name,
        'dia_diem' => 'Hà Nội',
        'san_pham' => 'Ngói',
        'danh_muc_du_an_id' => test()->category->getKey(),
        'slug' => \Illuminate\Support\Str::slug($name),
        'images' => $images,
    ]);
}

test('creating a project keeps the chosen image order, cover first, and stores the area', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.du-an.store'), adminProjectPayload([
            'dien_tich' => '1250.5',
            'images' => [
                UploadedFile::fake()->image('a.jpg'),
                UploadedFile::fake()->image('b.jpg'),
                UploadedFile::fake()->image('cover-third.jpg'),
            ],
            'image_order_sent' => '1',
            'image_order' => ['n:2', 'n:0', 'n:1'],
        ]))
        ->assertRedirect(route('admin.du-an.index'));

    $project = Project::query()->firstOrFail();
    expect($project->images)->toHaveCount(3)
        ->and((float) $project->dien_tich)->toBe(1250.5)
        ->and($project->formattedArea())->toBe('1.250,5 m²')
        ->and($project->images[0])->toContain('cover-third');
});

test('creating a project whose slug is already taken picks a new slug instead of failing', function () {
    seedAdminProject('Chùa Long Nguyên', ['du_an/images/old.webp']);

    $this->actingAs($this->admin)
        ->post(route('admin.du-an.store'), adminProjectPayload([
            'images' => [UploadedFile::fake()->image('a.jpg')],
        ]))
        ->assertRedirect(route('admin.du-an.index'));

    expect(Project::query()->pluck('slug')->all())->toEqualCanonicalizing(['chua-long-nguyen', 'chua-long-nguyen-1']);
});

test('a project cannot be created without images', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.du-an.store'), adminProjectPayload())
        ->assertSessionHasErrors('images');

    expect(Project::query()->count())->toBe(0);
});

test('updating a project reorders, removes and adds images and deletes the dropped file', function () {
    $project = seedAdminProject('Đền Trần', ['du_an/images/one.webp', 'du_an/images/two.webp', 'du_an/images/three.webp']);

    $this->actingAs($this->admin)
        ->put(route('admin.du-an.update', $project->du_an_id), adminProjectPayload([
            'ten_du_an' => 'Đền Trần',
            'dien_tich' => '',
            'new_images' => [UploadedFile::fake()->image('new.jpg')],
            'image_order_sent' => '1',
            'image_order' => ['e:du_an/images/three.webp', 'n:0', 'e:du_an/images/one.webp', 'e:du_an/not-mine.webp'],
        ]))
        ->assertSessionHasNoErrors();

    $images = $project->fresh()->images;
    expect($images)->toHaveCount(3)
        ->and($images[0])->toBe('du_an/images/three.webp')
        ->and($images[2])->toBe('du_an/images/one.webp')
        ->and($project->fresh()->dien_tich)->toBeNull();
    Storage::disk('public')->assertMissing('du_an/images/two.webp');
    Storage::disk('public')->assertExists('du_an/images/one.webp');
});

test('updating a project refuses to remove every image', function () {
    $project = seedAdminProject('Đền Trần', ['du_an/images/one.webp']);

    $this->actingAs($this->admin)
        ->put(route('admin.du-an.update', $project->du_an_id), adminProjectPayload([
            'image_order_sent' => '1',
            'image_order' => [],
        ]))
        ->assertSessionHasErrors('images');

    expect($project->fresh()->images)->toBe(['du_an/images/one.webp']);
    Storage::disk('public')->assertExists('du_an/images/one.webp');
});

test('selected projects are deleted together with their images', function () {
    $keep = seedAdminProject('Giữ lại', ['du_an/images/keep.webp']);
    $first = seedAdminProject('Xóa một', ['du_an/images/del1.webp']);
    $second = seedAdminProject('Xóa hai', ['du_an/images/del2.webp']);

    $this->actingAs($this->admin)
        ->delete(route('admin.du-an.bulk-destroy'), ['ids' => [$first->du_an_id, $second->du_an_id]])
        ->assertSessionHas('success', 'Đã xóa 2 dự án.');

    expect(Project::query()->pluck('du_an_id')->all())->toBe([$keep->du_an_id]);
    Storage::disk('public')->assertMissing('du_an/images/del1.webp');
    Storage::disk('public')->assertMissing('du_an/images/del2.webp');
    Storage::disk('public')->assertExists('du_an/images/keep.webp');
});

test('the project list honours the page size, search and shows bulk controls', function () {
    foreach (range(1, 25) as $i) {
        seedAdminProject("Dự án {$i}", []);
    }
    seedAdminProject('Chùa Bái Đính', []);

    $this->actingAs($this->admin)
        ->get(route('admin.du-an.index', ['per_page' => 20]))
        ->assertOk()
        ->assertSee('data-project-select-all', false)
        ->assertSee('Xóa đã chọn')
        ->assertViewHas('duAns', fn ($page) => $page->perPage() === 20 && $page->count() === 20);

    $this->actingAs($this->admin)
        ->get(route('admin.du-an.index', ['per_page' => 7, 'q' => 'Bái Đính']))
        ->assertOk()
        ->assertViewHas('duAns', fn ($page) => $page->perPage() === 10 && $page->total() === 1);
});

test('the project edit form lists the current images as gallery items', function () {
    $project = seedAdminProject('Đền Trần', ['du_an/images/one.webp']);

    $this->actingAs($this->admin)
        ->get(route('admin.du-an.edit', $project->du_an_id))
        ->assertOk()
        ->assertSee('data-project-gallery', false)
        ->assertSee('e:du_an\/images\/one.webp', false)
        ->assertSee('name="dien_tich"', false);
});
