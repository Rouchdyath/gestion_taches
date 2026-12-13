@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-100 px-6 py-8">
    <div class="max-w-2xl mx-auto bg-white rounded-xl border border-gray-200 shadow-sm p-8">
        <h1 class="text-xl font-bold text-gray-800 mb-6">Modifier le projet</h1>
        <form action="{{ route('projects.update', $project) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Nom</label>
                <input id="name" type="text" name="name" value="{{ old('name', $project->name) }}" required class="w-full rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm">
                @error('name')<p class="text-sm text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <textarea id="description" name="description" rows="5" class="w-full rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm">{{ old('description', $project->description) }}</textarea>
                @error('description')<p class="text-sm text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="statut" class="block text-sm font-medium text-gray-700 mb-1">Statut</label>
                <select id="statut" name="statut" class="w-full rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm">
                    @foreach(['En attente', 'En cours', 'Terminée'] as $status)
                        <option value="{{ $status }}" {{ old('statut', $project->statut) === $status ? 'selected' : '' }}>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-3 pt-2">
                <button class="bg-sky-500 hover:bg-sky-600 text-white font-medium px-5 py-2.5 rounded-lg transition">Enregistrer</button>
                <a href="{{ route('projects.show', $project) }}" class="text-gray-600 hover:bg-gray-100 font-medium px-5 py-2.5 rounded-lg transition">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection
