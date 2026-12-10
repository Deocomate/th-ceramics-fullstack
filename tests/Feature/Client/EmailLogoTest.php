<?php

namespace Tests\Feature\Client;

use App\Domains\Content\Infrastructure\Mail\ContactFormMail;
use App\Domains\Identity\Infrastructure\Models\User;
use App\Domains\Identity\Infrastructure\Notifications\VerifyEmailQueued;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class EmailLogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_mailable_carries_the_logo_inline(): void
    {
        Mail::to('khach@example.com')->sendNow(new ContactFormMail([
            'name' => 'Khách',
            'email' => 'khach@example.com',
            'phone' => '0900000000',
            'message' => 'Xin báo giá.',
        ]));

        $this->assertLogoIsInline($this->lastSentEmail());
    }

    public function test_notification_carries_the_logo_inline(): void
    {
        User::factory()->create(['email_verified_at' => null])->notifyNow(new VerifyEmailQueued);

        $this->assertLogoIsInline($this->lastSentEmail());
    }

    private function lastSentEmail(): Email
    {
        return Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
    }

    private function assertLogoIsInline(Email $email): void
    {
        $this->assertCount(1, $email->getAttachments());
        $this->assertSame('inline', $email->getAttachments()[0]->getDisposition());

        // Serialising rewrites the "cid:logo.png" placeholder to the part's real Content-ID.
        $raw = quoted_printable_decode($email->toString());
        $this->assertStringContainsString('cid:'.$email->getAttachments()[0]->getContentId(), $raw);
        $this->assertStringNotContainsString('cid:logo.png', $raw);
        $this->assertStringContainsString('multipart/alternative', $raw);
    }
}
