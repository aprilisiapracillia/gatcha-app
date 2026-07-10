<?php

use Illuminate\Support\Facades\Route;

// Login / Register page
Route::get('/', function () {
    return view('welcome');
});

// Main application shell (gacha, profile, history, admin panel).
// Client-side JS (public/js/app.js) guards this route: if there is no
// token in localStorage, it redirects the visitor back to "/".
Route::get('/app', function () {
    return view('app');
});
