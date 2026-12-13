<?php

use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\User;
use Illuminate\Support\Facades\URL;

test('a guest can register from an invitation and accept it after logging in', function () {
    $owner = User::factory()->create();
    $project = Project::create([
        'user_id' => $owner->id,
        'name' => 'Projet partagé',
        'description' => 'Description',
        'statut' => 'En cours',
    ]);
    $invitation = $project->invitations()->create([
        'invited_by' => $owner->id,
        'email' => 'nouveau@example.com',
        'token' => 'invitation-inscription',
        'expires_at' => now()->addDay(),
    ]);

    $this->get(URL::signedRoute('projects.invitations.accept', ['token' => $invitation->token]))
        ->assertRedirect(route('register', ['email' => $invitation->email]))
        ->assertSessionHas('project_invitation_token', $invitation->token);

    $this->post(route('register'), [
        'name' => 'Nouvel utilisateur',
        'email' => $invitation->email,
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('login'));

    $this->assertGuest();

    $this->post(route('login'), [
        'email' => $invitation->email,
        'password' => 'password',
    ])->assertRedirect(route('projects.show', $project));

    $member = User::query()->where('email', $invitation->email)->firstOrFail();
    expect($project->fresh()->users->modelKeys())->toContain($member->id);
    expect($invitation->fresh()->accepted_at)->not->toBeNull();
});

test('the history page combines project and task activity for accessible records', function () {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $project = Project::create([
        'user_id' => $owner->id,
        'name' => 'Projet historique',
        'description' => 'Description',
        'statut' => 'En cours',
    ]);
    $task = Task::create([
        'creator_id' => $owner->id,
        'project_id' => $project->id,
        'nom' => 'Tâche historique',
        'description' => 'Description',
        'date_debut' => '2026-12-10',
        'date_fin' => '2026-12-20',
        'lieu' => 'Bureau',
        'statut' => 'En attente',
    ]);
    TaskActivity::create([
        'task_id' => $task->id,
        'user_id' => $owner->id,
        'action' => 'task_created',
    ]);
    ProjectActivity::create([
        'project_id' => $project->id,
        'user_id' => $owner->id,
        'action' => 'project_created',
    ]);

    $this->actingAs($owner)
        ->get(route('history.index'))
        ->assertSuccessful()
        ->assertSee('Projet historique')
        ->assertSee('Tâche historique');

    $this->actingAs($outsider)
        ->get(route('history.index'))
        ->assertSuccessful()
        ->assertDontSee('Projet historique')
        ->assertDontSee('Tâche historique');
});

test('creating a task in a shared project notifies its other members', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $project = Project::create([
        'user_id' => $owner->id,
        'name' => 'Projet commun',
        'description' => 'Description',
        'statut' => 'En cours',
    ]);
    $project->users()->syncWithoutDetaching([$owner->id, $member->id]);

    $this->actingAs($owner)
        ->post(route('tasks.store'), [
            'project_id' => $project->id,
            'nom' => 'Tâche partagée',
            'description' => 'À réaliser',
            'date_debut' => '2026-12-10',
            'date_fin' => '2026-12-20',
            'lieu' => 'Bureau',
            'statut' => 'En attente',
            'priorite' => 'Normale',
        ])
        ->assertRedirect(route('tasks.index'));

    $notification = $member->notifications()->first();
    expect($notification)->not->toBeNull()
        ->and($notification->data['type'])->toBe('project_task_created')
        ->and($notification->data['task_name'])->toBe('Tâche partagée');
});

test('notifications have readable messages and can only be marked read by their recipient', function () {
    $recipient = User::factory()->create();
    $otherUser = User::factory()->create();
    $notification = $recipient->notifications()->create([
        'id' => (string) str()->uuid(),
        'type' => 'task_reminder',
        'data' => ['type' => 'task_reminder', 'task_name' => 'Préparer le rapport'],
    ]);
    $otherNotification = $otherUser->notifications()->create([
        'id' => (string) str()->uuid(),
        'type' => 'task_reminder',
        'data' => ['type' => 'task_reminder', 'task_name' => 'Privée'],
    ]);

    $this->actingAs($recipient)
        ->getJson(route('notifications.unread'))
        ->assertSuccessful()
        ->assertJsonPath('count', 1)
        ->assertJsonPath('notifications.0.message', 'Rappel : la tâche « Préparer le rapport » approche de son échéance.');

    $this->patchJson(route('notifications.read', $notification->id))
        ->assertSuccessful()
        ->assertJsonPath('success', true);

    $this->patchJson(route('notifications.read', $otherNotification->id))
        ->assertNotFound();

    expect($notification->fresh()->read_at)->not->toBeNull();
});
