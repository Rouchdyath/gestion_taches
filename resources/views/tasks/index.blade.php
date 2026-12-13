@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-100 px-6 py-8">

    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Tableau des tâches</h1>
            <p class="text-sm text-gray-500">{{ $tasks->count() }} tâche(s) au total</p>
        </div>
        <a href="{{ route('tasks.create') }}"
           class="inline-flex items-center gap-2 bg-sky-500 hover:bg-sky-600 text-white font-medium px-4 py-2 rounded-lg shadow-sm transition">
            <span class="text-lg leading-none">+</span> Nouvelle tâche
        </a>
    </div>

    @if(session('success'))
        <div id="flash-msg" class="mb-6 bg-sky-50 border border-sky-200 text-sky-700 px-4 py-3 rounded-lg text-sm">
            {{ session('success') }}
        </div>
    @endif

    <form method="GET" action="{{ route('tasks.index') }}" class="mb-6 bg-white rounded-xl border border-gray-200 shadow-sm p-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="lg:col-span-2">
                <label for="task-search" class="sr-only">Rechercher</label>
                <input id="task-search" type="search" name="search" value="{{ request('search') }}" placeholder="Rechercher une tâche..."
                       class="w-full rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 text-sm">
            </div>
            <select name="statut" aria-label="Filtrer par statut" class="rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 text-sm">
                <option value="">Tous les statuts</option>
                @foreach(['En attente', 'En cours', 'Terminée'] as $statut)
                    <option value="{{ $statut }}" @selected(request('statut') === $statut)>{{ $statut }}</option>
                @endforeach
            </select>
            <select name="priorite" aria-label="Filtrer par priorité" class="rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 text-sm">
                <option value="">Toutes les priorités</option>
                @foreach(['Haute', 'Normale', 'Basse'] as $priorite)
                    <option value="{{ $priorite }}" @selected(request('priorite') === $priorite)>{{ $priorite }}</option>
                @endforeach
            </select>
            <select name="project_id" aria-label="Filtrer par projet" class="rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 text-sm">
                <option value="">Tous les projets</option>
                @foreach($projects as $project)
                    <option value="{{ $project->id }}" @selected((string) request('project_id') === (string) $project->id)>{{ $project->name }}</option>
                @endforeach
            </select>
            <select name="assigned_to" aria-label="Filtrer par participant" class="rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 text-sm">
                <option value="">Tous les participants</option>
                @foreach($participants as $participant)
                    <option value="{{ $participant->id }}" @selected((string) request('assigned_to') === (string) $participant->id)>{{ $participant->name }}</option>
                @endforeach
            </select>
            <select name="due" aria-label="Filtrer par échéance" class="rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 text-sm">
                <option value="">Toutes les échéances</option>
                <option value="overdue" @selected(request('due') === 'overdue')>En retard</option>
                <option value="week" @selected(request('due') === 'week')>7 prochains jours</option>
                <option value="month" @selected(request('due') === 'month')>30 prochains jours</option>
            </select>
        </div>
        <div class="flex flex-wrap gap-2 mt-3">
            <button type="submit" class="bg-sky-500 hover:bg-sky-600 text-white text-sm font-medium px-4 py-2 rounded-lg transition">Appliquer</button>
            <a href="{{ route('tasks.index') }}" class="text-gray-600 hover:bg-gray-100 text-sm font-medium px-4 py-2 rounded-lg transition">Réinitialiser</a>
        </div>
    </form>

    @php
        $currentView = request('view', 'kanban');
        $preservedFilters = request()->except(['view', 'month', 'page']);
        $statusStyles = [
            'En attente' => 'bg-gray-200 text-gray-700',
            'En cours'   => 'bg-sky-100 text-sky-700',
            'Terminée'   => 'bg-emerald-100 text-emerald-700',
        ];
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1">
            @foreach(['kanban' => 'Kanban', 'list' => 'Liste', 'calendar' => 'Calendrier'] as $viewName => $viewLabel)
                <a href="{{ route('tasks.index', array_merge($preservedFilters, ['view' => $viewName])) }}"
                   class="px-3 py-1.5 rounded-md text-sm font-medium transition {{ $currentView === $viewName ? 'bg-sky-500 text-white' : 'text-gray-600 hover:bg-gray-100' }}">
                    {{ $viewLabel }}
                </a>
            @endforeach
        </div>
        @if($currentView === 'calendar')
            @php
                $calendarMonth = request('month')
                    ? \Carbon\Carbon::createFromFormat('Y-m', request('month'))->startOfMonth()
                    : now()->startOfMonth();
                $previousMonth = $calendarMonth->copy()->subMonth()->format('Y-m');
                $nextMonth = $calendarMonth->copy()->addMonth()->format('Y-m');
            @endphp
            <div class="flex items-center gap-2">
                <a href="{{ route('tasks.index', array_merge($preservedFilters, ['view' => 'calendar', 'month' => $previousMonth])) }}" class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white text-sm text-gray-600 hover:bg-gray-50">‹ Précédent</a>
                <span class="text-sm font-semibold text-gray-800 min-w-36 text-center">{{ $calendarMonth->translatedFormat('F Y') }}</span>
                <a href="{{ route('tasks.index', array_merge($preservedFilters, ['view' => 'calendar', 'month' => $nextMonth])) }}" class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white text-sm text-gray-600 hover:bg-gray-50">Suivant ›</a>
            </div>
        @endif
    </div>

    @if($currentView === 'kanban')
    @php
        $columns = [
            'En attente' => ['label' => 'En attente', 'header' => 'bg-gray-400'],
            'En cours'   => ['label' => 'En cours',   'header' => 'bg-sky-500'],
            'Terminée'   => ['label' => 'Terminée',   'header' => 'bg-emerald-500'],
        ];
        $statusStyles = [
            'En attente' => 'bg-gray-200 text-gray-700',
            'En cours'   => 'bg-sky-100 text-sky-700',
            'Terminée'   => 'bg-emerald-100 text-emerald-700',
        ];
    @endphp

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 items-start">
        @foreach($columns as $statut => $col)
            <div class="bg-gray-50 rounded-xl border border-gray-200">

                <div class="flex items-center justify-between px-4 py-3 rounded-t-xl {{ $col['header'] }}">
                    <span class="text-white font-medium text-sm">{{ $col['label'] }}</span>
                    <span class="col-count bg-white/25 text-white text-xs font-semibold px-2 py-0.5 rounded-full">
                        {{ $tasks->where('statut', $statut)->count() }}
                    </span>
                </div>

                <div class="kanban-column p-3 space-y-3 min-h-[120px]" data-status="{{ $statut }}">
                    @foreach($tasks->where('statut', $statut) as $task)
                        <div class="task-card bg-white rounded-lg border border-gray-200 shadow-sm p-4 cursor-grab active:cursor-grabbing"
                             data-task-id="{{ $task->id }}">

                            <div class="flex justify-between items-start mb-2">
                                @if($task->project)
                                    <span class="inline-block text-xs text-sky-600 bg-sky-50 px-2 py-0.5 rounded">
                                        📁 {{ $task->project->name }}
                                    </span>
                                @else
                                    <span></span>
                                @endif

                                {{-- fallback select, utile sur mobile --}}
                                <select data-task-id="{{ $task->id }}"
                                        class="status-select text-[11px] font-medium px-2 py-0.5 rounded-full border-0 {{ $statusStyles[$task->statut] }}">
                                    @foreach(array_keys($columns) as $status)
                                        <option value="{{ $status }}" {{ $task->statut === $status ? 'selected' : '' }}>{{ $status }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @php
                                $priorityStyles = [
                                    'Haute'   => 'bg-red-100 text-red-600',
                                    'Normale' => 'bg-sky-100 text-sky-600',
                                    'Basse'   => 'bg-emerald-100 text-emerald-600',
                                ];
                            @endphp

                            <span class="inline-block text-[10px] font-semibold px-2 py-0.5 rounded mb-2 {{ $priorityStyles[$task->priorite] ?? 'bg-gray-100 text-gray-600' }}">
                                {{ $task->priorite }}
                            </span>

                            <div class="font-medium text-gray-800 text-sm mb-1">{{ $task->nom }}</div>
                            <p class="text-xs text-gray-500 mb-3 line-clamp-2">{{ $task->description }}</p>

                            <div class="text-xs text-gray-400 mb-3">
                                📅 {{ \Carbon\Carbon::parse($task->date_fin)->format('d/m/Y') }} · 📍 {{ $task->lieu }}
                                @if($task->statut !== 'Terminée' && \Carbon\Carbon::parse($task->date_fin)->isPast())
                                    <span class="inline-block ml-1 text-red-600 font-semibold">En retard</span>
                                @endif
                            </div>

                                <div class="mb-3">
                                    <div class="flex justify-between text-[10px] text-gray-400 mb-1">
                                        <span>Progression</span>
                                        <span>{{ $task->progression }}%</span>
                                    </div>
                                    <div class="w-full bg-gray-100 rounded-full h-1.5">
                                        <div class="h-1.5 rounded-full {{ $task->progression == 100 ? 'bg-emerald-500' : 'bg-sky-500' }}" style="width: {{ $task->progression }}%"></div>
                                    </div>
                                </div>

                            <div class="flex flex-wrap gap-1 mb-3">
                                @foreach($task->users->take(3) as $user)
                                    <span class="text-[10px] bg-gray-100 text-gray-600 px-2 py-0.5 rounded-md">{{ $user->name }}</span>
                                @endforeach
                                @if($task->users->count() > 3)
                                    <span class="text-[10px] text-gray-400">+{{ $task->users->count() - 3 }}</span>
                                @endif
                            </div>

                            <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                                <a href="{{ route('tasks.show', $task) }}" class="text-xs text-sky-600 hover:underline">
                                    Commentaires
                                </a>
                                <a href="{{ route('tasks.participants', $task) }}" class="text-xs text-sky-600 hover:underline">
                                    Participants
                                </a>
                                @if($task->creator_id === auth()->id())
                                    <div class="flex gap-1">
                                        <a href="{{ route('tasks.edit', $task->id) }}" class="text-xs text-sky-600 hover:bg-sky-50 px-2 py-1 rounded">Modifier</a>
                                        <form action="{{ route('tasks.destroy', $task->id) }}" method="POST">
                                            @csrf @method('DELETE')
                                            <button class="text-xs text-red-500 hover:bg-red-50 px-2 py-1 rounded">Suppr.</button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
    @elseif($currentView === 'list')
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 text-gray-500">
                                <tr>
                                    <th class="text-left font-medium px-5 py-3">Tâche</th>
                                    <th class="text-left font-medium px-5 py-3">Projet</th>
                                    <th class="text-left font-medium px-5 py-3">Statut</th>
                                    <th class="text-left font-medium px-5 py-3">Priorité</th>
                                    <th class="text-left font-medium px-5 py-3">Échéance</th>
                                    <th class="text-right font-medium px-5 py-3">Progression</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($tasks as $task)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-5 py-4">
                                            <a href="{{ route('tasks.show', $task) }}" class="font-medium text-gray-800 hover:text-sky-600">{{ $task->nom }}</a>
                                        </td>
                                        <td class="px-5 py-4 text-gray-500">{{ $task->project?->name ?: '—' }}</td>
                                        <td class="px-5 py-4"><span class="text-xs px-2 py-1 rounded-full {{ $statusStyles[$task->statut] }}">{{ $task->statut }}</span></td>
                                        <td class="px-5 py-4 text-gray-600">{{ $task->priorite ?: 'Normale' }}</td>
                                        <td class="px-5 py-4 text-gray-600">{{ \Carbon\Carbon::parse($task->date_fin)->format('d/m/Y') }}</td>
                                        <td class="px-5 py-4 text-right font-medium text-gray-700">{{ $task->progression }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-5 py-10 text-center text-gray-400">Aucune tâche trouvée.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @else
                @php
                    $calendarMonth = request('month')
                        ? \Carbon\Carbon::createFromFormat('Y-m', request('month'))->startOfMonth()
                        : now()->startOfMonth();
                    $calendarStart = $calendarMonth->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
                    $calendarEnd = $calendarMonth->copy()->endOfMonth()->endOfWeek(\Carbon\Carbon::SUNDAY);
                @endphp
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="grid grid-cols-7 bg-gray-50 border-b border-gray-200">
                        @foreach(['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $dayName)
                            <div class="px-2 py-3 text-center text-xs font-semibold text-gray-500">{{ $dayName }}</div>
                        @endforeach
                    </div>
                    <div class="grid grid-cols-7">
                        @for($day = $calendarStart->copy(); $day->lte($calendarEnd); $day->addDay())
                            @php
                                $dayTasks = $tasks->filter(fn ($task) => \Carbon\Carbon::parse($task->date_fin)->isSameDay($day));
                                $isCurrentMonth = $day->month === $calendarMonth->month;
                            @endphp
                            <div class="min-h-28 border-r border-b border-gray-100 p-2 {{ $isCurrentMonth ? 'bg-white' : 'bg-gray-50 text-gray-400' }}">
                                <div class="flex justify-between items-center mb-2">
                                    <span class="text-xs font-medium {{ $day->isToday() ? 'w-6 h-6 rounded-full bg-sky-500 text-white flex items-center justify-center' : '' }}">{{ $day->day }}</span>
                                </div>
                                <div class="space-y-1">
                                    @foreach($dayTasks->take(3) as $task)
                                        <a href="{{ route('tasks.show', $task) }}"
                                           class="block text-[11px] truncate px-2 py-1 rounded {{ $task->statut === 'Terminée' ? 'bg-emerald-100 text-emerald-700' : ($task->statut === 'En cours' ? 'bg-sky-100 text-sky-700' : 'bg-gray-100 text-gray-700') }}"
                                           title="{{ $task->nom }}">{{ $task->nom }}</a>
                                    @endforeach
                                    @if($dayTasks->count() > 3)
                                        <div class="text-[11px] text-gray-400">+{{ $dayTasks->count() - 3 }} autre(s)</div>
                                    @endif
                                </div>
                            </div>
                        @endfor
                    </div>
                </div>
                @endif
    </div>
</div>

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.2/Sortable.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    async function updateStatus(taskId, statut, cardEl, previousColumn) {
        try {
            const res = await fetch(`/tasks/${taskId}/status`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ statut }),
            });
            if (!res.ok) throw new Error('Échec de la mise à jour');
            updateColumnCounts();
        } catch (e) {
            alert("Impossible de changer le statut, réessaie.");
            if (previousColumn) previousColumn.appendChild(cardEl); // rollback visuel
            updateColumnCounts();
        }
    }

    function updateColumnCounts() {
        document.querySelectorAll('.kanban-column').forEach(col => {
            const count = col.querySelectorAll('.task-card').length;
            col.previousElementSibling?.querySelector('.col-count')?.replaceChildren(document.createTextNode(count));
        });
    }

    // Drag & drop entre colonnes
    document.querySelectorAll('.kanban-column').forEach(column => {
        new Sortable(column, {
            group: 'tasks',
            animation: 150,
            ghostClass: 'opacity-40',
            onEnd: function (evt) {
                const card = evt.item;
                const newColumn = evt.to;
                const oldColumn = evt.from;
                const newStatus = newColumn.dataset.status;
                const taskId = card.dataset.taskId;

                if (newColumn !== oldColumn) {
                    // met à jour aussi le select affiché sur la card
                    const select = card.querySelector('.status-select');
                    if (select) select.value = newStatus;
                    updateStatus(taskId, newStatus, card, oldColumn);
                }
            }
        });
    });

    // Fallback via le select (mobile / accessibilité)
    document.querySelectorAll('.status-select').forEach(select => {
        select.addEventListener('change', function () {
            const taskId = this.dataset.taskId;
            const newStatus = this.value;
            const card = this.closest('.task-card');
            const oldColumn = card.closest('.kanban-column');
            const newColumn = document.querySelector(`.kanban-column[data-status="${newStatus}"]`);

            if (newColumn && newColumn !== oldColumn) {
                newColumn.appendChild(card);
                updateStatus(taskId, newStatus, card, oldColumn);
            }
        });
    });

    // Auto-masquer le message flash
    const flash = document.getElementById('flash-msg');
    if (flash) setTimeout(() => flash.remove(), 4000);
});
</script>
@endpush
@endsection