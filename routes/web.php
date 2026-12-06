<?php

use App\Http\Controllers\ProjectPreviewController;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['guest']], function () {
    Route::livewire('/', 'pages::auth.login')->name('login');
});

Route::group(['middleware' => ['auth']], function () {

    Route::livewire('/home', 'pages::home.show-home')->name('home');

    Route::livewire('/projects', 'pages::project.show-project')->name('projects');

    Route::livewire('/projects/{id}/manage', 'pages::project.manage.manage-project')->name('manage');

    Route::livewire('/projects/{id}/preview', 'pages::project.preview.preview-project')->name('preview');

    Route::livewire('/projects/{id}/likes-and-comments', 'pages::project.like-comment.show-like-comment-project')->name('like.comment');

    Route::livewire('/profile', 'pages::profile.show-profile')->name('profile');

    Route::livewire('/showcase', 'pages::showcase.index')->name('showcase');

    Route::livewire('/notifications', 'pages::notifications.show-notifications')->name('notifications');
});

Route::middleware(['admin'])->group(function () {

    Route::livewire('/users', 'pages::user.show-user')->name('users');

    Route::livewire('/users/{user}/edit', 'pages::user.edit.edit-user')->name('users.edit');
});

Route::get('/share/{token}/{user}/{project}/{path?}', [ProjectPreviewController::class, 'shared'])
    ->where([
        'token' => '[A-Za-z0-9]+',
        'user' => '[A-Za-z0-9_-]+',
        'project' => '[a-zA-Z0-9_-]+',
        'path' => '.*',
    ])->name('project.share');

Route::get('/{user}/{project}/{path?}', [ProjectPreviewController::class, 'show'])
    ->where([
        'user' => '[A-Za-z0-9_-]+',
        'project' => '[a-zA-Z0-9_-]+',
        'path' => '.*',
    ])->name('project.preview');
