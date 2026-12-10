<?php

namespace App\Support;

use Illuminate\Mail\Events\MessageSending;

/**
 * Attaches the header logo to outgoing mail. A remote image is refused by the
 * hotlink rules in .htaccess when a webmail page loads it directly.
 */
class EmbedMailLogo
{
    public const NAME = 'logo.png';

    public function handle(MessageSending $event): void
    {
        if (str_contains((string) $event->message->getHtmlBody(), 'cid:'.self::NAME)) {
            $event->message->embedFromPath(public_path('assets/images/'.self::NAME), self::NAME, 'image/png');
        }
    }
}
