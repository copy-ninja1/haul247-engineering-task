<?php

use App\Providers\AppServiceProvider;
use App\Providers\EventServiceProvider;
use App\Providers\RepositoryServiceProvider;

return [
    AppServiceProvider::class,
    App\Providers\HorizonServiceProvider::class,
    EventServiceProvider::class,
    RepositoryServiceProvider::class,
];
