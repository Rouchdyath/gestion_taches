<?php

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskStatusChanged;
use Illuminate\Support\Facades\Notification;

test('a user only sees tasks they created or were assigned to', function () {
    $owner = User::factory()->create();
    $assignee = User::factory()->create();
    $teammate = User::factory()->create(['name' => 'Membre visible']);

    $createdTask = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Tâche créée',
        'description' => 'Description',
        'date_debut' => '2026-08-21',
        'date_fin' => '2026-08-22',
        'lieu' => 'Bureau',
        'statut' => 'En attente',
    ]);
    $assignedTask = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Tâche assignée',
        'description' => 'Description',
        'date_debut' => '2026-08-21',
        'date_fin' => '2026-08-22',
        'lieu' => 'Bureau',
        'statut' => 'En attente',
    ]);
    $hiddenTask = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Tâche cachée',
        'description' => 'Description',
        'date_debut' => '2026-08-21',
        'date_fin' => '2026-08-22',
        'lieu' => 'Bureau',
        'statut' => 'En attente',
    ]);

    $assignedTask->users()->attach([$assignee->id, $teammate->id]);

    $this->actingAs($assignee)
        ->get(route('tasks.index'))
        ->assertSuccessful()
        ->assertSee($assignedTask->nom)
        ->assertSee($teammate->name)
        ->assertDontSee($createdTask->nom)
        ->assertDontSee($hiddenTask->nom);

    expect($createdTask->users)->toHaveCount(0);
});

test('a user cannot open a project they do not own or belong to', function () {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $project = Project::create([
        'user_id' => $owner->id,
        'name' => 'Projet privé',
        'description' => 'Description',
    ]);

    $this->actingAs($outsider)
        ->get(route('projects.show', $project))
        ->assertForbidden();
});

test('the task owner can add, view and remove participants', function () {
    $owner = User::factory()->create();
    $participant = User::factory()->create(['name' => 'Participant']);
    $otherParticipant = User::factory()->create(['name' => 'Autre participant']);
    $task = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Tâche collaborative',
        'description' => 'Description',
        'date_debut' => '2026-08-21',
        'date_fin' => '2026-08-22',
        'lieu' => 'Bureau',
        'statut' => 'En attente',
    ]);

    $this->actingAs($owner)
        ->post(route('tasks.participants.store', $task), ['email' => $participant->email])
        ->assertRedirect(route('tasks.participants', $task));

    expect($task->fresh()->users->modelKeys())->toContain($participant->id);

    $this->actingAs($participant)
        ->get(route('tasks.participants', $task))
        ->assertSuccessful()
        ->assertSee($participant->name);

    $this->actingAs($participant)
        ->post(route('tasks.participants.store', $task), ['email' => $otherParticipant->email])
        ->assertForbidden();

    $this->actingAs($owner)
        ->delete(route('tasks.participants.destroy', [$task, $participant]))
        ->assertRedirect(route('tasks.participants', $task));

    expect($task->fresh()->users->modelKeys())->not->toContain($participant->id);
});

test('a user can consult the tasks they participate in', function () {
    $owner = User::factory()->create();
    $participant = User::factory()->create();
    $task = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Tâche à consulter',
        'description' => 'Description',
        'date_debut' => '2026-08-21',
        'date_fin' => '2026-08-22',
        'lieu' => 'Bureau',
        'statut' => 'En attente',
    ]);
    $task->users()->attach($participant);

    $this->actingAs($participant)
        ->get(route('tasks.participating'))
        ->assertSuccessful()
        ->assertSee($task->nom);
});

test('the project owner can manage participants on its tasks', function () {
    $projectOwner = User::factory()->create();
    $taskCreator = User::factory()->create();
    $participant = User::factory()->create();
    $project = Project::create([
        'user_id' => $projectOwner->id,
        'name' => 'Projet partagé',
        'description' => 'Description',
    ]);
    $task = Task::create([
        'creator_id' => $taskCreator->id,
        'project_id' => $project->id,
        'nom' => 'Tâche du projet',
        'description' => 'Description',
        'date_debut' => '2026-08-21',
        'date_fin' => '2026-08-22',
        'lieu' => 'Bureau',
        'statut' => 'En attente',
    ]);

    $this->actingAs($projectOwner)
        ->post(route('tasks.participants.store', $task), ['email' => $participant->email])
        ->assertRedirect(route('tasks.participants', $task));

    expect($task->fresh()->users->modelKeys())->toContain($participant->id);
});

