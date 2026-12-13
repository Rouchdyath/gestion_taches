@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-100 px-6 py-8">
    <div class="max-w-2xl mx-auto bg-white rounded-xl border border-gray-200 shadow-sm p-8">

        <h1 class="text-xl font-bold text-gray-800 mb-6">Modifier la tâche</h1>

        <form action="{{ route('tasks.update', $task->id) }}" method="POST" class="space-y-5" x-data="{ participantFields: @js($task->users->pluck('email')->values()) }">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nom</label>
                <input type="text" name="nom" value="{{ $task->nom }}"
                       class="w-full rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <textarea name="description" rows="3"
                       class="w-full rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm">{{ $task->description }}</textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date début</label>
                    <input type="date" name="date_debut" value="{{ $task->date_debut }}"
                           class="w-full rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date fin</label>
                    <input type="date" name="date_fin" value="{{ $task->date_fin }}"
                           class="w-full rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Lieu</label>
                <input type="text" name="lieu" value="{{ $task->lieu }}"
                       class="w-full rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Rappel</label>
                <input type="datetime-local" name="reminder_at"
                       value="{{ old('reminder_at', $task->reminder_at?->format('Y-m-d\TH:i')) }}"
                       class="w-full rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm">
                @error('reminder_at')<p class="text-sm text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Statut</label>
                <select name="statut" class="w-full rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm">
                    <option value="En attente" {{ $task->statut == 'En attente' ? 'selected' : '' }}>En attente</option>
                    <option value="En cours" {{ $task->statut == 'En cours' ? 'selected' : '' }}>En cours</option>
                    <option value="Terminée" {{ $task->statut == 'Terminée' ? 'selected' : '' }}>Terminée</option>
                </select>
            </div>
             <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Priorité</label>
            <select name="priorite" class="w-full rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm">
                <option value="Haute" {{ (old('priorite', $task->priorite ?? '')) == 'Haute' ? 'selected' : '' }}>Haute</option>
                <option value="Normale" {{ (old('priorite', $task->priorite ?? 'Normale')) == 'Normale' ? 'selected' : '' }}>Normale</option>
                <option value="Basse" {{ (old('priorite', $task->priorite ?? '')) == 'Basse' ? 'selected' : '' }}>Basse</option>
            </select>
            </div>

            <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Progression : <span id="progression-value">{{ $task->progression ?? 0 }}</span>%
            </label>
            <input type="range" name="progression" min="0" max="100" step="5"
                value="{{ old('progression', $task->progression ?? 0) }}"
                oninput="document.getElementById('progression-value').textContent = this.value"
                class="w-full accent-sky-500">
            </div>
  

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Projet</label>
                <select name="project_id" class="w-full rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm">
                    <option value="">-- Aucun projet --</option>
                    @foreach($projects as $project)
                        <option value="{{ $project->id }}" {{ $task->project_id == $project->id ? 'selected' : '' }}>
                            {{ $project->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Participants</label>
                <label class="flex items-center gap-2 mb-3 text-sm text-gray-700">
                    <input type="checkbox" name="assign_to_me" value="1"
                           {{ old('assign_to_me', $task->users->contains(auth()->id()) ? '1' : '') ? 'checked' : '' }}
                           class="rounded border-gray-300 text-sky-500 shadow-sm focus:ring-sky-500">
                    M’ajouter comme participant
                </label>
                <template x-for="(email, index) in participantFields" :key="index">
                    <div class="flex gap-2 mt-2 first:mt-0">
                        <input list="task-participants" name="participant_emails[]" x-model="participantFields[index]" placeholder="participant@exemple.com"
                               class="flex-1 rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm">
                        <button type="button" x-show="participantFields.length > 1" @click="participantFields.splice(index, 1)" class="px-3 text-red-500" title="Retirer">×</button>
                    </div>
                </template>
                <button type="button" @click="participantFields.push('')" class="mt-2 text-sm text-sky-600">+ Ajouter un participant</button>
                <datalist id="task-participants">
                    @foreach($users as $user)
                        <option value="{{ $user->email }}">{{ $user->name }}</option>
                    @endforeach
                </datalist>
                <p class="text-xs text-gray-400 mt-1">Saisissez un email par champ. Laissez vide pour retirer les participants.</p>
            </div>

            <div class="flex gap-3 pt-2">
                <button class="bg-sky-500 hover:bg-sky-600 text-white font-medium px-5 py-2.5 rounded-lg transition">
                    Modifier
                </button>
                <a href="{{ route('tasks.index') }}"
                   class="text-gray-600 hover:bg-gray-100 font-medium px-5 py-2.5 rounded-lg transition">
                    Annuler
                </a>
            </div>
        </form>
    </div>
</div>
@endsection