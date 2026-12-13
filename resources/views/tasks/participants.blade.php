@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-100 px-6 py-8">
    <div class="max-w-3xl mx-auto">
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Participants</h1>
                <p class="text-sm text-gray-500">{{ $task->nom }}</p>
            </div>
            <a href="{{ route('tasks.index') }}" class="text-sm text-gray-600 hover:text-sky-600">Retour aux tâches</a>
        </div>

        @if(session('success'))
            <div class="mb-6 bg-sky-50 border border-sky-200 text-sky-700 px-4 py-3 rounded-lg text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if($canManage)
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-6">
                <h2 class="font-semibold text-gray-800 mb-4">Ajouter un participant</h2>
                <form action="{{ route('tasks.participants.store', $task) }}" method="POST" class="flex flex-col sm:flex-row gap-3 sm:items-end">
                    @csrf
                    <div class="flex-1">
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email du compte</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required placeholder="participant@exemple.com" class="w-full rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm">
                        @error('email')<p class="text-sm text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <button class="bg-sky-500 hover:bg-sky-600 text-white font-medium px-5 py-2.5 rounded-lg transition">Ajouter</button>
                </form>
            </div>
        @endif

        <div class="bg-white rounded-xl border border-gray-200 shadow-sm divide-y divide-gray-100">
            @forelse($task->users as $user)
                <div class="p-4 flex items-center justify-between">
                    <div>
                        <div class="font-medium text-gray-800">{{ $user->name }}</div>
                        <div class="text-sm text-gray-500">{{ $user->email }}</div>
                    </div>
                    @if($canManage)
                        <form action="{{ route('tasks.participants.destroy', [$task, $user]) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button class="text-sm font-medium text-red-500 hover:bg-red-50 px-3 py-1.5 rounded-lg transition">Retirer</button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="p-6 text-sm text-gray-400">Aucun participant pour cette tâche.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
