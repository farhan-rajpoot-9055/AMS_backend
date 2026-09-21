<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\RoleController as AdminRole;
use App\Http\Controllers\Admin\UserControllers as AdminUser;
use App\Http\Controllers\Admin\SettingController as AdminSetting;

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

//Route::get('/', function () {
//    return view('welcome');
//});
//
//Route::get('/home', function () {
//    return view('home');
//});

Route::prefix('admin')->middleware(['auth'])->group(function () {
    Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard.index');

    Route::get('roles/reload-permissions/{id}', [AdminRole::class, 'reloadPermissions'])->name('roles.updates');
    Route::get('roles/reload-permissions', [AdminRole::class, 'reloadPermissions'])->name('roles.creates');
    Route::resource('roles', AdminRole::class);
    Route::resource('users', AdminUser::class);

    Route::get('settings/remove/{id}', [AdminSetting::class, 'remove'])->name('settings.removes');
    Route::get('settings', [AdminSetting::class, 'index'])->name('settings.indexs');
    Route::post('settings', [AdminSetting::class, 'update'])->name('settings.updates');
});
