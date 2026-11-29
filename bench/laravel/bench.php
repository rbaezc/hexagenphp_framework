<?php
// Loaded without the "web" middleware group (no session, cookies or CSRF),
// like an API route. Laravel's global middleware still runs.
use App\Http\Controllers\BenchController;
use Illuminate\Support\Facades\Route;

Route::get('/json', [BenchController::class, 'hello']);
Route::get('/db', [BenchController::class, 'db']);
Route::get('/list', [BenchController::class, 'list']);
