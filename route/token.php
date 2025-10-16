<?php
use think\facade\Route;

// Token-based认证路由 - 作为Session认证的备用方案
Route::group('token', function () {
    Route::get('login', 'TokenAuth/login');
    Route::post('doLogin', 'TokenAuth/doLogin');
    Route::get('dashboard', 'TokenAuth/dashboard')->middleware('token_auth');
    Route::get('logout', 'TokenAuth/logout');
    Route::get('verifyToken', 'TokenAuth/verifyToken');
});