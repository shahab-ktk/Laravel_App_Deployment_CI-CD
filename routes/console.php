<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('sabzicart:about', function () {
    $this->comment('SabziCart demo application is ready.');
})->purpose('Display a short SabziCart status message');
