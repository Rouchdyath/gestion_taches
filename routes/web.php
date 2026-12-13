<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ActivityController;

Route::get('/', function () {
    return redirect('/tasks');
});


Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');

Route::get('/invitations/projects/{token}', [ProjectController::class, 'acceptInvitation'])
    ->middleware('signed')
    ->name('projects.invitations.accept');


Route::middleware('auth')->group(function () {
    Route::get('/history', [ActivityController::class, 'index'])
        ->name('history.index');
    Route::get('/tasks/participating', [TaskController::class, 'participating'])
        ->name('tasks.participating');
    Route::get('/notifications/unread', [NotificationController::class, 'unread'])
        ->name('notifications.unread');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read'])
        ->name('notifications.read');
    Route::resource('tasks', TaskController::class);
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])
        ->name('tasks.status');
    Route::get('/tasks/{task}/participants', [TaskController::class, 'participants'])
        ->name('tasks.participants');
    Route::post('/tasks/{task}/participants', [TaskController::class, 'addParticipant'])
        ->name('tasks.participants.store');
    Route::delete('/tasks/{task}/participants/{user}', [TaskController::class, 'removeParticipant'])
        ->name('tasks.participants.destroy');
    Route::post('/tasks/{task}/comments', [TaskController::class, 'storeComment'])
        ->name('tasks.comments.store');
    Route::delete('/tasks/{task}/comments/{comment}', [TaskController::class, 'destroyComment'])
        ->name('tasks.comments.destroy');
    Route::post('/tasks/{task}/subtasks', [TaskController::class, 'storeSubtask'])
        ->name('tasks.subtasks.store');
    Route::patch('/tasks/{task}/subtasks/{subtask}', [TaskController::class, 'toggleSubtask'])
        ->name('tasks.subtasks.toggle');
    Route::delete('/tasks/{task}/subtasks/{subtask}', [TaskController::class, 'destroySubtask'])
        ->name('tasks.subtasks.destroy');
    Route::post('/tasks/{task}/attachments', [TaskController::class, 'storeAttachment'])
        ->name('tasks.attachments.store');
    Route::get('/tasks/{task}/attachments/{attachment}', [TaskController::class, 'downloadAttachment'])
        ->name('tasks.attachments.download');
    Route::delete('/tasks/{task}/attachments/{attachment}', [TaskController::class, 'destroyAttachment'])
        ->name('tasks.attachments.destroy');
});


Route::middleware('auth')->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
    Route::resource('projects', ProjectController::class)->middleware('auth');
    Route::patch('/projects/{project}/status', [ProjectController::class, 'updateStatus'])
        ->name('projects.status');
    Route::post('/projects/{project}/participants', [ProjectController::class, 'addParticipant'])
        ->name('projects.participants.store');
    Route::delete('/projects/{project}/participants/{user}', [ProjectController::class, 'removeParticipant'])
        ->name('projects.participants.destroy');
    Route::post('/projects/{project}/invitations', [ProjectController::class, 'invite'])
        ->name('projects.invitations.store');

});


Route::get('/test-logout', function () {

    Auth::logout();

    request()->session()->invalidate();

    request()->session()->regenerateToken();

    return redirect('/login');

});


require __DIR__.'/auth.php';