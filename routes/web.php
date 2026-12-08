<?php

use Illuminate\Support\Facades\Route;

$mock = config('ekskulku.mock', false);

if ($mock && ! app()->environment('local')) {
    throw new \RuntimeException('Preview hanya boleh digunakan secara lokal.');
}

if ($mock) {
    Route::middleware('preview.local')
        ->group(base_path('routes/preview.php'));
} else {
    require base_path('routes/real.php');
}
