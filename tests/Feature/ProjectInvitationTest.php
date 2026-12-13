<?php

use App\Mail\ProjectInvitationMail;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

test('a project owner can email an invitation to an existing user', function () {
    Mail::fake();

    $owner = User::factory()->create();
    $invited = User::factory()->create(['email' => 'invite@example.com']);
    $project = Project::create([
        'user_id' => $owner->id,
        'name' => 'Projet invité',
        'description' => 'Description',
        'statut' => 'En cours',
    ]);

    $this->actingAs($owner)
        ->post(route('projects.invitations.store', $project), ['email' => $invited->email])
        ->assertRedirect(route('projects.show', $project));

    Mail::assertSent(ProjectInvitationMail::class);
    expect($project->fresh()->users->modelKeys())->not->toContain($invited->id);
    expect($project->fresh()->invitations)->toHaveCount(1);
});

test('a project owner can email an invitation to a non-registered user', function () {
    Mail::fake();

    $owner = User::factory()->create();
    $project = Project::create([
        'user_id' => $owner->id,
        'name' => 'Projet mail',
        'description' => 'Description',
        'statut' => 'En cours',
    ]);

    $this->actingAs($owner)
        ->post(route('projects.invitations.store', $project), ['email' => 'nouveau@example.com'])
        ->assertRedirect(route('projects.show', $project));

    Mail::assertSent(ProjectInvitationMail::class);
    expect($project->fresh()->users)->toBeEmpty();
});

test('an invited account can accept an invitation', function () {
    $owner = User::factory()->create();
    $invited = User::factory()->create(['email' => 'accepte@example.com']);
    $project = Project::create([
        'user_id' => $owner->id,
        'name' => 'Projet accepté',
        'description' => 'Description',
        'statut' => 'En cours',
    ]);

    $invitation = $project->invitations()->create([
        'invited_by' => $owner->id,
        'email' => $invited->email,
        'token' => 'token-test-valide',
        'expires_at' => now()->addDay(),
    ]);

    $this->actingAs($invited)
        ->get(URL::signedRoute('projects.invitations.accept', ['token' => $invitation->token]))
        ->assertRedirect(route('projects.show', $project));

    expect($project->fresh()->users->modelKeys())->toContain($invited->id);
    expect($invitation->fresh()->accepted_at)->not->toBeNull();
});
