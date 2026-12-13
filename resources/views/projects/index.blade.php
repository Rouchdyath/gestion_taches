@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-100 px-6 py-8">
    <div class="max-w-6xl mx-auto">
        <div class="flex items-center justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Mes projets</h1>
                <p class="text-sm text-gray-500">{{ $projects->count() }} projet(s) accessible(s)</p>
            </div>
            <a href="{{ route('projects.create') }}" class="inline-flex items-center gap-2 bg-sky-500 hover:bg-sky-600 text-white font-medium px-4 py-2 rounded-lg shadow-sm transition">
                <span class="text-lg leading-none">+</span> Nouveau projet
            </a>
        </div>

        @if(session('success'))
            <div class="mb-6 bg-sky-50 border border-sky-200 text-sky-700 px-4 py-3 rounded-lg text-sm">{{ session('success') }}</div>
        @endif

        <form method="GET" action="{{ route('projects.index') }}" class="mb-6 bg-white rounded-xl border border-gray-200 shadow-sm p-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <label for="project-search" class="sr-only">Rechercher</label>
                    <input id="project-search" type="search" name="search" value="{{ request('search') }}" placeholder="Rechercher un projet..."
                           class="w-full rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 text-sm">
                </div>
                <select name="statut" aria-label="Filtrer par statut" class="rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 text-sm">
                    <option value="">Tous les statuts</option>
                    @foreach(['En attente', 'En cours', 'Terminée'] as $statut)
                        <option value="{{ $statut }}" @selected(request('statut') === $statut)>{{ $statut }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-wrap gap-2 mt-3">
                <button type="submit" class="bg-sky-500 hover:bg-sky-600 text-white text-sm font-medium px-4 py-2 rounded-lg transition">Appliquer</button>
                <a href="{{ route('projects.index') }}" class="text-gray-600 hover:bg-gray-100 text-sm font-medium px-4 py-2 rounded-lg transition">Réinitialiser</a>
            </div>
        </form>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($projects as $project)
                <article class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 flex flex-col">
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <h2 class="font-semibold text-gray-800 text-lg">{{ $project->name }}</h2>
                        <form action="{{ route('projects.status', $project) }}" method="POST">
                            @csrf @method('PATCH')
                            <select name="statut" onchange="this.form.submit()" class="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded-md border-0">
                                @foreach(['En attente', 'En cours', 'Terminée'] as $status)
                                    <option value="{{ $status }}" {{ $project->statut === $status ? 'selected' : '' }}>{{ $status }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                    <p class="text-sm text-gray-500 line-clamp-3 mb-5">{{ $project->description ?: 'Aucune description.' }}</p>
                    <div class="mt-auto flex items-center gap-2 pt-4 border-t border-gray-100">
                        <a href="{{ route('projects.show', $project) }}" class="flex-1 text-center text-sm font-medium text-sky-600 hover:bg-sky-50 px-3 py-2 rounded-lg transition">Voir le projet</a>
                        @if($project->user_id === auth()->id())
                            <a href="{{ route('projects.edit', $project) }}" class="text-sm font-medium text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg transition">Modifier</a>
                        @endif
                    </div>
                </article>
            @empty
                <div class="col-span-full text-center py-16 text-gray-400">Aucun projet accessible pour le moment.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
