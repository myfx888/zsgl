<?php
use think\facade\Route;

// 首页路由
Route::get('/', 'Index/index');

// 用户认证路由
Route::group('auth', function () {
    Route::get('login', 'Auth/login');
    Route::post('doLogin', 'Auth/doLogin');
    Route::get('register', 'Auth/register');
    Route::post('doRegister', 'Auth/doRegister');
    Route::get('logout', 'Auth/logout');
    Route::get('changePassword', 'Auth/changePassword');
    Route::post('doChangePassword', 'Auth/doChangePassword');
});

// 证书基础路由（无需登录）
Route::get('certificate', 'CertificateController/index');
Route::get('certificate/index', 'CertificateController/index');

// 需要登录的路由组
Route::group('', function () {
    // 用户管理路由
    Route::group('user', function () {
        Route::get('index', 'UserController/index');
        Route::get('add', 'UserController/add');
        Route::post('add', 'UserController/doAdd');
        Route::get('edit/:id', 'UserController/edit');
        Route::post('edit/:id', 'UserController/doEdit');
        Route::delete('delete/:id', 'UserController/delete');
        Route::get('profile', 'UserController/profile');
        Route::post('profile', 'UserController/doProfile');
        Route::get('getUserList', 'UserController/getUserList');
        Route::get('resetPassword/:id', 'UserController/resetPassword');
        Route::post('resetPassword/:id', 'UserController/doResetPassword');
    });
    
    // 证书管理路由
    Route::group('certificate', function () {
        Route::get('index', 'CertificateController/index');
        Route::get('add', 'CertificateController/add');
        Route::post('add', 'CertificateController/doAdd');
        Route::get('edit/:id', 'CertificateController/edit');
        Route::post('edit/:id', 'CertificateController/doEdit');
        Route::get('detail/:id', 'CertificateController/detail');
        Route::delete('delete/:id', 'CertificateController/delete');
        Route::get('download/:id', 'CertificateController/download');
        Route::post('uploadFile', 'CertificateController/uploadFile');
        Route::get('import', 'CertificateController/import');
        Route::post('doImport', 'CertificateController/doImport');
        Route::get('downloadTemplate', 'CertificateController/downloadTemplate');
        Route::get('getCertificateList', 'CertificateController/getCertificateList');
    });
    
    // 搜索路由
    Route::group('search', function () {
        Route::get('advanced', 'Search/advanced');
        Route::post('doSearch', 'Search/doSearch');
        Route::get('history', 'Search/history');
        Route::get('export', 'Search/export');
    });
    
    // 证书验证路由（无需登录）
    Route::group('verification', function () {
        Route::get('/', 'Verification/index');
        Route::post('verify', 'Verification/verify');
        Route::get('result', 'Verification/result');
        Route::post('switchLanguage', 'Verification/switchLanguage');
    });
    
})->middleware('auth');

// 管理员路由组
Route::group('admin', function () {
    Route::get('index', 'Admin/index');
    Route::get('dashboard', 'Admin/dashboard');
    Route::get('users', 'Admin/users');
    Route::get('certificates', 'Admin/certificates');
    Route::get('logs', 'Admin/logs');
    Route::get('settings', 'Admin/settings');
    Route::post('settings', 'Admin/doSettings');
    Route::post('addUser', 'Admin/addUser');
    Route::post('deleteUser/:id', 'Admin/deleteUser');
    Route::get('editUser/:id', 'Admin/editUser');
    Route::post('editUser/:id', 'Admin/editUser');
    Route::post('resetPassword/:id', 'Admin/resetPassword');
})->middleware('admin');