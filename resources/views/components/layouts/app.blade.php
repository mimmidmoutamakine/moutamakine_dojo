<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' — ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-50 font-sans">

<div class="flex h-full" x-data="{ sidebarOpen: $persist(true).as('sidebar'), taskBar: $persist(false).as('taskBar') }">

    {{-- ── Sidebar ── --}}
    <aside
        :class="sidebarOpen ? 'w-60' : 'w-16'"
        class="hidden md:flex flex-col flex-shrink-0 transition-all duration-200 overflow-hidden h-screen sticky top-0"
        style="background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);">

        {{-- Logo / Brand --}}
        <div class="flex items-center gap-3 px-4 py-4 flex-shrink-0" style="border-bottom: 1px solid rgba(255,255,255,0.06);">
            <div class="w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0 shadow-lg"
                 style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);">
                <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </div>
            <div x-show="sidebarOpen" x-transition:enter="transition-opacity duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                <p class="font-bold text-white text-sm leading-none">Moutamakine</p>
                <p class="text-xs text-slate-500 mt-0.5">Centre de langues</p>
            </div>
        </div>

        {{-- Nav --}}
        <nav class="flex-1 px-2 py-3 space-y-0.5 overflow-y-auto scrollbar-thin">
            @php
                $isTeacher = auth()->user()->isTeacher();
                $isAdmin   = auth()->user()->isAdmin();

                $openFollowUpsCount = \App\Models\StudentFollowUp::open()->count();
                $teacherNav = [
                    ['route'=>'teacher.dashboard','icon'=>'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6','label'=>'Mon espace'],
                    ['route'=>'schedule.index','icon'=>'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z','label'=>'Planning'],
                    ['route'=>'attendance.index','icon'=>'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4','label'=>'Présences'],
                    ['route'=>'teacher.students','icon'=>'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z','label'=>'Mes étudiants'],
                    ['route'=>'follow-ups.index','icon'=>'M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9','label'=>'À suivre','badge'=>$openFollowUpsCount],
                    ['route'=>'todos.index','icon'=>'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01','label'=>'Tâches'],
                ];

                $adminNav = [
                    ['route'=>'dashboard','icon'=>'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6','label'=>'Dashboard'],
                    ['route'=>'schedule.index','icon'=>'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z','label'=>'Planning'],
                    ['route'=>'leads.index','icon'=>'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z','label'=>'Leads'],
                    ['route'=>'groups.index','icon'=>'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10','label'=>'Groupes'],
                    ['route'=>'students.index','icon'=>'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z','label'=>'Étudiants'],
                    ['route'=>'follow-ups.index','icon'=>'M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9','label'=>'À suivre','badge'=>$openFollowUpsCount],
                    ['route'=>'payments.index','icon'=>'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z','label'=>'Paiements'],
                    ['route'=>'purchases.index','icon'=>'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z','label'=>'Achats'],
                    ['route'=>'stock.index','icon'=>'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4','label'=>'Stock'],
                    ['route'=>'teachers.index','icon'=>'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z','label'=>'Profs'],
                    ['route'=>'attendance.index','icon'=>'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4','label'=>'Présences'],
                    ['route'=>'calendar.index','icon'=>'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z','label'=>'Calendrier'],
                    ['route'=>'formations.index','icon'=>'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z','label'=>'Formations'],
                    ['route'=>'hr.index','icon'=>'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z','label'=>'RH'],
                    ['route'=>'todos.index','icon'=>'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01','label'=>'Tâches'],
                ];

                $nav = $isTeacher ? $teacherNav : $adminNav;
            @endphp

            @foreach($nav as $item)
                @php $active = request()->routeIs($item['route'].'*'); @endphp
                <a href="{{ route($item['route']) }}"
                   class="nav-link {{ $active ? 'nav-link-active' : '' }}"
                   :class="!sidebarOpen && 'justify-center'">
                    <div class="relative flex-shrink-0">
                        <svg class="w-5 h-5 {{ $active ? 'text-blue-400' : 'text-slate-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                        </svg>
                        @if(!empty($item['badge']) && $item['badge'] > 0)
                            <span class="absolute -top-1 -right-1 w-3.5 h-3.5 bg-rose-500 text-white text-[8px] font-bold rounded-full flex items-center justify-center leading-none">
                                {{ $item['badge'] > 9 ? '9+' : $item['badge'] }}
                            </span>
                        @endif
                    </div>
                    <span x-show="sidebarOpen" class="truncate flex-1">{{ $item['label'] }}</span>
                    @if(!empty($item['badge']) && $item['badge'] > 0)
                        <span x-show="sidebarOpen"
                              class="ml-auto flex-shrink-0 text-[10px] font-bold bg-rose-500 text-white rounded-full px-1.5 py-0.5 leading-none">
                            {{ $item['badge'] }}
                        </span>
                    @endif
                </a>
            @endforeach

            @if($isAdmin)
                <div x-show="sidebarOpen" class="pt-3 pb-1 px-2">
                    <p class="text-[10px] font-bold uppercase tracking-widest text-slate-600">Admin</p>
                </div>
                @php $active = request()->routeIs('users.*'); @endphp
                <a href="{{ route('users.index') }}"
                   class="nav-link {{ $active ? 'nav-link-active' : '' }}"
                   :class="!sidebarOpen && 'justify-center'">
                    <svg class="w-5 h-5 flex-shrink-0 {{ $active ? 'text-blue-400' : 'text-slate-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <span x-show="sidebarOpen" class="truncate">Utilisateurs</span>
                </a>
            @endif
        </nav>

        {{-- User + Toggle --}}
        <div class="p-3 flex-shrink-0" style="border-top: 1px solid rgba(255,255,255,0.06);">
            <div x-show="sidebarOpen" class="flex items-center gap-2 mb-2 px-1">
                <div class="w-8 h-8 rounded-full flex items-center justify-center text-white font-semibold text-sm flex-shrink-0"
                     style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);">
                    {{ substr(auth()->user()->name ?? 'A', 0, 1) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-medium text-slate-200 truncate">{{ auth()->user()->name ?? 'Admin' }}</p>
                    <p class="text-xs text-slate-500 truncate">{{ auth()->user()->email ?? '' }}</p>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <form method="POST" action="{{ route('logout') }}" class="flex-1">
                    @csrf
                    <button type="submit"
                            class="w-full flex items-center gap-2 px-2 py-1.5 rounded-lg text-xs font-medium text-slate-400 hover:bg-red-500/10 hover:text-red-400 transition-all duration-150 cursor-pointer"
                            :class="sidebarOpen ? 'justify-start' : 'justify-center'">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        <span x-show="sidebarOpen">Déconnexion</span>
                    </button>
                </form>
                <button @click="sidebarOpen=!sidebarOpen"
                        class="p-1.5 rounded-lg text-slate-500 hover:text-slate-300 transition-all duration-150 flex-shrink-0 cursor-pointer"
                        style="hover: background: rgba(255,255,255,0.06);"
                        :title="sidebarOpen ? 'Réduire' : 'Agrandir'">
                    <svg class="w-4 h-4 transition-transform duration-200" :class="sidebarOpen ? '' : 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                    </svg>
                </button>
            </div>
        </div>
    </aside>

    {{-- ── Main ── --}}
    <div class="flex-1 flex flex-col min-w-0 min-h-screen">

        {{-- Top bar --}}
        <header class="h-14 bg-white/80 backdrop-blur-md border-b border-gray-100 flex items-center px-4 gap-3 flex-shrink-0 sticky top-0 z-30 shadow-sm">
            <button class="md:hidden p-2 rounded-lg text-gray-500 hover:bg-gray-100 transition-colors" @click="$dispatch('toggle-mobile-menu')">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <div class="flex-1 min-w-0">
                @isset($breadcrumb)
                    <div class="flex items-center gap-1.5 text-sm">
                        @foreach($breadcrumb as $crumb)
                            @if(!$loop->last)
                                <a href="{{ $crumb['url'] ?? '#' }}" class="text-gray-400 hover:text-gray-600 transition-colors">{{ $crumb['label'] }}</a>
                                <svg class="w-3.5 h-3.5 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            @else
                                <span class="text-gray-800 font-medium">{{ $crumb['label'] }}</span>
                            @endif
                        @endforeach
                    </div>
                @else
                    <span class="text-sm font-semibold text-gray-800">{{ $title ?? 'Dashboard' }}</span>
                @endisset
            </div>

            <div class="flex items-center gap-2">
                {{-- Notification bell --}}
                @php
                    $unreadNotifCount = auth()->user()->unreadNotifications()->count();
                    $recentNotifs     = auth()->user()->notifications()->limit(6)->latest()->get();

                    $ts = \App\Models\Todo::forUser(auth()->id())
                        ->selectRaw("
                            SUM(status = 'todo')  as t,
                            SUM(status = 'doing') as d,
                            SUM(status = 'done')  as x,
                            SUM(status != 'done' AND quadrant = 'q1') as urgent,
                            SUM(status != 'done' AND due_date IS NOT NULL AND due_date < CURDATE()) as overdue,
                            SUM(status != 'done' AND due_date = CURDATE()) as today
                        ")->first();
                    $tTodo    = (int)($ts->t      ?? 0);
                    $tDoing   = (int)($ts->d      ?? 0);
                    $tDone    = (int)($ts->x      ?? 0);
                    $tUrgent  = (int)($ts->urgent ?? 0);
                    $tOverdue = (int)($ts->overdue ?? 0);
                    $tToday   = (int)($ts->today  ?? 0);
                    $tTotal   = $tTodo + $tDoing + $tDone;
                    $tPct     = $tTotal > 0 ? round($tDone / $tTotal * 100) : 0;
                    $tArcLen  = round($tPct / 100 * 75.4, 1);
                @endphp
                <div class="relative" x-data="{ notifOpen: false }">
                    <button @click="notifOpen = !notifOpen"
                            class="p-2 rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600 transition-all relative">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        @if($unreadNotifCount > 0)
                            <span class="absolute top-1 right-1 w-4 h-4 bg-red-500 text-white text-[9px] font-bold rounded-full flex items-center justify-center leading-none">
                                {{ $unreadNotifCount > 9 ? '9+' : $unreadNotifCount }}
                            </span>
                        @endif
                    </button>

                    <div x-show="notifOpen" @click.outside="notifOpen = false" x-transition
                         class="absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-xl border border-gray-100 z-50 overflow-hidden">
                        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                            <span class="text-sm font-semibold text-gray-800">Notifications</span>
                            @if($unreadNotifCount > 0)
                                <form method="POST" action="{{ route('notifications.markRead') }}">
                                    @csrf
                                    <button class="text-xs text-indigo-600 hover:text-indigo-800 font-medium">
                                        Tout marquer lu
                                    </button>
                                </form>
                            @endif
                        </div>
                        <div class="max-h-72 overflow-y-auto divide-y divide-gray-50">
                            @forelse($recentNotifs as $notif)
                                @php $d = $notif->data; @endphp
                                <a href="{{ isset($d['session_id']) ? route('attendance.session', $d['session_id']) : '#' }}"
                                   class="flex items-start gap-3 px-4 py-3 hover:bg-gray-50 transition-colors {{ $notif->read_at ? '' : 'bg-blue-50/40' }}">
                                    <div class="w-2 h-2 rounded-full mt-1.5 flex-shrink-0 {{ $notif->read_at ? 'bg-gray-300' : 'bg-blue-500' }}"></div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-medium text-gray-800 leading-snug">{{ $d['message'] ?? '—' }}</p>
                                        <p class="text-[10px] text-gray-400 mt-0.5">{{ $notif->created_at->diffForHumans() }}</p>
                                    </div>
                                </a>
                            @empty
                                <div class="px-4 py-6 text-center text-sm text-gray-400">Aucune notification</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Task pulse toggle --}}
                <button @click="taskBar = !taskBar"
                        title="Résumé des tâches"
                        class="relative p-2 rounded-lg transition-all"
                        :class="taskBar
                            ? 'bg-slate-800 text-indigo-400 shadow-inner'
                            : 'text-gray-400 hover:bg-gray-100 hover:text-gray-600'">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/>
                    </svg>
                    @if($tUrgent > 0)
                        <span class="absolute top-1 right-1 w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
                    @endif
                </button>

                <div class="w-8 h-8 rounded-full flex items-center justify-center text-white font-semibold text-sm cursor-pointer shadow-sm"
                     style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);">
                    {{ substr(auth()->user()->name ?? 'A', 0, 1) }}
                </div>
            </div>
        </header>

        {{-- ── Task pulse bar ── --}}
        <div x-show="taskBar"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             class="flex-shrink-0 px-4 sm:px-6 py-2.5 flex items-center gap-3 sm:gap-4 overflow-x-auto border-b border-slate-700/60 scrollbar-none"
             style="background: linear-gradient(90deg, #0f172a 0%, #1e293b 100%);">

            {{-- Progress ring --}}
            <div class="flex items-center gap-2 flex-shrink-0">
                <div class="relative">
                    <svg class="w-9 h-9 -rotate-90" viewBox="0 0 32 32">
                        <circle cx="16" cy="16" r="12" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="3"/>
                        <circle cx="16" cy="16" r="12" fill="none"
                                stroke="{{ $tPct >= 100 ? '#10b981' : '#6366f1' }}"
                                stroke-width="3" stroke-linecap="round"
                                stroke-dasharray="{{ $tArcLen }} 75.4"/>
                    </svg>
                    <span class="absolute inset-0 flex items-center justify-center text-[9px] font-bold text-white">{{ $tPct }}%</span>
                </div>
                <div class="leading-none">
                    <p class="text-[9px] text-slate-500 uppercase tracking-wider">Avancement</p>
                    <p class="text-xs font-semibold text-slate-200 mt-0.5">{{ $tDone }}/{{ $tTotal }} tâche{{ $tTotal !== 1 ? 's' : '' }}</p>
                </div>
            </div>

            <div class="w-px h-8 bg-slate-700 flex-shrink-0"></div>

            {{-- Column pills --}}
            <div class="flex items-center gap-1.5 flex-shrink-0">
                <div class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-800/80">
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400 flex-shrink-0"></span>
                    <span class="text-[11px] text-slate-400 whitespace-nowrap">À faire</span>
                    <span class="text-[11px] font-bold text-white">{{ $tTodo }}</span>
                </div>
                <div class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-indigo-900/50">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 flex-shrink-0"></span>
                    <span class="text-[11px] text-indigo-300 whitespace-nowrap">En cours</span>
                    <span class="text-[11px] font-bold text-indigo-100">{{ $tDoing }}</span>
                </div>
                <div class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-emerald-900/50">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 flex-shrink-0"></span>
                    <span class="text-[11px] text-emerald-300 whitespace-nowrap">Terminé</span>
                    <span class="text-[11px] font-bold text-emerald-100">{{ $tDone }}</span>
                </div>
            </div>

            @if($tUrgent > 0 || $tOverdue > 0 || $tToday > 0)
                <div class="w-px h-8 bg-slate-700 flex-shrink-0"></div>
                <div class="flex items-center gap-1.5 flex-shrink-0">
                    @if($tUrgent > 0)
                        <div class="flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-red-950/70 border border-red-800/50">
                            <svg class="w-3 h-3 text-red-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            <span class="text-[11px] font-semibold text-red-300 whitespace-nowrap">{{ $tUrgent }} urgente{{ $tUrgent > 1 ? 's' : '' }}</span>
                        </div>
                    @endif
                    @if($tToday > 0)
                        <div class="flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-amber-950/70 border border-amber-800/50">
                            <svg class="w-3 h-3 text-amber-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="text-[11px] font-semibold text-amber-300 whitespace-nowrap">{{ $tToday }} auj.</span>
                        </div>
                    @endif
                    @if($tOverdue > 0)
                        <div class="flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-rose-950/70 border border-rose-800/50">
                            <svg class="w-3 h-3 text-rose-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                            </svg>
                            <span class="text-[11px] font-semibold text-rose-300 whitespace-nowrap">{{ $tOverdue }} en retard</span>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Thin progress track --}}
            <div class="flex-1 min-w-[60px]">
                <div class="h-1 bg-slate-700/60 rounded-full overflow-hidden">
                    <div class="h-full rounded-full transition-all duration-700"
                         style="width:{{ $tPct }}%; background: linear-gradient(90deg, #6366f1, #10b981)"></div>
                </div>
            </div>

            <a href="{{ route('todos.index') }}"
               class="flex-shrink-0 flex items-center gap-1 text-[11px] font-medium text-slate-500 hover:text-indigo-400 transition-colors whitespace-nowrap">
                Voir tout
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>

        {{-- Flash messages --}}
        @if(session('success'))
            <div x-data="{show:true}" x-show="show"
                 x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2"
                 x-init="setTimeout(()=>show=false,4000)"
                 class="mx-6 mt-4 alert-success flex justify-between">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
                <button @click="show=false" class="ml-4 opacity-50 hover:opacity-100 transition-opacity">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        @endif
        @if(session('error'))
            <div x-data="{show:true}" x-show="show"
                 x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2"
                 x-init="setTimeout(()=>show=false,5000)"
                 class="mx-6 mt-4 alert-danger flex justify-between">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button @click="show=false" class="ml-4 opacity-50 hover:opacity-100 transition-opacity">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        @endif

        {{-- Page content --}}
        <main class="flex-1 p-4 sm:p-6 max-w-screen-2xl w-full mx-auto">
            {{ $slot }}
        </main>
    </div>
