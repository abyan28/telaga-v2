<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Route setiap modul ditulis di routes/modul/<modul>.php dan dimuat otomatis di sini.
foreach (glob(__DIR__.'/modul/*.php') as $berkasRoute) {
    require $berkasRoute;
}
