<?php

use App\Models\Task;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('a task participant can upload and download an attachment', function () {
    Storage::fake('local');

    $owner = User::factory()->create();
    $participant = User::factory()->create();
    $task = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Tâche avec document',
        'description' => 'Description',
        'date_debut' => '2026-12-10',
        'date_fin' => '2026-12-20',
        'lieu' => 'Bureau',
        'statut' => 'En cours',
    ]);
    $task->users()->attach($participant);

    $this->actingAs($participant)
        ->post(route('tasks.attachments.store', $task), [
            'file' => UploadedFile::fake()->create('rapport.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect(route('tasks.show', $task));

    $attachment = $task->fresh()->attachments()->firstOrFail();
    Storage::disk('local')->assertExists($attachment->path);

    $this->actingAs($participant)
        ->get(route('tasks.attachments.download', [$task, $attachment]))
        ->assertOk()
        ->assertDownload('rapport.pdf');
});

test('the uploader or task owner can delete an attachment', function () {
    Storage::fake('local');

    $owner = User::factory()->create();
    $participant = User::factory()->create();
    $task = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Tâche supprimable',
        'description' => 'Description',
        'date_debut' => '2026-12-10',
        'date_fin' => '2026-12-20',
        'lieu' => 'Bureau',
        'statut' => 'En cours',
    ]);
    $task->users()->attach($participant);

    $this->actingAs($participant)
        ->post(route('tasks.attachments.store', $task), [
            'file' => UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg'),
        ])
        ->assertRedirect();

    $attachment = $task->fresh()->attachments()->firstOrFail();

    $this->actingAs($participant)
        ->delete(route('tasks.attachments.destroy', [$task, $attachment]))
        ->assertRedirect(route('tasks.show', $task));

    expect($task->fresh()->attachments)->toBeEmpty();
    Storage::disk('local')->assertMissing($attachment->path);
});

test('an outsider cannot upload or download an attachment', function () {
    Storage::fake('local');

    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $task = Task::create([
        'creator_id' => $owner->id,
        'nom' => 'Tâche privée',
        'description' => 'Description',
        'date_debut' => '2026-12-10',
        'date_fin' => '2026-12-20',
        'lieu' => 'Bureau',
        'statut' => 'En cours',
    ]);

    $this->actingAs($outsider)
        ->post(route('tasks.attachments.store', $task), [
            'file' => UploadedFile::fake()->create('secret.pdf', 100, 'application/pdf'),
        ])
        ->assertForbidden();

    expect($task->fresh()->attachments)->toBeEmpty();
});
