<?php

use App\Models\Project;
use App\Models\Task;
use App\Models\User;

test('a user can filter tasks by status priority and search text', function () {
    $owner = User::factory()->create();
    $matchingTask = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Préparer le lancement',
        'description' => 'Campagne commerciale',
        'date_debut' => '2026-12-10',
        'date_fin' => '2026-12-20',
        'lieu' => 'Paris',
        'statut' => 'En cours',
        'priorite' => 'Haute',
    ]);
    $hiddenTask = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Autre tâche',
        'description' => 'Documentation',
        'date_debut' => '2026-12-10',
        'date_fin' => '2026-12-20',
        'lieu' => 'Lyon',
        'statut' => 'En attente',
        'priorite' => 'Basse',
    ]);

    $this->actingAs($owner)
        ->get(route('tasks.index', [
            'search' => 'lancement',
            'statut' => 'En cours',
            'priorite' => 'Haute',
        ]))
        ->assertSuccessful()
        ->assertSee($matchingTask->nom)
        ->assertDontSee($hiddenTask->nom);
});

test('a user can filter projects by search text and status', function () {
    $owner = User::factory()->create();
    $matchingProject = Project::create([
        'user_id' => $owner->id,
        'name' => 'Refonte mobile',
        'description' => 'Application Android',
        'statut' => 'En cours',
    ]);
    $hiddenProject = Project::create([
        'user_id' => $owner->id,
        'name' => 'Migration serveur',
        'description' => 'Infrastructure',
        'statut' => 'Terminée',
    ]);

    $this->actingAs($owner)
        ->get(route('projects.index', [
            'search' => 'mobile',
            'statut' => 'En cours',
        ]))
        ->assertSuccessful()
        ->assertSee($matchingProject->name)
        ->assertDontSee($hiddenProject->name);
});

test('a user can open task list and calendar views', function () {
    $owner = User::factory()->create();
    $task = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Tâche calendrier',
        'description' => 'Description',
        'date_debut' => '2026-12-10',
        'date_fin' => '2026-12-20',
        'lieu' => 'Bureau',
        'statut' => 'En cours',
        'priorite' => 'Normale',
    ]);

    $this->actingAs($owner)
        ->get(route('tasks.index', ['view' => 'list']))
        ->assertSuccessful()
        ->assertSee('Liste')
        ->assertSee($task->nom);

    $this->actingAs($owner)
        ->get(route('tasks.index', [
            'view' => 'calendar',
            'month' => '2026-12',
        ]))
        ->assertSuccessful()
        ->assertSee('Précédent')
        ->assertSee('Suivant')
        ->assertSee($task->nom);
});
