<?php

namespace App\Support\DraftAssistant;

use RuntimeException;

/**
 * The draft assistant couldn't produce suggestions. The message is safe to show the admin.
 */
class DraftAssistantException extends RuntimeException
{
    public static function unreachable(): self
    {
        return new self("Couldn't reach the model. Check that it's running and try again.");
    }

    public static function unusableReply(): self
    {
        return new self('The model replied, but not with suggestions I could use. Try again.');
    }
}
