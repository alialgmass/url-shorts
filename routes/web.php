<?php

use App\Http\Controllers\LinkController;
use App\Models\Link;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::get('links', [LinkController::class, 'index'])->name('links.index');
    Route::post('links', [LinkController::class, 'store'])->name('links.store');
    Route::patch('links/{link}', [LinkController::class, 'update'])->name('links.update');
    Route::delete('links/{link}', [LinkController::class, 'destroy'])->name('links.destroy');
});

Route::get('{shortCode}', function (string $shortCode) {
    $link = Cache::remember('links'.$shortCode, 60 * 60, function () use ($shortCode) {
        return Link::query()->where('short_code', $shortCode)->first();
    });

    if (! $link) {
        abort(404);
    }
    dd($link);

    //$link->increment('clicks');

  //  return redirect()->away($link->original_url);
})->where('shortCode', '[a-zA-Z0-9]{4,10}');

require __DIR__.'/settings.php';
