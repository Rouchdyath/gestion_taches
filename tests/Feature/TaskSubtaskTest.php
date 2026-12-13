<?php

use App\Models\Task;
use App\Models\User;

test('a task participant can create toggle and delete subtasks', function () {
    $owner = User::factory()->create();
    $participant = User::factory()->create();
    $task = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Tâche avec étapes',
        'description' => 'Description',
        'date_debut' => '2026-12-10',
        'date_fin' => '2026-12-20',
        'lieu' => 'Bureau',
        'statut' => 'En cours',
        'progression' => 0,
    ]);
    $task->users()->attach($participant);

    $this->actingAs($participant)
        ->post(route('tasks.subtasks.store', $task), ['title' => 'Préparer le document'])
        ->assertRedirect(route('tasks.show', $task));

    $subtask = $task->fresh()->subtasks()->firstOrFail();
    expect($subtask->completed)->toBeFalse();

    $this->actingAs($participant)
        ->patch(route('tasks.subtasks.toggle', [$task, $subtask]))
        ->assertRedirect(route('tasks.show', $task));

    expect($subtask->fresh()->completed)->toBeTrue();
    expect($task->fresh()->progression)->toBe(100);

    $this->actingAs($participant)
        ->delete(route('tasks.subtasks.destroy', [$task, $subtask]))
        ->assertRedirect(route('tasks.show', $task));

    expect($task->fresh()->subtasks)->toBeEmpty();
});

test('a task progress reflects the proportion of completed subtasks', function () {
    $owner = User::factory()->create();
    $task = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Tâche proportionnelle',
        'description' => 'Description',
        'date_debut' => '2026-12-10',
        'date_fin' => '2026-12-20',
        'lieu' => 'Bureau',
        'statut' => 'En cours',
        'progression' => 0,
    ]);

    $first = $task->subtasks()->create([
        'created_by' => $owner->id,
        'title' => 'Première étape',
        'completed' => false,
    ]);
    $task->subtasks()->create([
        'created_by' => $owner->id,
        'title' => 'Deuxième étape',
        'completed' => false,
    ]);

    $this->actingAs($owner)
        ->patch(route('tasks.subtasks.toggle', [$task, $first]))
        ->assertRedirect(route('tasks.show', $task));

    expect($task->fresh()->progression)->toBe(50);
});

test('an outsider cannot manage subtasks', function () {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $task = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Tâche privée',
        'description' => 'Description',
        'date_debut' => '2026-12-10',
        'date_fin' => '2026-12-20',
        'lieu' => 'Bureau',
        'statut' => 'En attente',
    ]);

    $this->actingAs($outsider)
        ->post(route('tasks.subtasks.store', $task), ['title' => 'Accès interdit'])
        ->assertForbidden();

    expect($task->fresh()->subtasks)->toBeEmpty();
});