test('a participant email must belong to an existing account', function () {
    $owner = User::factory()->create();
    $task = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Tâche email',
        'description' => 'Description',
        'date_debut' => '2026-08-21',
        'date_fin' => '2026-08-22',
        'lieu' => 'Bureau',
        'statut' => 'En attente',
    ]);

    $this->actingAs($owner)
        ->post(route('tasks.participants.store', $task), ['email' => 'inconnu@example.com'])
        ->assertSessionHasErrors('email');

    expect($task->fresh()->users)->toBeEmpty();
});

test('the project owner can add and remove a project participant by email', function () {
    $owner = User::factory()->create();
    $participant = User::factory()->create();
    $project = Project::create([
        'user_id' => $owner->id,
        'name' => 'Projet email',
        'description' => 'Description',
    ]);

    $this->actingAs($owner)
        ->post(route('projects.participants.store', $project), ['email' => $participant->email])
        ->assertRedirect(route('projects.show', $project));

    expect($project->fresh()->users->modelKeys())->toContain($participant->id);

    $this->actingAs($owner)
        ->delete(route('projects.participants.destroy', [$project, $participant]))
        ->assertRedirect(route('projects.show', $project));

    expect($project->fresh()->users->modelKeys())->not->toContain($participant->id);
});

test('a project participant sees all tasks in the project', function () {
    $owner = User::factory()->create();
    $participant = User::factory()->create();
    $project = Project::create([
        'user_id' => $owner->id,
        'name' => 'Projet filtré',
        'description' => 'Description',
    ]);
    $visibleTask = Task::create([
        'creator_id' => $owner->id,
        'project_id' => $project->id,
        'nom' => 'Tâche visible',
        'description' => 'Description',
        'date_debut' => '2026-08-21',
        'date_fin' => '2026-08-22',
        'lieu' => 'Bureau',
        'statut' => 'En attente',
    ]);
    $hiddenTask = Task::create([
        'creator_id' => $owner->id,
        'project_id' => $project->id,
        'nom' => 'Tâche privée',
        'description' => 'Description',
        'date_debut' => '2026-08-21',
        'date_fin' => '2026-08-22',
        'lieu' => 'Bureau',
        'statut' => 'En attente',
    ]);
    $project->users()->attach($participant);

    $this->actingAs($participant)
        ->get(route('projects.show', $project))
        ->assertSuccessful()
        ->assertSee($visibleTask->nom)
        ->assertSee($hiddenTask->nom);
});

test('a task participant can change its status and notify the owner', function () {
    Notification::fake();
    $owner = User::factory()->create();
    $participant = User::factory()->create();
    $task = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Tâche à modifier',
        'description' => 'Description',
        'date_debut' => '2026-08-21',
        'date_fin' => '2026-08-22',
        'lieu' => 'Bureau',
        'statut' => 'En attente',
    ]);
    $task->users()->attach($participant);

    $this->actingAs($participant)
        ->patch(route('tasks.status', $task), ['statut' => 'En cours'])
        ->assertRedirect();

    expect($task->fresh()->statut)->toBe('En cours');
    Notification::assertSentTo($owner, TaskStatusChanged::class);
});

test('an outsider cannot change a task status', function () {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $task = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Tâche privée',
        'description' => 'Description',
        'date_debut' => '2026-08-21',
        'date_fin' => '2026-08-22',
        'lieu' => 'Bureau',
        'statut' => 'En attente',
    ]);

    $this->actingAs($outsider)
        ->patch(route('tasks.status', $task), ['statut' => 'Terminée'])
        ->assertForbidden();
});

test('a project owner is automatically a participant and can assign themselves to a task', function () {
    $owner = User::factory()->create();

    $this->actingAs($owner)
        ->post(route('projects.store'), [
            'name' => 'Projet personnel',
            'description' => 'Description',
            'statut' => 'En cours',
        ])
        ->assertRedirect(route('projects.index'));

    $project = Project::where('name', 'Projet personnel')->firstOrFail();
    expect($project->users->modelKeys())->toContain($owner->id);

    $this->actingAs($owner)
        ->post(route('tasks.store'), [
            'project_id' => $project->id,
            'nom' => 'Ma tâche',
            'description' => 'Description',
            'date_debut' => '2026-12-12',
            'date_fin' => '2026-12-20',
            'lieu' => 'Bureau',
            'statut' => 'En cours',
            'priorite' => 'Normale',
            'progression' => 0,
            'assign_to_me' => 1,
        ])
        ->assertRedirect(route('tasks.index'));

    $task = Task::where('nom', 'Ma tâche')->firstOrFail();
    expect($task->users->modelKeys())->toContain($owner->id);

    $this->actingAs($owner)
        ->get(route('tasks.participating'))
        ->assertSuccessful()
        ->assertSee('Ma tâche');
});
