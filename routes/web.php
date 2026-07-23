<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ResepFixerController;
use App\Http\Controllers\SuffixFinderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Route::get('/', function () {
//     return view('welcome');
// });
Route::get('/login', [AuthController::class, 'showLogin'])->name('login.form');
Route::post('/login', [AuthController::class, 'login'])->name('login.do');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/', fn() => redirect()->route('resep.fixer.index'));

Route::prefix('resep-fixer')->middleware('simple.auth')->group(function () {
    Route::get('/', [ResepFixerController::class, 'index'])->name('resep.fixer.index');
    Route::post('/preview', [ResepFixerController::class, 'preview'])->name('resep.fixer.preview');
    Route::post('/apply', [ResepFixerController::class, 'apply'])->name('resep.fixer.apply');

    Route::get('/history', [ResepFixerController::class, 'history'])->name('resep.fixer.history');
    Route::get('/detail/{noResep}', [ResepFixerController::class, 'detail'])
        ->where('noResep', '[0-9]+') // no_resep numeric (YYYYMMDDdddd)
        ->name('resep.fixer.detail');
});
Route::prefix('suffix-finder')->middleware('simple.auth')->group(function () {
    Route::get('/', [SuffixFinderController::class, 'index'])->name('suffix.finder.index');
});
