<?php

use App\Providers\AppServiceProvider;
use App\Providers\GitVersionFallbackProvider;

return [
    GitVersionFallbackProvider::class,
    AppServiceProvider::class,
];
