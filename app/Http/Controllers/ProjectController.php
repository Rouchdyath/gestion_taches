<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Mail\ProjectInvitationMail;
use App\Models\ProjectInvitation;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use App\Models\ProjectActivity;

class ProjectController extends Controller
{
    public function index()
    {
        $userId = Auth::id();
        $validated = request()->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'statut' => ['nullable', 'in:En attente,En cours,Terminée'],
        ]);

        $projects = Project::withCount('tasks')
            ->where(function ($query) use ($userId) {
                $query->where('user_id', $userId)
                    ->orWhereHas('tasks.users', function ($query) use ($userId) {
                        $query->whereKey($userId);
                    })
                    ->orWhereHas('users', function ($query) use ($userId) {
                        $query->whereKey($userId);
                    });
            })
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($validated['statut'] ?? null, fn ($query, $statut) => $query->where('statut', $statut))
            ->latest()
            ->get();

        return view('projects.index', compact('projects'));
    }

    public function create()
    {
        return view('projects.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'statut' => 'required|in:En attente,En cours,Terminée',
        ]);

        $project = Auth::user()->projects()->create([
            'name' => $request->name,
            'description' => $request->description,
            'statut' => $request->statut,
        ]);
        $project->users()->syncWithoutDetaching(Auth::id());
        $this->logActivity($project, 'project_created');

        return redirect()->route('projects.index')
                         ->with('success', 'Projet créé avec succès.');
    }

    public function show(Project $project)
    {
        abort_unless($this->canView($project), 403);

        $userId = Auth::id();
        $canSeeAllTasks = $project->user_id === $userId
            || $project->users()->whereKey($userId)->exists();
        $project->load([
            'users',
            'invitations',
            'tasks' => function ($query) use ($project, $userId, $canSeeAllTasks) {
                if ($project->user_id !== $userId && ! $canSeeAllTasks) {
                    $query->where(function ($query) use ($userId) {
                        $query->where('creator_id', $userId)
                            ->orWhereHas('users', function ($query) use ($userId) {
                                $query->whereKey($userId);
                            });
                    });
                }
            },
            'tasks.users',
        ]);

        return view('projects.show', compact('project'));
    }

    public function edit(Project $project)
    {
        abort_unless($project->user_id === Auth::id(), 403);

        return view('projects.edit', compact('project'));
    }

    public function update(Request $request, Project $project)
    {
        abort_unless($project->user_id === Auth::id(), 403);

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'statut' => 'required|in:En attente,En cours,Terminée',
        ]);

        $previousValues = $project->only(['name', 'description', 'statut']);
        $project->update([
            'name' => $request->name,
            'description' => $request->description,
            'statut' => $request->statut,
        ]);
        $changes = [];
        foreach ($previousValues as $field => $previousValue) {
            if ($previousValue !== $project->{$field}) {
                $changes[$field] = ['from' => $previousValue, 'to' => $project->{$field}];
            }
        }
        if ($changes !== []) {
            $this->logActivity($project, 'project_updated', $changes);
        }

        return redirect()->route('projects.index')
                         ->with('success', 'Projet modifié avec succès.');
    }

    public function updateStatus(Request $request, Project $project)
    {
        abort_unless($this->canView($project), 403);

        $validated = $request->validate([
            'statut' => ['required', 'in:En attente,En cours,Terminée'],
        ]);
        $previousStatus = $project->statut;
        $project->update(['statut' => $validated['statut']]);
        if ($previousStatus !== $project->statut) {
            $this->logActivity($project, 'project_status_changed', [
                'from' => $previousStatus,
                'to' => $project->statut,
            ]);
        }

        return back()->with('success', 'Statut du projet mis à jour.');
    }

    public function destroy(Project $project)
    {
        abort_unless($project->user_id === Auth::id(), 403);

        $project->delete();

        return redirect()->route('projects.index')
                         ->with('success', 'Projet supprimé avec succès.');
    }

    public function addParticipant(Request $request, Project $project)
    {
        abort_unless($project->user_id === Auth::id(), 403);

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $user = User::query()->where('email', $validated['email'])->firstOrFail();
        $project->users()->syncWithoutDetaching($user);
        $this->logActivity($project, 'participant_added', [
            'participant_id' => $user->id,
            'participant_name' => $user->name,
        ]);

        return redirect()->route('projects.show', $project)
            ->with('success', 'Participant ajouté au projet.');
    }

    public function invite(Request $request, Project $project): RedirectResponse
    {
        abort_unless($project->user_id === Auth::id(), 403);

        $validated = $request->validate([
            'email' => ['required', 'email', 'lowercase', 'max:255'],
        ]);

        $existingUser = User::query()->where('email', $validated['email'])->first();
        if ($existingUser && $project->users()->whereKey($existingUser->id)->exists()) {
            return redirect()->route('projects.show', $project)
                ->with('success', 'Cette personne participe déjà au projet.');
        }

        $invitation = $project->invitations()->updateOrCreate(
            ['email' => $validated['email']],
            [
                'invited_by' => Auth::id(),
                'token' => Str::random(64),
                'expires_at' => now()->addDays(7),
                'accepted_at' => null,
            ],
        );

        Mail::to($validated['email'])->send(new ProjectInvitationMail($invitation));
        $this->logActivity($project, 'invitation_sent', [
            'email' => $validated['email'],
        ]);

        return redirect()->route('projects.show', $project)
            ->with('success', 'Invitation envoyée par email.');
    }

    public function acceptInvitation(Request $request, string $token): RedirectResponse
    {
        $invitation = ProjectInvitation::query()
            ->where('token', $token)
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->firstOrFail();

        if (! Auth::check()) {
            $request->session()->put('project_invitation_token', $token);

            return redirect()->route('register', ['email' => $invitation->email]);
        }

        if (strtolower(Auth::user()->email) !== strtolower($invitation->email)) {
            abort(403, 'Cette invitation appartient à une autre adresse email.');
        }

        abort_unless($invitation->acceptFor(Auth::user()), 403, 'Cette invitation est invalide ou expirée.');

        return redirect()->route('projects.show', $invitation->project)
            ->with('success', 'Vous avez rejoint le projet.');
    }

    public function removeParticipant(Project $project, User $user)
    {
        abort_unless($project->user_id === Auth::id(), 403);
        abort_if($user->id === $project->user_id, 403, 'Le créateur du projet ne peut pas être retiré.');
        abort_unless($project->users()->whereKey($user->id)->exists(), 404);

        $project->users()->detach($user);
        $this->logActivity($project, 'participant_removed', [
            'participant_id' => $user->id,
            'participant_name' => $user->name,
        ]);

        return redirect()->route('projects.show', $project)
            ->with('success', 'Participant retiré du projet.');
    }

    private function canView(Project $project): bool
    {
        return $project->user_id === Auth::id()
            || $project->tasks()
                ->whereHas('users', function ($query) {
                    $query->whereKey(Auth::id());
                })
                ->exists()
            || $project->users()->whereKey(Auth::id())->exists();
    }

    private function logActivity(Project $project, string $action, array $changes = []): void
    {
        ProjectActivity::create([
            'project_id' => $project->id,
            'user_id' => Auth::id(),
            'action' => $action,
            'changes' => $changes,
        ]);
    }
}