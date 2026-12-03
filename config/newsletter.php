<?php

return [

    // Shown beside every sign-up form, so people know what they're agreeing to.
    'frequency' => 'About one email a month. Unsubscribe any time.',

    // How long a confirmation link works.
    'confirmation_days' => 7,

    // At most one confirmation email per address in this many minutes.
    'confirmation_throttle_minutes' => 10,

    // Newsletter issues are queued at about this many per minute.
    'send_per_minute' => 60,

];
