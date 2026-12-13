<?php

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskReminder;
use Illuminate\Support\Facades\Notification;

test('a task can store a reminder and a due notification is sent once', function () {
    Notification::fake();

    $owner = User::factory()->create();
    $participant = User::factory()->create();
    $task = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Rapport mensuel',
        'description' => 'Description',
        'date_debut' => '2026-12-10',
        'date_fin' => '2026-12-20',
        'lieu' => 'Bureau',
        'statut' => 'En cours',
        'reminder_at' => now()->subMinute(),
    ]);
    $task->users()->attach($participant);

    $this->artisan('tasks:send-reminders')->assertSuccessful();

    Notification::assertSentTo($owner, TaskReminder::class);
    Notification::assertSentTo($participant, TaskReminder::class);
    expect($task->fresh()->reminder_sent_at)->not->toBeNull();

    $this->artisan('tasks:send-reminders')->assertSuccessful();
    Notification::assertCount(2);
});

test('a completed task does not receive a reminder', function () {
    Notification::fake();

    $owner = User::factory()->create();
    $task = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Tâche terminée',
        'description' => 'Description',
        'date_debut' => '2026-12-10',
        'date_fin' => '2026-12-20',
        'lieu' => 'Bureau',
        'statut' => 'Terminée',
        'reminder_at' => now()->subMinute(),
    ]);

    $this->artisan('tasks:send-reminders')->assertSuccessful();

    Notification::assertNothingSent();
    expect($task->fresh()->reminder_sent_at)->toBeNull();
});
