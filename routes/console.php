<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ogni giorno a mezzanotte: il lunedì scan sempre, gli altri giorni solo se l'ultimo ha trovato novità (spoiler in corso)
Schedule::command('cards:scan --auto')->dailyAt('00:00');

// prezzi Cardmarket ogni giorno, anche quando lo scan viene saltato (il listino nuovo esce nella notte)
Schedule::command('cards:prices')->dailyAt('05:00');
