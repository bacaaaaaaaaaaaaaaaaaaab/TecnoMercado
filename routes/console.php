<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;


Schedule::command('pedidos:procesar-vencidos')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('publicaciones:reactivar-pausadas')
    ->everyMinute()
    ->withoutOverlapping();


Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
