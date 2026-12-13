@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-100 px-6 py-8">
    <div class="max-w-5xl mx-auto">
        <div class="flex items-start justify-between gap-4 mb-8">
            <div>
                <p class="text-sm text-sky-600 mb-1">Tâche</p>
                <h1 class="text-2xl font-bold text-gray-800">{{ $task->nom }}</h1>
                <p class="text-sm text-gray-500 mt-2">{{ $task->description }}</p>
            </div>
            <a href="{{ route('tasks.index') }}" class="text-sm text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg transition">Retour</a>
        </div>

        @if(session('success'))
            <div class="mb-6 bg-sky-50 border border-sky-200 text-sky-700 px-4 py-3 rounded-lg text-sm">{{ session('success') }}</div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <section class="lg:col-span-2 space-y-6">
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <h2 class="font-semibold text-gray-800 mb-4">Pièces jointes</h2>

                    <form action="{{ route('tasks.attachments.store', $task) }}" method="POST" enctype="multipart/form-data" class="flex flex-col sm:flex-row gap-3 mb-5">
                        @csrf
                        <label for="attachment-file" class="sr-only">Choisir un fichier</label>
                        <input id="attachment-file" type="file" name="file" required
                               accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.jpg,.jpeg,.png,.zip"
                               class="flex-1 text-sm text-gray-500 file:mr-3 file:rounded-lg file:border-0 file:bg-sky-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-sky-700">
                        <button class="bg-sky-500 hover:bg-sky-600 text-white font-medium px-4 py-2 rounded-lg transition">Ajouter</button>
                    </form>
                    @error('file')<p class="text-sm text-red-500 mb-4">{{ $message }}</p>@enderror

                    <div class="divide-y divide-gray-100">
                        @forelse($task->attachments as $attachment)
                            <div class="py-3 flex items-center justify-between gap-3 first:pt-0">
                                <div class="min-w-0">
                                    <a href="{{ route('tasks.attachments.download', [$task, $attachment]) }}" class="text-sm font-medium text-sky-600 hover:underline truncate block">
                                        {{ $attachment->original_name }}
                                    </a>
                                    <div class="text-xs text-gray-400 mt-1">
                                        {{ $attachment->uploader->name }} · {{ number_format($attachment->size / 1024, 1, ',', ' ') }} Ko
                                    </div>
                                </div>
                                @if($attachment->uploaded_by === auth()->id() || $task->creator_id === auth()->id())
                                    <form action="{{ route('tasks.attachments.destroy', [$task, $attachment]) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-xs text-red-500 hover:bg-red-50 px-2 py-1 rounded-lg">Supprimer</button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-gray-400">Aucune pièce jointe.</p>
                        @endforelse
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <div class="flex items-center justify-between gap-4 mb-4">
                        <h2 class="font-semibold text-gray-800">Sous-tâches</h2>
                        @php
                            $subtaskCount = $task->subtasks->count();
                            $completedSubtasks = $task->subtasks->where('completed', true)->count();
                        @endphp
                        <span class="text-sm text-gray-500">{{ $completedSubtasks }}/{{ $subtaskCount }} terminée(s)</span>
                    </div>

                    <form action="{{ route('tasks.subtasks.store', $task) }}" method="POST" class="flex gap-3 mb-5">
                        @csrf
                        <label for="subtask-title" class="sr-only">Titre de la sous-tâche</label>
                        <input id="subtask-title" type="text" name="title" value="{{ old('title') }}" required maxlength="255"
                               class="flex-1 rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm"
                               placeholder="Nouvelle sous-tâche">
                        <button class="bg-sky-500 hover:bg-sky-600 text-white font-medium px-4 py-2 rounded-lg transition">Ajouter</button>
                    </form>
                    @error('title')<p class="text-sm text-red-500 mb-4">{{ $message }}</p>@enderror

                    <div class="divide-y divide-gray-100">
                        @forelse($task->subtasks as $subtask)
                            <div class="py-3 flex items-center justify-between gap-3 first:pt-0">
                                <form action="{{ route('tasks.subtasks.toggle', [$task, $subtask]) }}" method="POST" class="flex-1">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="flex items-center gap-3 text-left w-full">
                                        <span class="w-5 h-5 rounded border flex items-center justify-center {{ $subtask->completed ? 'bg-sky-500 border-sky-500 text-white' : 'border-gray-300 text-transparent' }}">
                                            ✓
                                        </span>
                                        <span class="text-sm {{ $subtask->completed ? 'line-through text-gray-400' : 'text-gray-700' }}">{{ $subtask->title }}</span>
                                    </button>
                                </form>
                                <form action="{{ route('tasks.subtasks.destroy', [$task, $subtask]) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-xs text-red-500 hover:bg-red-50 px-2 py-1 rounded-lg">Supprimer</button>
                                </form>
                            </div>
                        @empty
                            <p class="text-sm text-gray-400">Aucune sous-tâche.</p>
                        @endforelse
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <h2 class="font-semibold text-gray-800 mb-4">Commentaires</h2>
                    <form action="{{ route('tasks.comments.store', $task) }}" method="POST" class="mb-6">
                        @csrf
                        <label for="comment-body" class="sr-only">Votre commentaire</label>
                        <textarea id="comment-body" name="body" rows="3" required maxlength="5000"
                                  class="w-full rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm"
                                  placeholder="Ajouter un commentaire...">{{ old('body') }}</textarea>
                        @error('body')<p class="text-sm text-red-500 mt-1">{{ $message }}</p>@enderror
                        <div class="flex justify-end mt-3">
                            <button class="bg-sky-500 hover:bg-sky-600 text-white font-medium px-4 py-2 rounded-lg transition">Publier</button>
                        </div>
                    </form>

                    <div class="divide-y divide-gray-100">
                        @forelse($task->comments as $comment)
                            <article class="py-4 first:pt-0">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <div class="font-medium text-sm text-gray-800">{{ $comment->user->name }}</div>
                                        <div class="text-xs text-gray-400">{{ $comment->created_at->diffForHumans() }}</div>
                                    </div>
                                    @if($comment->user_id === auth()->id() || $task->creator_id === auth()->id())
                                        <form action="{{ route('tasks.comments.destroy', [$task, $comment]) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-xs text-red-500 hover:bg-red-50 px-2 py-1 rounded-lg">Supprimer</button>
                                        </form>
                                    @endif
                                </div>
                                <p class="text-sm text-gray-600 mt-3 whitespace-pre-line">{{ $comment->body }}</p>
                            </article>
                        @empty
                            <p class="text-sm text-gray-400">Aucun commentaire pour cette tâche.</p>
                        @endforelse
                    </div>
                </div>
            </section>

            <aside class="space-y-6">
                <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <h2 class="font-semibold text-gray-800 mb-4">Informations</h2>
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Statut</dt><dd class="font-medium text-gray-800">{{ $task->statut }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Priorité</dt><dd class="font-medium text-gray-800">{{ $task->priorite }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Progression</dt><dd class="font-medium text-gray-800">{{ $task->progression }}%</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-gray-500">Échéance</dt><dd class="font-medium text-gray-800">{{ \Carbon\Carbon::parse($task->date_fin)->format('d/m/Y') }}</dd></div>
                        @if($task->reminder_at)
                            <div class="flex justify-between gap-3"><dt class="text-gray-500">Rappel</dt><dd class="font-medium text-gray-800">{{ $task->reminder_at->format('d/m/Y H:i') }}</dd></div>
                        @endif
                        @if($task->statut !== 'Terminée' && \Carbon\Carbon::parse($task->date_fin)->isPast())
                            <div class="text-sm text-red-600 bg-red-50 px-3 py-2 rounded-lg">Cette tâche est en retard.</div>
                        @endif
                    </dl>
                </section>

                <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <h2 class="font-semibold text-gray-800 mb-4">Historique</h2>
                    <div class="space-y-4">
                        @forelse($task->activities as $activity)
                            @php
                                $labels = [
                                    'task_created' => 'a créé la tâche',
                                    'task_updated' => 'a modifié la tâche',
                                    'status_changed' => 'a changé le statut',
                                    'participant_added' => 'a ajouté un participant',
                                    'participant_removed' => 'a retiré un participant',
                                    'comment_added' => 'a ajouté un commentaire',
                                    'comment_deleted' => 'a supprimé un commentaire',
                                    'subtask_added' => 'a ajouté une sous-tâche',
                                    'subtask_completed' => 'a terminé une sous-tâche',
                                    'subtask_reopened' => 'a rouvert une sous-tâche',
                                    'subtask_deleted' => 'a supprimé une sous-tâche',
                                    'attachment_added' => 'a ajouté une pièce jointe',
                                    'attachment_deleted' => 'a supprimé une pièce jointe',
                                ];
                            @endphp
                            <div class="text-sm">
                                <span class="font-medium text-gray-800">{{ $activity->user?->name ?? 'Utilisateur supprimé' }}</span>
                                <span class="text-gray-600">{{ $labels[$activity->action] ?? $activity->action }}</span>
                                @if($activity->action === 'status_changed')
                                    <span class="text-gray-500">de « {{ $activity->changes['from'] }} » à « {{ $activity->changes['to'] }} »</span>
                                @endif
                                @if(in_array($activity->action, ['participant_added', 'participant_removed']))
                                    <span class="text-gray-500">: {{ $activity->changes['participant_name'] }}</span>
                                @endif
                                <div class="text-xs text-gray-400 mt-1">{{ $activity->created_at->diffForHumans() }}</div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-400">Aucune activité enregistrée.</p>
                        @endforelse
                    </div>
                </section>
            </aside>
        </div>
    </div>
</div>
@endsection
