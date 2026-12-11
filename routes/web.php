<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingPageController::class, 'landing'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'login'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])->middleware('throttle:6,1')->name('login.attempt');
    Route::get('/register', [RegisterController::class, 'register'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:6,1')->name('register.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:password-reset')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/notes', [ResourceController::class, 'index'])->name('notes.index');
    Route::get('/notes/upload', [ResourceController::class, 'create'])->name('notes.create');
    Route::post('/notes', [ResourceController::class, 'store'])->name('notes.store');
    Route::get('/my-uploads', [ResourceController::class, 'mine'])->name('notes.mine');

    Route::whereNumber(['resource', 'comment'])->group(function () {
        Route::get('/notes/{resource}', [ResourceController::class, 'show'])->name('notes.show');
        Route::get('/notes/{resource}/edit', [ResourceController::class, 'edit'])->name('notes.edit');
        Route::put('/notes/{resource}', [ResourceController::class, 'update'])->name('notes.update');
        Route::delete('/notes/{resource}', [ResourceController::class, 'destroy'])->name('notes.destroy');
        Route::get('/notes/{resource}/preview', [ResourceController::class, 'preview'])->name('notes.preview');
        Route::get('/notes/{resource}/download', [ResourceController::class, 'download'])->name('notes.download');

        Route::middleware('throttle:engagement')->group(function () {
            Route::post('/notes/{resource}/bookmark', [BookmarkController::class, 'store'])->name('bookmarks.store');
            Route::delete('/notes/{resource}/bookmark', [BookmarkController::class, 'destroy'])->name('bookmarks.destroy');
            Route::put('/notes/{resource}/rating', [RatingController::class, 'update'])->name('ratings.update');
            Route::delete('/notes/{resource}/rating', [RatingController::class, 'destroy'])->name('ratings.destroy');
            Route::post('/notes/{resource}/comments', [CommentController::class, 'store'])->name('comments.store');
            Route::put('/comments/{comment}', [CommentController::class, 'update'])->name('comments.update');
            Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
            Route::post('/notes/{resource}/reports', [ReportController::class, 'store'])->name('reports.store');
        });
    });

    Route::get('/saved', [BookmarkController::class, 'index'])->name('bookmarks.index');

    Route::get('/settings', [SettingsController::class, 'settings'])->name('settings');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::put('/settings/preferences', [SettingsController::class, 'updatePreferences'])->name('settings.preferences');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');

    Route::middleware('can:access-admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::patch('/reports/{report}', [Admin\ReportController::class, 'update'])->name('reports.update');

        Route::get('/notes', [Admin\ResourceController::class, 'index'])->name('resources.index');
        Route::patch('/notes/{resource}', [Admin\ResourceController::class, 'update'])->name('resources.update');
        Route::delete('/notes/{resource}', [Admin\ResourceController::class, 'destroy'])->name('resources.destroy');

        Route::get('/comments', [Admin\CommentController::class, 'index'])->name('comments.index');
        Route::patch('/comments/{comment}', [Admin\CommentController::class, 'update'])->name('comments.update');
        Route::delete('/comments/{comment}', [Admin\CommentController::class, 'destroy'])->name('comments.destroy');

        Route::get('/catalog', [Admin\CatalogController::class, 'index'])->name('catalog.index');
        Route::post('/subjects', [Admin\CatalogController::class, 'storeSubject'])->name('subjects.store');
        Route::put('/subjects/{subject}', [Admin\CatalogController::class, 'updateSubject'])->name('subjects.update');
        Route::delete('/subjects/{subject}', [Admin\CatalogController::class, 'destroySubject'])->name('subjects.destroy');
        Route::post('/courses', [Admin\CatalogController::class, 'storeCourse'])->name('courses.store');
        Route::put('/courses/{course}', [Admin\CatalogController::class, 'updateCourse'])->name('courses.update');
        Route::delete('/courses/{course}', [Admin\CatalogController::class, 'destroyCourse'])->name('courses.destroy');

        Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
    });
});
