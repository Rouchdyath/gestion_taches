<?php

use App\Models\Task;
use App\Models\User;

test('a task participant can add a comment and view task history', function () {
    $owner = User::factory()->create();
    $participant = User::factory()->create();
    $task = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Tâche commentée',
        'description' => 'Description',
        'date_debut' => '2026-12-10',
        'date_fin' => '2026-12-20',
        'lieu' => 'Bureau',
        'statut' => 'En attente',
    ]);
    $task->users()->attach($participant);

    $this->actingAs($participant)
        ->post(route('tasks.comments.store', $task), ['body' => 'Le livrable est prêt.'])
        ->assertRedirect(route('tasks.show', $task));

    $this->actingAs($participant)
        ->get(route('tasks.show', $task))
        ->assertSuccessful()
        ->assertSee('Le livrable est prêt.')
        ->assertSee('a ajouté un commentaire');

    expect($task->fresh()->comments)->toHaveCount(1);
    expect($task->fresh()->activities)->toHaveCount(1);
});

test('an outsider cannot comment on a task', function () {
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
        ->post(route('tasks.comments.store', $task), ['body' => 'Accès interdit'])
        ->assertForbidden();

    expect($task->fresh()->comments)->toBeEmpty();
});

test('a comment author or task owner can delete a comment', function () {
    $owner = User::factory()->create();
    $participant = User::factory()->create();
    $task = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Tâche supprimable',
        'description' => 'Description',
        'date_debut' => '2026-12-10',
        'date_fin' => '2026-12-20',
        'lieu' => 'Bureau',
        'statut' => 'En attente',
    ]);
    $task->users()->attach($participant);

    $this->actingAs($participant)
        ->post(route('tasks.comments.store', $task), ['body' => 'Commentaire temporaire'])
        ->assertRedirect();

    $comment = $task->fresh()->comments()->firstOrFail();

    $this->actingAs($owner)
        ->delete(route('tasks.comments.destroy', [$task, $comment]))
        ->assertRedirect(route('tasks.show', $task));

    expect($task->fresh()->comments)->toBeEmpty();
});
