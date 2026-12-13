<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TaskFlow</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('scripts')
</head>
<body class="bg-gray-100">

<div class="flex min-h-screen">

    {{-- SIDEBAR --}}
    <aside class="w-64 bg-white border-r border-gray-200 flex flex-col fixed h-screen">

        <div class="flex items-center gap-2 px-6 py-5 border-b border-gray-100">
            <div class="w-8 h-8 bg-sky-500 rounded-lg flex items-center justify-center text-white font-bold text-sm">T</div>
            <span class="font-bold text-gray-800 text-lg">TaskFlow</span>
        </div>

        <nav class="flex-1 px-3 py-6 space-y-1">
            <a href="{{ route('dashboard') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition
               {{ request()->routeIs('dashboard') ? 'bg-sky-50 text-sky-600' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 13h8V3H3v10Zm10 8h8V11h-8v10ZM3 21h8v-6H3v6Zm10-10h8V3h-8v8Z" />
                </svg>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('projects.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition
               {{ request()->routeIs('projects.*') ? 'bg-sky-50 text-sky-600' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7.5A2.5 2.5 0 0 1 5.5 5H10l2 2h6.5A2.5 2.5 0 0 1 21 9.5v7a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 16.5v-9Z" />
                </svg>
                <span>Projets</span>
            </a>
            <a href="{{ route('tasks.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition
               {{ request()->routeIs('tasks.*') ? 'bg-sky-50 text-sky-600' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m9 12 2 2 4-4m6 2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <span>Tâches</span>
            </a>
            <a href="{{ route('tasks.participating') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition
               {{ request()->routeIs('tasks.participating') ? 'bg-sky-50 text-sky-600' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m8-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm6-3a3 3 0 1 1 0 6m4 7v-2a4 4 0 0 0-3-3.87" />
                </svg>
                <span>Mes participations</span>
            </a>
            <a href="{{ route('history.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition
               {{ request()->routeIs('history.*') ? 'bg-sky-50 text-sky-600' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <span>Historique</span>
            </a>
            <a href="{{ route('profile.edit') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition
               {{ request()->routeIs('profile.*') ? 'bg-sky-50 text-sky-600' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm8.5-3.5a8.5 8.5 0 0 0-.1-1.3l2-1.55-2-3.46-2.35.95a8.6 8.6 0 0 0-2.25-1.3L15.45 3h-4l-.35 2.34c-.8.3-1.55.74-2.25 1.3L6.5 5.7l-2 3.46 2 1.55a8.5 8.5 0 0 0 0 2.6l-2 1.55 2 3.46 2.35-.95c.7.56 1.45 1 2.25 1.3l.35 2.34h4l.35-2.34a8.6 8.6 0 0 0 2.25-1.3l2.35.95 2-3.46-2-1.55c.07-.42.1-.86.1-1.3Z" />
                </svg>
                <span>Profil</span>
            </a>
        </nav>

        @auth
        <div class="px-3 py-4 border-t border-gray-100">
            <section id="notifications" data-notifications-url="{{ route('notifications.unread') }}" class="mb-3 hidden rounded-xl border border-sky-100 bg-sky-50 p-3 text-xs text-slate-700" aria-live="polite">
                <h2 class="mb-2 font-semibold text-slate-800"></h2>
                <ul class="space-y-2"></ul>
            </section>
            <div class="flex items-center gap-3 px-3 py-2 mb-2">
                <div class="w-9 h-9 rounded-full bg-sky-100 text-sky-600 flex items-center justify-center font-semibold text-sm">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="overflow-hidden">
                    <div class="text-sm font-medium text-gray-800 truncate">{{ auth()->user()->name }}</div>
                    <div class="text-xs text-gray-400 truncate">{{ auth()->user()->email }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full text-left flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-gray-500 hover:bg-red-50 hover:text-red-500 transition">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6A2.25 2.25 0 0 0 5.25 5.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3-6 3 3m0 0-3 3m3-3h-9" />
                    </svg>
                    <span>Déconnexion</span>
                </button>
            </form>
        </div>
        @else
        <div class="px-3 py-4 border-t border-gray-100 space-y-1">
            <a href="{{ route('login') }}" class="block px-3 py-2 rounded-lg text-sm text-gray-600 hover:bg-gray-50">Connexion</a>
            <a href="{{ route('register') }}" class="block px-3 py-2 rounded-lg text-sm text-gray-600 hover:bg-gray-50">Inscription</a>
        </div>
        @endauth
    </aside>

    {{-- CONTENU PRINCIPAL --}}
    <main class="flex-1 ml-64">
        @yield('content')
    </main>

</div>
</body>
</html>