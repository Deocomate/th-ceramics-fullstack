<?php

use App\Domains\Commerce\Application\Ports\EcommerceStatusPort;
use App\Domains\Identity\Infrastructure\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

function fakeEcommerce(bool $enabled): void
{
    app()->instance(EcommerceStatusPort::class, new class($enabled) implements EcommerceStatusPort
    {
        public function __construct(private bool $enabled) {}

        public function enabled(): bool
        {
            return $this->enabled;
        }
    });
}

test('changing the profile email requires verifying the new address', function () {
    Notification::fake();
    $user = User::factory()->create(['role' => 'customer', 'email' => 'old@example.test', 'email_verified_at' => now()]);

    $this->actingAs($user)
        ->post(route('client.auth.profile.update'), ['name' => 'Khách', 'email' => 'new@example.test'])
        ->assertRedirect(route('verification.notice'));

    $user->refresh();
    expect($user->email)->toBe('new@example.test')
        ->and($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, \App\Domains\Identity\Infrastructure\Notifications\VerifyEmailQueued::class);
});

test('saving the profile with the same email keeps the account verified', function () {
    Notification::fake();
    $user = User::factory()->create(['role' => 'customer', 'email' => 'same@example.test', 'email_verified_at' => now()]);

    $this->actingAs($user)
        ->post(route('client.auth.profile.update'), ['name' => 'Tên mới', 'email' => 'SAME@example.test', 'phone' => '0900000000'])
        ->assertSessionHas('success_profile');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and($user->fresh()->name)->toBe('Tên mới');
    Notification::assertNothingSent();
});

test('google sign-in is hidden and refused when oauth is not configured', function () {
    config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

    $this->get(route('client.auth.login'))->assertOk()->assertDontSee('Tiếp tục với Google');
    $this->get(route('client.auth.register'))->assertOk()->assertDontSee('Đăng ký bằng Google');
    $this->get(route('client.auth.google'))
        ->assertRedirect(route('client.auth.login'))
        ->assertSessionHasErrors('error');
});

test('google sign-in is offered when oauth is configured', function () {
    config([
        'services.google.client_id' => 'id',
        'services.google.client_secret' => 'secret',
        'services.google.redirect' => 'http://localhost/tai-khoan/google/callback',
    ]);

    $this->get(route('client.auth.login'))->assertOk()->assertSee('Tiếp tục với Google');
});

test('verified customers land on their account page while online ordering is closed', function () {
    fakeEcommerce(false);
    $user = User::factory()->create(['role' => 'customer', 'email_verified_at' => null]);
    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

    $this->actingAs($user)->get($url)->assertRedirect(route('client.auth.profile'));
});

test('login attempts are rate limited', function () {
    foreach (range(1, 10) as $attempt) {
        $this->post(route('client.auth.login.post'), ['email' => 'nobody@example.test', 'password' => 'wrong-pass']);
    }

    $this->post(route('client.auth.login.post'), ['email' => 'nobody@example.test', 'password' => 'wrong-pass'])
        ->assertStatus(429);
});
