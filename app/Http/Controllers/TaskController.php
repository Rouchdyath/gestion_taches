<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Notifications\TaskStatusChanged;
use App\Models\TaskComment;
use App\Models\TaskActivity;
use App\Models\TaskSubtask;
use App\Models\TaskAttachment;
use App\Notifications\TaskAssignmentNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskController extends Controller
{
    public function index()
    {
        $userId = Auth::id();
        $validated = request()->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'statut' => ['nullable', 'in:En attente,En cours,Terminée'],
            'priorite' => ['nullable', 'in:Haute,Normale,Basse'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'due' => ['nullable', 'in:overdue,week,month'],
            'view' => ['nullable', 'in:kanban,list,calendar'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $tasks = Task::with(['users', 'project'])
            ->where(function ($query) use ($userId) {
                $query->where('creator_id', $userId)
                    ->orWhereHas('users', function ($query) use ($userId) {
                        $query->whereKey($userId);
                    })
                    ->orWhereHas('project.users', function ($query) use ($userId) {
                        $query->whereKey($userId);
                    });
            })
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nom', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('lieu', 'like', "%{$search}%");
                });
            })
            ->when($validated['statut'] ?? null, fn ($query, $statut) => $query->where('statut', $statut))
            ->when($validated['priorite'] ?? null, fn ($query, $priorite) => $query->where('priorite', $priorite))
            ->when($validated['project_id'] ?? null, fn ($query, $projectId) => $query->where('project_id', $projectId))
            ->when($validated['assigned_to'] ?? null, fn ($query, $assignedTo) => $query->whereHas('users', fn ($query) => $query->whereKey($assignedTo)))
            ->when(($validated['due'] ?? null) === 'overdue', fn ($query) => $query->whereDate('date_fin', '<', today())->where('statut', '!=', 'Terminée'))
            ->when(($validated['due'] ?? null) === 'week', fn ($query) => $query->whereBetween('date_fin', [today(), today()->addDays(7)]))
            ->when(($validated['due'] ?? null) === 'month', fn ($query) => $query->whereBetween('date_fin', [today(), today()->addMonth()]))
            ->latest()
            ->get();

        $projects = Auth::user()->projects()
            ->whereHas('tasks', function ($query) use ($userId) {
                $query->where('creator_id', $userId)
                    ->orWhereHas('users', fn ($query) => $query->whereKey($userId));
            })
            ->orWhere(function ($query) use ($userId) {
                $query->where('user_id', $userId)
                    ->orWhereHas('users', fn ($query) => $query->whereKey($userId));
            })
            ->orderBy('name')
            ->get();

        $participants = User::whereHas('tasks', function ($query) use ($userId) {
            $query->where('creator_id', $userId)
                ->orWhereHas('users', fn ($query) => $query->whereKey($userId));
        })->orderBy('name')->get();

        return view('tasks.index', compact('tasks', 'projects', 'participants'));
    }

    public function create()
{
    $users = User::all();
    $projects = Auth::user()->projects; // ← ajoute cette ligne

    return view('tasks.create', compact('users', 'projects')); // ← ajoute projects ici
}

    public function store(Request $request)
    {
        $validated = $request->validate([
            'project_id' => ['nullable', 'exists:projects,id'],
            'participant_emails' => ['nullable', 'array'],
            'participant_emails.*' => ['nullable', 'email', 'distinct', 'exists:users,email'],
            'assign_to_me' => ['nullable', 'boolean'],
            'nom' => ['required', 'string'],
            'description' => ['required', 'string'],
            'date_debut' => ['required', 'date'],
            'date_fin' => ['required', 'date', 'after_or_equal:date_debut'],
            'lieu' => ['required', 'string'],
            'statut' => ['required', 'in:En attente,En cours,Terminée'],
            'priorite' => ['required', 'in:Haute,Normale,Basse'],       // ← ajoute
            'progression' => ['nullable', 'integer', 'min:0', 'max:100'],
            'reminder_at' => ['nullable', 'date', 'before_or_equal:date_fin'],
        ]);

        $this->ensureProjectOwner($validated['project_id'] ?? null);

        $task = Task::create([
            'creator_id' => Auth::id(),
            'project_id' => $validated['project_id'] ?? null,
            'nom' => $validated['nom'],
            'description' => $validated['description'],
            'date_debut' => $validated['date_debut'],
            'date_fin' => $validated['date_fin'],
            'lieu' => $validated['lieu'],
            'statut' => $validated['statut'],
            'priorite' => $validated['priorite'],
            'progression' => $validated['progression'] ?? 0,
            'reminder_at' => $validated['reminder_at'] ?? null,
        ]);

        if (! empty($validated['participant_emails'])) {
            $task->users()->attach(User::whereIn('email', $validated['participant_emails'])->pluck('id'));
        }
        if ($request->boolean('assign_to_me')) {
            $task->users()->syncWithoutDetaching(Auth::id());
        }

        $this->logActivity($task, 'task_created');
        $recipientIds = $task->users()->pluck('users.id');
        if ($task->project_id) {
            $recipientIds = $recipientIds->merge($task->project->users()->pluck('users.id'));
        }
        $this->notifyTaskUsers($task, $recipientIds->unique(), $task->project_id ? 'project_task_created' : 'task_assigned');

        return redirect()->route('tasks.index')
                         ->with('success', 'Tâche créée avec succès.');
    }

    public function show(Task $task)
    {
        abort_unless($this->canView($task), 403);

        $task->load([
            'users',
            'project',
            'comments.user',
            'activities.user',
            'subtasks.creator',
            'attachments.uploader',
        ]);

        return view('tasks.show', compact('task'));
    }

    public function storeComment(Request $request, Task $task): RedirectResponse
    {
        abort_unless($this->canView($task), 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:5000'],
        ]);

        $comment = $task->comments()->create([
            'user_id' => Auth::id(),
            'body' => $validated['body'],
        ]);

        $this->logActivity($task, 'comment_added', [
            'comment_id' => $comment->id,
        ]);

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Commentaire ajouté.');
    }

    public function destroyComment(Task $task, TaskComment $comment): RedirectResponse
    {
        abort_unless($this->canView($task), 403);
        abort_unless($comment->task_id === $task->id, 404);
        abort_unless($comment->user_id === Auth::id() || $task->creator_id === Auth::id(), 403);

        $comment->delete();
        $this->logActivity($task, 'comment_deleted');

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Commentaire supprimé.');
    }

    public function storeAttachment(Request $request, Task $task): RedirectResponse
    {
        abort_unless($this->canView($task), 403);

        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'max:10240',
                'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png,zip',
            ],
        ]);

        $file = $validated['file'];
        $path = $file->store("task-attachments/{$task->id}", 'local');

        abort_if($path === false, 500, 'Impossible d’enregistrer le fichier.');

        $task->attachments()->create([
            'uploaded_by' => Auth::id(),
            'original_name' => $file->getClientOriginalName(),
            'disk' => 'local',
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize() ?: 0,
        ]);

        $this->logActivity($task, 'attachment_added', [
            'name' => $file->getClientOriginalName(),
        ]);

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Pièce jointe ajoutée.');
    }

    public function downloadAttachment(Task $task, TaskAttachment $attachment): StreamedResponse
    {
        abort_unless($this->canView($task), 403);
        abort_unless($attachment->task_id === $task->id, 404);

        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->download(
            $attachment->path,
            $attachment->original_name,
        );
    }

    public function destroyAttachment(Task $task, TaskAttachment $attachment): RedirectResponse
    {
        abort_unless($this->canView($task), 403);
        abort_unless($attachment->task_id === $task->id, 404);
        abort_unless($attachment->uploaded_by === Auth::id() || $task->creator_id === Auth::id(), 403);

        Storage::disk($attachment->disk)->delete($attachment->path);
        $name = $attachment->original_name;
        $attachment->delete();

        $this->logActivity($task, 'attachment_deleted', [
            'name' => $name,
        ]);

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Pièce jointe supprimée.');
    }

    public function storeSubtask(Request $request, Task $task): RedirectResponse
    {
        abort_unless($this->canView($task), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:1', 'max:255'],
        ]);

        $task->subtasks()->create([
            'created_by' => Auth::id(),
            'title' => $validated['title'],
            'completed' => false,
        ]);

        $this->recalculateSubtaskProgress($task);
        $this->logActivity($task, 'subtask_added', [
            'title' => $validated['title'],
        ]);

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Sous-tâche ajoutée.');
    }

    public function toggleSubtask(Task $task, TaskSubtask $subtask): RedirectResponse
    {
        abort_unless($this->canView($task), 403);
        abort_unless($subtask->task_id === $task->id, 404);

        $subtask->update(['completed' => ! $subtask->completed]);

        $this->recalculateSubtaskProgress($task);
        $this->logActivity($task, 'subtask_' . ($subtask->completed ? 'completed' : 'reopened'), [
            'title' => $subtask->title,
        ]);

        return redirect()->route('tasks.show', $task);
    }

    public function destroySubtask(Task $task, TaskSubtask $subtask): RedirectResponse
    {
        abort_unless($this->canView($task), 403);
        abort_unless($subtask->task_id === $task->id, 404);

        $title = $subtask->title;
        $subtask->delete();

        $this->recalculateSubtaskProgress($task);
        $this->logActivity($task, 'subtask_deleted', [
            'title' => $title,
        ]);

        return redirect()->route('tasks.show', $task)
            ->with('success', 'Sous-tâche supprimée.');
    }

    public function participants(Task $task)
    {
        abort_unless($this->canView($task), 403);

        $task->load('users');

        return view('tasks.participants', [
            'task' => $task,
            'canManage' => $this->canManageParticipants($task),
        ]);
    }

    public function participating()
    {
        $tasks = Auth::user()->tasks()
            ->with(['users', 'project'])
            ->latest()
            ->get();

        return view('tasks.participating', compact('tasks'));
    }

    public function addParticipant(Request $request, Task $task)
    {
        abort_unless($this->canManageParticipants($task), 403);

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $user = User::query()->where('email', $validated['email'])->firstOrFail();
        $task->users()->syncWithoutDetaching($user);
        $this->logActivity($task, 'participant_added', [
            'participant_id' => $user->id,
            'participant_name' => $user->name,
        ]);
        if ($user->id !== Auth::id()) {
            $user->notify(new TaskAssignmentNotification($task, 'task_assigned'));
        }

        return redirect()->route('tasks.participants', $task)
            ->with('success', 'Participant ajouté avec succès.');
    }

    public function removeParticipant(Task $task, User $user)
    {
        abort_unless($this->canManageParticipants($task), 403);
        abort_unless($task->users()->whereKey($user->id)->exists(), 404);

        $task->users()->detach($user);
        $this->logActivity($task, 'participant_removed', [
            'participant_id' => $user->id,
            'participant_name' => $user->name,
        ]);

        return redirect()->route('tasks.participants', $task)
            ->with('success', 'Participant retiré avec succès.');
    }

    public function edit(Task $task)
    {
        abort_unless($task->creator_id === Auth::id(), 403);

        $users = User::all();
        $projects = Auth::user()->projects;

        return view('tasks.edit', compact('task', 'users', 'projects'));
    }

    public function update(Request $request, Task $task)
    {
        abort_unless($task->creator_id === Auth::id(), 403);

        $validated = $request->validate([
            'project_id' => ['nullable', 'exists:projects,id'],
            'participant_emails' => ['nullable', 'array'],
            'participant_emails.*' => ['nullable', 'email', 'distinct', 'exists:users,email'],
            'nom' => ['required', 'string'],
            'description' => ['required', 'string'],
            'date_debut' => ['required', 'date'],
            'date_fin' => ['required', 'date', 'after_or_equal:date_debut'],
            'lieu' => ['required', 'string'],
            'statut' => ['required', 'in:En attente,En cours,Terminée'],
            'priorite' => ['required', 'in:Haute,Normale,Basse'],
            'progression' => ['nullable', 'integer', 'min:0', 'max:100'],
            'reminder_at' => ['nullable', 'date', 'before_or_equal:date_fin'],
        ]);

        $this->ensureProjectOwner($validated['project_id'] ?? null);

        $previousValues = $task->only([
            'project_id',
            'nom',
            'description',
            'date_debut',
            'date_fin',
            'lieu',
            'statut',
            'priorite',
            'progression',
            'reminder_at',
        ]);
        $previousParticipantIds = $task->users()->pluck('users.id');

        $task->update([
            'project_id' => $validated['project_id'] ?? null,
            'nom' => $validated['nom'],
            'description' => $validated['description'],
            'date_debut' => $validated['date_debut'],
            'date_fin' => $validated['date_fin'],
            'lieu' => $validated['lieu'],
            'statut' => $validated['statut'],
            'priorite' => $validated['priorite'],
            'progression' => $validated['progression'] ?? 0,
            'reminder_at' => $validated['reminder_at'] ?? null,
        ]);

        $participantIds = User::whereIn('email', array_filter($validated['participant_emails'] ?? []))->pluck('id');
        if ($request->boolean('assign_to_me')) {
            $participantIds->push(Auth::id());
            $participantIds = $participantIds->unique()->values();
        }
        $newParticipantIds = $participantIds->diff($previousParticipantIds)->values();
        $removedParticipantIds = $previousParticipantIds->diff($participantIds)->values();
        $task->users()->sync($participantIds);
        $changes = [];
        foreach ($previousValues as $field => $previousValue) {
            $newValue = $task->{$field};
            if ((string) $previousValue !== (string) $newValue) {
                $changes[$field] = ['from' => $previousValue, 'to' => $newValue];
            }
        }
        if ($newParticipantIds->isNotEmpty()) {
            $changes['participants_added'] = User::whereIn('id', $newParticipantIds)->pluck('name')->all();
            $this->notifyTaskUsers($task, $newParticipantIds, 'task_assigned');
        }
        if ($removedParticipantIds->isNotEmpty()) {
            $changes['participants_removed'] = User::whereIn('id', $removedParticipantIds)->pluck('name')->all();
        }
        if ($changes !== []) {
            $this->logActivity($task, 'task_updated', $changes);
        }

        return redirect()->route('tasks.index')
                         ->with('success', 'Tâche modifiée avec succès.');
    }

    public function destroy(Task $task)
    {
        abort_unless($task->creator_id === Auth::id(), 403);

        $task->delete();

        return redirect()->route('tasks.index')
                         ->with('success', 'Tâche supprimée avec succès.');
    }

    public function updateStatus(Request $request, Task $task)
    {
        abort_unless($this->canView($task), 403);

        $validated = $request->validate([
            'statut' => ['required', 'in:En attente,En cours,Terminée'],
        ]);
        $previousStatus = $task->statut;
        if ($previousStatus === $validated['statut']) {
            return back()->with('success', 'Le statut est déjà à jour.');
        }
        $task->update(['statut' => $validated['statut']]);

        $this->logActivity($task, 'status_changed', [
            'from' => $previousStatus,
            'to' => $task->statut,
        ]);

        $recipientIds = $task->users()->pluck('users.id')->push($task->creator_id);
        if ($task->project_id) {
            $recipientIds = $recipientIds->merge($task->project->users()->pluck('users.id'));
        }
        User::query()->whereIn('id', $recipientIds->unique())->where('id', '!=', Auth::id())
            ->get()
            ->each(fn (User $user) => $user->notify(new TaskStatusChanged($task, $previousStatus)));

        return back()->with('success', 'Statut de la tâche mis à jour.');
    }

    private function canView(Task $task): bool
    {
        return $task->creator_id === Auth::id()
            || $task->users()->whereKey(Auth::id())->exists()
            || $task->project?->users()->whereKey(Auth::id())->exists();
    }

    private function canManageParticipants(Task $task): bool
    {
        return $task->creator_id === Auth::id()
            || $task->project?->user_id === Auth::id();
    }

    private function ensureProjectOwner(?int $projectId): void
    {
        if ($projectId !== null) {
            abort_unless(Auth::user()->projects()->whereKey($projectId)->exists(), 403);
        }
    }

    private function logActivity(Task $task, string $action, array $changes = []): void
    {
        TaskActivity::create([
            'task_id' => $task->id,
            'user_id' => Auth::id(),
            'action' => $action,
            'changes' => $changes,
        ]);
    }

    private function notifyTaskUsers(Task $task, iterable $userIds, string $type): void
    {
        User::query()
            ->whereIn('id', collect($userIds)->unique())
            ->where('id', '!=', Auth::id())
            ->get()
            ->each(fn (User $user) => $user->notify(new TaskAssignmentNotification($task, $type)));
    }

    private function recalculateSubtaskProgress(Task $task): void
    {
        $total = $task->subtasks()->count();

        if ($total === 0) {
            return;
        }

        $completed = $task->subtasks()->where('completed', true)->count();
        $task->update([
            'progression' => (int) round(($completed / $total) * 100),
        ]);
    }
}