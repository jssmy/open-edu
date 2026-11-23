<?php

arch('Volunteering Domain y Application no importan Illuminate')
    ->expect([
        'App\Modules\Volunteering\Domain',
        'App\Modules\Volunteering\Application',
    ])
    ->not->toUse('Illuminate')
    ->ignoring('App\Shared');
