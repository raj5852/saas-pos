<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\SuperadminPanelProvider;
use App\Providers\Filament\UserPanelProvider;
use EragLaravelPwa\EragLaravelPwaServiceProvider;

return [
    AppServiceProvider::class,
    SuperadminPanelProvider::class,
    UserPanelProvider::class,
    EragLaravelPwaServiceProvider::class,
];
