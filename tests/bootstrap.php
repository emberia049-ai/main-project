<?php

require dirname(__DIR__).'/vendor/autoload.php';

// Isolated controller tests use Laravel facades without booting the full kernel.
foreach ([
    'App' => Illuminate\Support\Facades\App::class,
    'Auth' => Illuminate\Support\Facades\Auth::class,
    'Artisan' => Illuminate\Support\Facades\Artisan::class,
    'Cache' => Illuminate\Support\Facades\Cache::class,
    'DB' => Illuminate\Support\Facades\DB::class,
    'Log' => Illuminate\Support\Facades\Log::class,
    'Route' => Illuminate\Support\Facades\Route::class,
    'Schema' => Illuminate\Support\Facades\Schema::class,
    'Session' => Illuminate\Support\Facades\Session::class,
    'Storage' => Illuminate\Support\Facades\Storage::class,
] as $alias => $facade) {
    if (!class_exists($alias, false)) {
        class_alias($facade, $alias);
    }
}
