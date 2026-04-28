<x-layouts.app title="Professeurs">
<div class="space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">Professeurs</h1>
            <p class="page-subtitle">{{ $teachers->count() }} au total</p>
        </div>
        <a href="{{ route('teachers.create') }}" class="btn-primary btn-sm">+ Ajouter prof</a>
    </div>

    @if($teachers->isEmpty())
        <div class="card">
            <div class="empty-state">
                <div class="empty-state-icon">
                    <svg class="w-8 h-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </div>
                <p class="text-sm font-medium text-gray-500">Aucun professeur trouvé</p>
                <a href="{{ route('teachers.create') }}" class="btn-primary btn-sm mt-3">+ Ajouter</a>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 stagger">
            @foreach($teachers as $teacher)
                @php
                    $grads = ['linear-gradient(135deg,#3b82f6,#2563eb)','linear-gradient(135deg,#8b5cf6,#7c3aed)','linear-gradient(135deg,#10b981,#059669)','linear-gradient(135deg,#f59e0b,#d97706)','linear-gradient(135deg,#6366f1,#4f46e5)','linear-gradient(135deg,#ec4899,#db2777)'];
                    $grad  = $grads[ord($teacher->full_name[0] ?? 'A') % count($grads)];
                @endphp
                <div class="card hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200 group">
                    {{-- Accent bar --}}
                    <div class="h-1 w-full" style="background: {{ $grad }};"></div>

                    <div class="p-5">
                        <div class="flex items-start gap-4 mb-4">
                            {{-- Avatar --}}
                            <div class="w-12 h-12 rounded-2xl flex items-center justify-center text-white text-lg font-bold flex-shrink-0 shadow-md"
                                 style="background: {{ $grad }};">
                                {{ substr($teacher->full_name, 0, 1) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <a href="{{ route('teachers.show', $teacher) }}"
                                   class="font-bold text-gray-900 hover:text-blue-600 transition-colors block truncate">
                                    {{ $teacher->full_name }}
                                </a>
                                @if($teacher->specialty)
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $teacher->specialty }}</p>
                                @endif
                                @if($teacher->phone)
                                    <p class="text-xs text-gray-400 mt-0.5">{{ $teacher->phone }}</p>
                                @endif
                            </div>
                            @if($teacher->is_active)
                                <span class="badge-green flex-shrink-0">Actif</span>
                            @else
                                <span class="badge-gray flex-shrink-0">Inactif</span>
                            @endif
                        </div>

                        {{-- Stats row --}}
                        <div class="flex items-center gap-4 py-3 border-t border-b border-gray-50 mb-4">
                            <div class="text-center flex-1">
                                <p class="text-xl font-bold text-emerald-600">{{ $teacher->active_groups ?? 0 }}</p>
                                <p class="text-[10px] text-gray-400 mt-0.5">Groupes</p>
                            </div>
                            @if(isset($teacher->sessions_this_month))
                            <div class="text-center flex-1 border-l border-gray-100">
                                <p class="text-xl font-bold text-blue-600">{{ $teacher->sessions_this_month }}</p>
                                <p class="text-[10px] text-gray-400 mt-0.5">Séances/mois</p>
                            </div>
                            @endif
                        </div>

                        {{-- Actions --}}
                        <div class="flex gap-2">
                            <a href="{{ route('teachers.show', $teacher) }}" class="btn-secondary btn-sm flex-1 justify-center text-xs">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                Voir
                            </a>
                            <a href="{{ route('teachers.edit', $teacher) }}" class="btn-ghost btn-sm text-xs">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                Modifier
                            </a>
                            <a href="{{ route('teachers.salary', $teacher) }}" class="btn-ghost btn-sm text-xs text-emerald-600 hover:bg-emerald-50">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
</x-layouts.app>
