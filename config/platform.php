<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Borrowing
    |--------------------------------------------------------------------------
    |
    | When this is off, customers cannot apply for loans and do not see them.
    | Anyone who already has an open loan can still view and repay it.
    |
    */

    'borrowing_enabled' => (bool) env('BORROWING_ENABLED', false),

];
