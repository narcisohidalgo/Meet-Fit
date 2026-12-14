<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user()->only(['id', 'name', 'apellidos', 'tipo', 'email', 'email_verified_at', 'created_at', 'updated_at']);
});
