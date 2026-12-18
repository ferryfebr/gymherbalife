<?php

/*
|--------------------------------------------------------------------------
| index.php untuk public_html DomaiNesia (Laravel di luar public_html)
|--------------------------------------------------------------------------
| Aplikasi Laravel disimpan di: /home/USER/gymherbalife
| File ini disimpan di:         /home/USER/public_html/index.php
|
| Path di bawah relatif terhadap public_html (../ = /home/USER).
| Jika nama folder aplikasi bukan "gymherbalife", sesuaikan ketiga path di bawah.
*/

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Maintenance mode...
if (file_exists($maintenance = __DIR__.'/../gymherbalife/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Autoloader Composer...
require __DIR__.'/../gymherbalife/vendor/autoload.php';

// Bootstrap Laravel...
/** @var Application $app */
$app = require_once __DIR__.'/../gymherbalife/bootstrap/app.php';

$app->handleRequest(Request::capture());
