<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Home', [
    'message' => 'Dead Zone działa',
]));

Route::get('/whoami', fn () => request()->user()?->only('id', 'name', 'email'));
