<?php

use App\Http\Controllers\EmailVerificationController;
use Illuminate\Support\Facades\Route;

Route::post('/verification/request', [EmailVerificationController::class, 'requestVerificationCode']);
Route::post('/verification/verify', [EmailVerificationController::class, 'verifyCode']);
