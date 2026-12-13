<?php

use App\Models\Task;
use App\Models\Project;
use App\Models\User;
use App\Models\TaskActivity;

test('a dashboard shows recent activity only for accessible tasks', function () {
    $owner = User::factory()->create();
    $participant = User::factory()->create();
    $outsider = User::factory()->create();

    $visibleTask = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Activité visible',
        'description' => 'Description',
        'date_debut' => '2026-12-10',
        'date_fin' => '2026-12-20',
        'lieu' => 'Bureau',
        'statut' => 'En cours',
    ]);
    $visibleTask->users()->attach($participant);

    $hiddenTask = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Activité cachée',
        'description' => 'Description',
        'date_debut' => '2026-12-10',
        'date_fin' => '2026-12-20',
        'lieu' => 'Bureau',
        'statut' => 'En attente',
    ]);

    TaskActivity::create([
        'task_id' => $visibleTask->id,
        'user_id' => $owner->id,
        'action' => 'comment_added',
        'changes' => ['comment_id' => 1],
    ]);
    TaskActivity::create([
        'task_id' => $hiddenTask->id,
        'user_id' => $owner->id,
        'action' => 'status_changed',
        'changes' => ['from' => 'En attente', 'to' => 'En cours'],
    ]);

    $this->actingAs($participant)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee('Activité visible')
        ->assertDontSee('Activité cachée');

    $this->actingAs($outsider)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertDontSee('Activité visible')
        ->assertDontSee('Activité cachée');
});

test('a dashboard shows only the three latest activities and links to the full history', function () {
    $owner = User::factory()->create();
    $participant = User::factory()->create();
    $project = Project::create([
        'user_id' => $owner->id,
        'name' => 'Projet partagé',
        'description' => 'Description',
        'statut' => 'En cours',
    ]);
    $project->users()->syncWithoutDetaching([$participant->id]);

    foreach (range(1, 4) as $number) {
        $task = Task::create([
            'creator_id' => $owner->id,
            'project_id' => $project->id,
            'nom' => "Tâche activité {$number}",
            'description' => 'Description',
            'date_debut' => '2026-12-10',
            'date_fin' => '2026-12-20',
            'lieu' => 'Bureau',
            'statut' => 'En cours',
        ]);
        $activity = TaskActivity::create([
            'task_id' => $task->id,
            'user_id' => $owner->id,
            'action' => 'task_created',
        ]);
        $activity->forceFill([
            'created_at' => now()->addSeconds($number),
            'updated_at' => now()->addSeconds($number),
        ])->save();
    }

    $this->actingAs($participant)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee('Tâche activité 2')
        ->assertSee('Tâche activité 3')
        ->assertSee('Tâche activité 4')
        ->assertDontSee('Tâche activité 1')
        ->assertSee(route('history.index'))
        ->assertSee('Voir tout');
});
