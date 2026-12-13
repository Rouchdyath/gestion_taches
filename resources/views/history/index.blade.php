@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-slate-50 px-5 py-8 sm:px-8">
    <div class="mx-auto max-w-5xl">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="mb-2 text-sm font-semibold uppercase tracking-wider text-sky-600">Suivi d’équipe</p>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900">Historique</h1>
                <p class="mt-2 text-sm text-slate-500">Les actions récentes sur vos projets et tâches accessibles.</p>
            </div>
            <a href="{{ route('tasks.index') }}" class="rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700">
                Retour aux tâches
            </a>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            @forelse($activities as $entry)
                @php
                    $activity = $entry['activity'];
                    $isTask = $entry['kind'] === 'task';
                    $subject = $isTask ? $activity->task : $activity->project;
                    $labels = [
                        'task_created' => 'a créé la tâche',
                        'task_updated' => 'a modifié la tâche',
                        'status_changed' => 'a changé le statut de la tâche',
                        'participant_added' => 'a ajouté un participant',
                        'participant_removed' => 'a retiré un participant',
                        'comment_added' => 'a commenté la tâche',
                        'comment_deleted' => 'a supprimé un commentaire',
                        'subtask_added' => 'a ajouté une sous-tâche',
                        'subtask_completed' => 'a terminé une sous-tâche',
                        'subtask_reopened' => 'a rouvert une sous-tâche',
                        'subtask_deleted' => 'a supprimé une sous-tâche',
                        'attachment_added' => 'a ajouté une pièce jointe',
                        'attachment_deleted' => 'a supprimé une pièce jointe',
                        'project_created' => 'a créé le projet',
                        'project_updated' => 'a modifié le projet',
                        'project_status_changed' => 'a changé le statut du projet',
                        'invitation_sent' => 'a invité une personne au projet',
                        'invitation_accepted' => 'a rejoint le projet',
                    ];
                    $fieldLabels = [
                        'nom' => 'Nom',
                        'description' => 'Description',
                        'date_debut' => 'Date de début',
                        'date_fin' => 'Échéance',
                        'lieu' => 'Lieu',
                        'statut' => 'Statut',
                        'priorite' => 'Priorité',
                        'progression' => 'Progression',
                        'name' => 'Nom',
                    ];
                @endphp
                <article class="flex gap-4 border-b border-slate-100 p-5 last:border-b-0 sm:p-6">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $isTask ? 'bg-sky-50 text-sky-600' : 'bg-violet-50 text-violet-600' }}">
                        @if($isTask)
                            <span class="text-sm font-bold">T</span>
                        @else
                            <span class="text-sm font-bold">P</span>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-1 text-sm text-slate-600">
                            <span class="font-semibold text-slate-900">{{ $activity->user?->name ?? 'Utilisateur supprimé' }}</span>
                            <span>{{ $labels[$activity->action] ?? 'a effectué une action' }}</span>
                            <a href="{{ $isTask ? route('tasks.show', $subject) : route('projects.show', $subject) }}"
                               class="font-semibold {{ $isTask ? 'text-sky-700 hover:text-sky-900' : 'text-violet-700 hover:text-violet-900' }}">
                                « {{ $isTask ? $subject->nom : $subject->name }} »
                            </a>
                        </div>

                        @if($activity->action === 'status_changed' || $activity->action === 'project_status_changed')
                            <p class="mt-2 inline-flex rounded-lg bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-600">
                                {{ $activity->changes['from'] ?? '—' }} <span class="mx-2 text-slate-400">→</span> {{ $activity->changes['to'] ?? '—' }}
                            </p>
                        @endif

                        @if($activity->action === 'task_updated' || $activity->action === 'project_updated')
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach($activity->changes ?? [] as $field => $change)
                                    @if(is_array($change) && array_key_exists('from', $change))
                                        <span class="rounded-lg bg-slate-50 px-3 py-1.5 text-xs text-slate-600">
                                            {{ $fieldLabels[$field] ?? $field }}:
                                            {{ filled($change['from']) ? $change['from'] : 'vide' }}
                                            <span class="mx-1 text-slate-400">→</span>
                                            {{ filled($change['to']) ? $change['to'] : 'vide' }}
                                        </span>
                                    @elseif(is_array($change) && $change !== [])
                                        <span class="rounded-lg bg-slate-50 px-3 py-1.5 text-xs text-slate-600">
                                            {{ $field === 'participants_added' ? 'Ajoutés' : 'Retirés' }} :
                                            {{ implode(', ', $change) }}
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        @endif

                        @if(in_array($activity->action, ['invitation_sent', 'invitation_accepted']))
                            <p class="mt-2 text-xs text-slate-500">
                                {{ $activity->changes['email'] ?? $activity->changes['member_name'] ?? '' }}
                            </p>
                        @endif
                        @if(in_array($activity->action, ['subtask_added', 'subtask_completed', 'subtask_reopened', 'subtask_deleted', 'attachment_added', 'attachment_deleted']))
                            <p class="mt-2 text-xs text-slate-500">{{ $activity->changes['title'] ?? $activity->changes['name'] ?? '' }}</p>
                        @endif

                        <p class="mt-2 text-xs text-slate-400">{{ $activity->created_at->format('d/m/Y à H:i') }} · {{ $activity->created_at->diffForHumans() }}</p>
                    </div>
                </article>
            @empty
                <div class="px-6 py-16 text-center">
                    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-sky-50 text-sky-600">
                        <span class="text-xl font-bold">↺</span>
                    </div>
                    <h2 class="font-semibold text-slate-900">L’historique est encore vide</h2>
                    <p class="mt-2 text-sm text-slate-500">Les prochaines actions sur vos projets et tâches apparaîtront ici.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