</div>

{{-- Mobile sidebar overlay --}}
<div x-data="{ open: false }"
     @toggle-mobile-menu.window="open=!open"
     class="md:hidden">
    <div x-show="open" @click="open=false"
         x-transition:enter="transition-opacity duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-40"></div>
    <aside x-show="open"
           x-transition:enter="transform transition duration-200 ease-out"
           x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
           x-transition:leave="transform transition duration-150 ease-in"
           x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
           class="fixed inset-y-0 left-0 w-64 shadow-2xl z-50 overflow-y-auto"
           style="background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);">
        <div class="flex items-center gap-3 px-4 py-4" style="border-bottom: 1px solid rgba(255,255,255,0.06);">
            <div class="w-8 h-8 rounded-xl flex items-center justify-center shadow-lg"
                 style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);">
                <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </div>
            <div>
                <p class="font-bold text-white text-sm leading-none">Moutamakine</p>
                <p class="text-xs text-slate-500 mt-0.5">Centre de langues</p>
            </div>
        </div>
        <nav class="px-2 py-3 space-y-0.5">
            @foreach($nav ?? [] as $item)
                @php $active = request()->routeIs($item['route'].'*'); @endphp
                <a href="{{ route($item['route']) }}" @click="open=false"
                   class="nav-link {{ $active ? 'nav-link-active' : '' }}">
                    <svg class="w-5 h-5 flex-shrink-0 {{ $active ? 'text-blue-400' : 'text-slate-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                    </svg>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
    </aside>
</div>

</body>
</html>
