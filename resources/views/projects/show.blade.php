@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-100 px-6 py-8">
    <div class="max-w-6xl mx-auto">
        <div class="flex items-start justify-between gap-4 mb-8">
            <div>
                <p class="text-sm text-sky-600 mb-1">Projet</p>
                <h1 class="text-2xl font-bold text-gray-800">{{ $project->name }}</h1>
                <p class="text-sm text-gray-500 mt-2">{{ $project->description ?: 'Aucune description.' }}</p>
                <form action="{{ route('projects.status', $project) }}" method="POST" class="mt-3">
                    @csrf @method('PATCH')
                    <select name="statut" onchange="this.form.submit()" class="text-sm bg-gray-100 text-gray-600 px-2 py-1 rounded-md border-0">
                        @foreach(['En attente', 'En cours', 'Terminée'] as $status)
                            <option value="{{ $status }}" {{ $project->statut === $status ? 'selected' : '' }}>{{ $status }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="flex gap-2">
                @if($project->user_id === auth()->id())
                    <a href="{{ route('projects.edit', $project) }}" class="text-sm font-medium text-sky-600 hover:bg-sky-50 px-3 py-2 rounded-lg transition">Modifier</a>
                    <form action="{{ route('projects.destroy', $project) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button class="text-sm font-medium text-red-500 hover:bg-red-50 px-3 py-2 rounded-lg transition">Supprimer</button>
                    </form>
                @endif
                <a href="{{ route('projects.index') }}" class="text-sm font-medium text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg transition">Retour</a>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 bg-sky-50 border border-sky-200 text-sky-700 px-4 py-3 rounded-lg text-sm">{{ session('success') }}</div>
        @endif
        @if($errors->has('email'))
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm">{{ $errors->first('email') }}</div>
        @endif

        <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-8">
            <div class="flex items-center justify-between gap-4 mb-4">
                <h2 class="font-semibold text-gray-800">Participants du projet</h2>
                <span class="text-sm text-gray-500">{{ $project->users->count() }} participant(s)</span>
            </div>
            @if($project->user_id === auth()->id())
                <form action="{{ route('projects.invitations.store', $project) }}" method="POST" class="flex flex-col sm:flex-row gap-3 sm:items-end mb-3">
                    @csrf
                    <div class="flex-1">
                        <label for="project-invitation-email" class="block text-sm font-medium text-gray-700 mb-1">Inviter par email</label>
                        <input id="project-invitation-email" type="email" name="email" value="{{ old('email') }}" required placeholder="nouveau.participant@exemple.com" class="w-full rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm">
                    </div>
                    <button class="bg-sky-500 hover:bg-sky-600 text-white font-medium px-5 py-2.5 rounded-lg transition">Inviter</button>
                </form>
                @if(config('mail.default') === 'log')
                    <p class="mb-5 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        Mode local : l’invitation est enregistrée, mais aucun email ne part vers une vraie boîte. Consultez <code>storage/logs/laravel.log</code> ou configurez SMTP.
                    </p>
                @endif
                <form action="{{ route('projects.participants.store', $project) }}" method="POST" class="flex flex-col sm:flex-row gap-3 sm:items-end mb-5">
                    @csrf
                    <div class="flex-1">
                        <label for="project-participant-email" class="block text-sm font-medium text-gray-700 mb-1">Email du compte</label>
                        <input id="project-participant-email" type="email" name="email" value="{{ old('email') }}" required placeholder="participant@exemple.com" class="w-full rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm">
                        @error('email')<p class="text-sm text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <button class="bg-sky-500 hover:bg-sky-600 text-white font-medium px-5 py-2.5 rounded-lg transition">Ajouter</button>
                </form>
            @endif
            <div class="flex flex-wrap gap-2">
                @forelse($project->users as $user)
                    <div class="flex items-center gap-2 bg-gray-100 text-gray-700 px-3 py-2 rounded-lg text-sm">
                        <span>{{ $user->name }} ({{ $user->email }})</span>
                        @if($project->user_id === auth()->id() && $user->id !== $project->user_id)
                            <form action="{{ route('projects.participants.destroy', [$project, $user]) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button class="text-red-500 hover:text-red-700" title="Retirer le participant">×</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-gray-400">Aucun participant ajouté.</p>
                @endforelse
            </div>
            @if($project->user_id === auth()->id() && $project->invitations->whereNull('accepted_at')->where('expires_at', '>', now())->isNotEmpty())
                <div class="mt-5">
                    <h3 class="text-sm font-medium text-gray-700 mb-2">Invitations en attente</h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach($project->invitations->whereNull('accepted_at')->where('expires_at', '>', now()) as $invitation)
                            <span class="text-xs bg-amber-50 text-amber-700 px-3 py-2 rounded-lg">{{ $invitation->email }}</span>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        <div class="flex items-center justify-between mb-4">
            <h2 class="font-semibold text-gray-800">Tâches du projet</h2>
            @if($project->user_id === auth()->id())
                <a href="{{ route('tasks.create') }}" class="text-sm font-medium text-sky-600 hover:bg-sky-50 px-3 py-2 rounded-lg transition">Nouvelle tâche</a>
            @endif
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($project->tasks as $task)
                <article class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <h3 class="font-semibold text-gray-800">{{ $task->nom }}</h3>
                        <span class="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded-md">{{ $task->statut }}</span>
                    </div>
                    <p class="text-sm text-gray-500 mb-4">{{ $task->description }}</p>
                    <p class="text-xs text-gray-500 mb-4">{{ \Carbon\Carbon::parse($task->date_debut)->format('d/m/Y') }} au {{ \Carbon\Carbon::parse($task->date_fin)->format('d/m/Y') }}</p>
                    <div class="flex flex-wrap gap-1.5 mb-4">
                        @foreach($task->users as $user)
                            <span class="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded-md">{{ $user->name }}</span>
                        @endforeach
                    </div>
                    <a href="{{ route('tasks.participants', $task) }}" class="text-sm font-medium text-sky-600 hover:bg-sky-50 px-3 py-1.5 rounded-lg transition">Voir les participants</a>
                </article>
            @empty
                <div class="col-span-full bg-white rounded-xl border border-gray-200 p-8 text-center text-sm text-gray-400">Aucune tâche dans ce projet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
