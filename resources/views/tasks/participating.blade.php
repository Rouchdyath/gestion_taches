@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-100 px-6 py-8">
    <div class="max-w-6xl mx-auto">
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-gray-800">Mes tâches assignées</h1>
            <p class="text-sm text-gray-500">Les tâches auxquelles vous participez</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($tasks as $task)
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <div class="flex justify-between items-start mb-2">
                        <h2 class="font-semibold text-gray-800 text-lg">{{ $task->nom }}</h2>
                        <form action="{{ route('tasks.status', $task) }}" method="POST">
                            @csrf @method('PATCH')
                            <select name="statut" onchange="this.form.submit()" class="text-xs font-medium px-2.5 py-1 rounded-full bg-gray-100 text-gray-700 border-0">
                                @foreach(['En attente', 'En cours', 'Terminée'] as $status)
                                    <option value="{{ $status }}" {{ $task->statut === $status ? 'selected' : '' }}>{{ $status }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                    @if($task->project)
                        <div class="text-xs text-sky-600 mb-3">Projet: {{ $task->project->name }}</div>
                    @endif
                    <p class="text-sm text-gray-500 mb-4">{{ $task->description }}</p>
                    <div class="text-xs text-gray-500 mb-4">
                        {{ \Carbon\Carbon::parse($task->date_debut)->format('d/m/Y') }}
                        au
                        {{ \Carbon\Carbon::parse($task->date_fin)->format('d/m/Y') }}
                    </div>
                    <a href="{{ route('tasks.participants', $task) }}" class="text-sm font-medium text-sky-600 hover:bg-sky-50 px-3 py-1.5 rounded-lg transition">
                        Voir les participants
                    </a>
                </div>
            @empty
                <div class="col-span-full text-center py-16 text-gray-400">
                    Vous ne participez encore à aucune tâche.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
