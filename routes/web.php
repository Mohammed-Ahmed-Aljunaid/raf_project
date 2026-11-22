<?php

use Illuminate\Support\Facades\Route;

// إعادة التوجيه الفوري والمباشر إلى لوحة تحكم الإدارة (Filament Admin)
Route::get('/', function () {
    return redirect('/admin');
});
