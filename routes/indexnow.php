<?php

use Illuminate\Support\Facades\Route;
use Zuber\Kit\Modules\Seo\Http\Controllers\IndexNowKeyController;

// Файл ключа IndexNow в корне сайта: по нему поисковики проверяют, что адреса прислал владелец
Route::get('{key}.txt', IndexNowKeyController::class)->where('key', '[A-Za-z0-9-]{8,128}')->name('kit.indexnow-key');
