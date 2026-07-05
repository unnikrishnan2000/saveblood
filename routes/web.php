<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthenticationController;

Route::get('/', function () {
    return view('welcome');
});
Route::get("dashboard", [AuthenticationController::class, 'dashboard'])->name("dashboard");
