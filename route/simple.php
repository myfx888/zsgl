<?php
use think\facade\Route;

// 简化的认证路由 - 专门用于解决登录后无法跳转到管理员后台的问题
Route::group('simple', function () {
    Route::get('login', 'SimpleAuth/login');
    Route::post('doLogin', 'SimpleAuth/doLogin');
    Route::get('dashboard', 'SimpleAuth/dashboard')->middleware('simple_admin');
    Route::get('logout', 'SimpleAuth/logout');
    Route::get('testSession', 'SimpleAuth/testSession');
});