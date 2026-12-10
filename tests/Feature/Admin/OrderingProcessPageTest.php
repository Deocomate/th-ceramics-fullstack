<?php

use App\Domains\Content\Infrastructure\Models\OrderingProcessConfig;
use App\Domains\Identity\Infrastructure\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('ordering process page shows the default steps as html before any admin edit', function () {
    $this->get(route('client.dich-vu.quy-trinh-dat-hang'))
        ->assertOk()
        ->assertSee('Bước 01 - Nắm bắt ý tưởng công trình')
        ->assertSee('Sản phẩm có sẵn')
        ->assertSee('Tư vấn màu sắc')
        ->assertSee('Bước 05 - Nhận hàng và nghiệm thu')
        ->assertDontSee('quy-trinh-dat-hang.svg', false);
});

test('admin edits the ordering process and the client page follows', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);

    $this->actingAs($admin)
        ->get(route('admin.pages.ordering_process.edit'))
        ->assertOk()
        ->assertSee('Bước 01 - Nắm bắt ý tưởng công trình', false);

    $this->actingAs($admin)
        ->put(route('admin.pages.ordering_process.update'), [
            'intro' => 'Giới thiệu quy trình',
            'steps' => [
                ['title' => 'Bước A - Liên hệ', 'description' => 'Gọi hotline'],
                ['title' => '', 'description' => ''],
                ['title' => 'Bước B - Chọn mẫu', 'description' => '', 'branches' => [
                    ['title' => 'Mẫu sẵn', 'flow' => 'Xem mẫu > Báo giá → Chốt', 'description' => 'Có sẵn trong kho'],
                    ['title' => '', 'flow' => '', 'description' => ''],
                ]],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $steps = OrderingProcessConfig::query()->first()->steps;
    expect($steps)->toHaveCount(2)
        ->and($steps[1]['branches'])->toHaveCount(1);

    $this->get(route('client.dich-vu.quy-trinh-dat-hang'))
        ->assertOk()
        ->assertSee('Giới thiệu quy trình')
        ->assertSee('Bước A - Liên hệ')
        ->assertSee('Mẫu sẵn')
        ->assertSeeInOrder(['Xem mẫu', 'Báo giá', 'Chốt'])
        ->assertDontSee('Bước 01 - Nắm bắt ý tưởng công trình');
});

test('ordering process update validates limits', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);

    $this->actingAs($admin)
        ->put(route('admin.pages.ordering_process.update'), [
            'steps' => array_fill(0, 13, ['title' => 'x', 'description' => '']),
        ])
        ->assertSessionHasErrors('steps');
});
