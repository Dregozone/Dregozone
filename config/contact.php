<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Contact form acknowledgement
    |--------------------------------------------------------------------------
    |
    | The acknowledgement email tells the sender when to expect a reply. Each address gets at most
    | one acknowledgement per throttle window, so the form can't be used to flood someone's inbox.
    |
    */

    'reply_time' => env('CONTACT_REPLY_TIME', 'usually within two working days'),

    'acknowledgement_throttle_minutes' => 60,

    /*
    |--------------------------------------------------------------------------
    | Unanswered work requests
    |--------------------------------------------------------------------------
    |
    | Work requests still new or only read after this many hours are reported to the admin by the
    | daily contact:remind-unanswered command and counted in the daily stats.
    |
    */

    'unanswered_after_hours' => 48,

];
