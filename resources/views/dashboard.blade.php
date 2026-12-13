@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-slate-50 px-4 py-6 sm:px-8 sm:py-8">
    <div class="mx-auto max-w-7xl">
        <section class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-sky-600 via-blue-600 to-indigo-700 px-6 py-8 text-white shadow-lg shadow-sky-900/10 sm:px-9 sm:py-10">
            <div class="absolute -right-14 -top-20 h-64 w-64 rounded-full bg-white/10 blur-2xl" aria-hidden="true"></div>
            <div class="absolute -bottom-28 right-40 h-56 w-56 rounded-full bg-cyan-300/20 blur-3xl" aria-hidden="true"></div>
            <div class="relative flex flex-wrap items-end justify-between gap-6">
                <div>
                    <p class="mb-3 inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold tracking-wide text-sky-50 ring-1 ring-white/20">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                        Votre espace de travail
                    </p>
                    <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Bonjour {{ auth()->user()->name }} 👋</h1>
                    <p class="mt-3 max-w-xl text-sm leading-6 text-sky-100 sm:text-base">Un petit pas après l’autre : retrouvez vos projets, vos priorités et les dernières nouvelles de l’équipe.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('tasks.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-sky-700 shadow-sm transition hover:bg-sky-50">
                        <span class="text-lg leading-none">+</span> Nouvelle tâche
                    </a>
                    <a href="{{ route('projects.create') }}" class="inline-flex items-center rounded-xl border border-white/30 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/20">
                        Nouveau projet
                    </a>
                </div>
            </div>
        </section>

        <section class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3" aria-label="Résumé de l’activité">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-slate-500">Mes projets</p>
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-50 text-violet-600" aria-hidden="true">▦</span>
                </div>
                <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">{{ $projects->count() }}</p>
                <p class="mt-1 text-xs text-slate-400">Projets créés ou partagés avec vous</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-slate-500">Tâches créées</p>
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-600" aria-hidden="true">✓</span>
                </div>
                <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">{{ $myTasks->count() }}</p>
                <p class="mt-1 text-xs text-slate-400">Tâches que vous avez lancées</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-slate-500">Tâches qui me sont assignées</p>
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600" aria-hidden="true">↗</span>
                </div>
                <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">{{ $assignedTasks->count() }}</p>
                <p class="mt-1 text-xs text-slate-400">Votre prochaine contribution commence ici</p>
            </article>
        </section>

        <div class="mt-8 grid grid-cols-1 gap-8 xl:grid-cols-3">
            <div class="space-y-8 xl:col-span-2">
                <section>
                    <div class="mb-4 flex items-end justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-sky-600">En équipe</p>
                            <h2 class="mt-1 text-xl font-bold text-slate-900">Mes projets</h2>
                        </div>
                        <a href="{{ route('projects.index') }}" class="text-sm font-semibold text-sky-700 hover:text-sky-900">Voir les projets <span aria-hidden="true">→</span></a>
                    </div>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        @forelse($projects as $project)
                            @php
                                $total = $project->tasks_count;
                                $done = $project->completed_tasks_count;
                                $percent = $total > 0 ? round(($done / $total) * 100) : 0;
                            @endphp
                            <a href="{{ route('projects.show', $project) }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-sky-200 hover:shadow-md">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <h3 class="truncate font-semibold text-slate-900 group-hover:text-sky-700">{{ $project->name }}</h3>
                                        <p class="mt-1 line-clamp-2 min-h-10 text-sm text-slate-500">{{ $project->description ?: 'Aucune description pour le moment.' }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full bg-sky-50 px-2.5 py-1 text-xs font-medium text-sky-700">{{ $project->statut }}</span>
                                </div>
                                <div class="mt-5 flex items-center justify-between text-xs text-slate-500">
                                    <span>{{ $total }} tâche(s)</span>
                                    <span class="font-semibold text-slate-700">{{ $percent }}% terminé</span>
                                </div>
                                <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-gradient-to-r from-sky-500 to-indigo-500 transition-all" style="width: {{ $percent }}%"></div>
                                </div>
                            </a>
                        @empty
                            <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-xl text-sky-600" aria-hidden="true">▦</div>
                                <h3 class="mt-3 font-semibold text-slate-900">Votre premier projet vous attend</h3>
                                <p class="mt-1 text-sm text-slate-500">Créez un espace pour organiser le travail et inviter votre équipe.</p>
                                <a href="{{ route('projects.create') }}" class="mt-4 inline-flex rounded-xl bg-sky-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-sky-700">Créer un projet</a>
                            </div>
                        @endforelse
                    </div>
                </section>

                <section>
                    <div class="mb-4 flex items-end justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">À vous de jouer</p>
                            <h2 class="mt-1 text-xl font-bold text-slate-900">Mes tâches assignées</h2>
                        </div>
                        <a href="{{ route('tasks.participating') }}" class="text-sm font-semibold text-sky-700 hover:text-sky-900">Voir mes participations <span aria-hidden="true">→</span></a>
                    </div>
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        @forelse($assignedTasks as $task)
                            <a href="{{ route('tasks.show', $task) }}" class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 p-4 transition last:border-0 hover:bg-slate-50 sm:px-5">
                                <div class="min-w-0">
                                    <h3 class="truncate text-sm font-semibold text-slate-800">{{ $task->nom }}</h3>
                                    <p class="mt-1 text-xs text-slate-500">Créée par {{ $task->creator->name }} · Échéance {{ \Carbon\Carbon::parse($task->date_fin)->format('d/m/Y') }}</p>
                                </div>
                                <span class="rounded-full px-3 py-1 text-xs font-semibold
                                    {{ $task->statut === 'Terminée' ? 'bg-emerald-50 text-emerald-700' : ($task->statut === 'En cours' ? 'bg-sky-50 text-sky-700' : 'bg-amber-50 text-amber-700') }}">
                                    {{ $task->statut }}
                                </span>
                            </a>
                        @empty
                            <div class="px-5 py-9 text-center">
                                <p class="font-medium text-slate-700">Pas encore de tâche assignée</p>
                                <p class="mt-1 text-sm text-slate-500">Lorsqu’un membre vous assignera une tâche, elle apparaîtra ici.</p>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

            <aside class="space-y-8">
                <section>
                    <div class="mb-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">Votre activité</p>
                        <h2 class="mt-1 text-xl font-bold text-slate-900">Tâches récentes</h2>
                    </div>
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        @forelse($myTasks->take(6) as $task)
                            <a href="{{ route('tasks.show', $task) }}" class="block border-b border-slate-100 p-4 transition last:border-0 hover:bg-slate-50">
                                <div class="flex items-start justify-between gap-3">
                                    <h3 class="text-sm font-semibold text-slate-800">{{ $task->nom }}</h3>
                                    <span class="shrink-0 rounded-full bg-slate-100 px-2 py-1 text-[10px] font-medium text-slate-600">{{ $task->statut }}</span>
                                </div>
                                <div class="mt-3 flex items-center justify-between">
                                    <div class="flex -space-x-2">
                                        @forelse($task->users->take(3) as $user)
                                            <span title="{{ $user->name }}" class="flex h-7 w-7 items-center justify-center rounded-full border-2 border-white bg-sky-100 text-[10px] font-bold text-sky-700">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                                        @empty
                                            <span class="text-xs text-slate-400">Aucun participant</span>
                                        @endforelse
                                    </div>
                                    <span class="text-xs text-slate-400">{{ \Carbon\Carbon::parse($task->date_fin)->diffForHumans() }}</span>
                                </div>
                            </a>
                        @empty
                            <div class="p-5 text-sm text-slate-500">Créez une tâche pour commencer à suivre votre activité.</div>
                        @endforelse
                    </div>
                </section>

                <section>
                    <div class="mb-4 flex items-end justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-amber-600">En direct</p>
                            <h2 class="mt-1 text-xl font-bold text-slate-900">Activité récente</h2>
                        </div>
                        <a href="{{ route('history.index') }}" class="text-sm font-semibold text-sky-700 hover:text-sky-900">Voir tout</a>
                    </div>
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        @forelse($recentActivities as $activity)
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
                            <a href="{{ route('tasks.show', $activity->task) }}" class="block border-b border-slate-100 p-4 transition last:border-0 hover:bg-slate-50">
                                <p class="text-sm leading-5 text-slate-600">
                                    <span class="font-semibold text-slate-800">{{ $activity->user?->name ?? 'Utilisateur supprimé' }}</span>
                                    {{ $labels[$activity->action] ?? 'a effectué une action sur' }}
                                    <span class="font-semibold text-sky-700">« {{ $activity->task->nom }} »</span>
                                </p>
                                @if($activity->action === 'status_changed')
                                    <p class="mt-2 inline-flex rounded-lg bg-slate-50 px-2.5 py-1 text-xs text-slate-600">{{ $activity->changes['from'] ?? '—' }} <span class="mx-2 text-slate-400">→</span> {{ $activity->changes['to'] ?? '—' }}</p>
                                @endif
                                <p class="mt-2 text-xs text-slate-400">{{ $activity->created_at->diffForHumans() }}</p>
                            </a>
                        @empty
                            <div class="p-5 text-sm text-slate-500">Les prochaines actions de l’équipe s’afficheront ici.</div>
                        @endforelse
                    </div>
                </section>
            </aside>
        </div>
    </div>
</div>
@endsection
