<x-layouts.app title="Utilisateurs">

<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-xl font-bold text-gray-900">Utilisateurs</h1>
        <p class="text-sm text-gray-500 mt-0.5">Gérez les comptes et les accès.</p>
    </div>
    <a href="{{ route('users.create') }}" class="btn-primary btn-sm gap-1.5">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
        </svg>
        Nouvel utilisateur
    </a>
</div>

<div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-gray-100 bg-gray-50">
                <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Utilisateur</th>
                <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider hidden sm:table-cell">Rôle</th>
                <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider hidden md:table-cell">Profil lié</th>
                <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Statut</th>
                <th class="text-right px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($users as $user)
                @php
                    $role     = $user->roles->first()?->name ?? 'none';
                    $roleColor = match($role) {
                        'admin'   => 'bg-purple-100 text-purple-700',
                        'teacher' => 'bg-blue-100 text-blue-700',
                        'staff'   => 'bg-teal-100 text-teal-700',
                        default   => 'bg-gray-100 text-gray-500',
                    };
                    $roleLabel = match($role) {
                        'admin'   => 'Admin',
                        'teacher' => 'Professeur',
                        'staff'   => 'Staff',
                        default   => '—',
                    };
                @endphp
                <tr class="hover:bg-gray-50 transition-colors {{ $user->id === auth()->id() ? 'bg-blue-50/30' : '' }}">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold flex-shrink-0
                                         {{ $user->is_active ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-400' }}">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900">
                                    {{ $user->name }}
                                    @if($user->id === auth()->id())
                                        <span class="text-[10px] font-normal text-blue-500 ml-1">(vous)</span>
                                    @endif
                                </p>
                                <p class="text-xs text-gray-400">{{ $user->email }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 hidden sm:table-cell">
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $roleColor }}">{{ $roleLabel }}</span>
                    </td>
                    <td class="px-4 py-3 hidden md:table-cell text-sm text-gray-600">
                        @if($user->teacher)
                            <a href="{{ route('teachers.show', $user->teacher) }}" class="flex items-center gap-1.5 hover:text-blue-600 transition-colors">
                                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                {{ $user->teacher->full_name }}
                            </a>
                        @else
                            <span class="text-gray-300">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <form method="POST" action="{{ route('users.toggle', $user) }}" class="inline">
                            @csrf @method('PATCH')
                            <button type="submit"
                                    class="text-xs font-semibold px-2.5 py-1 rounded-full transition-colors
                                           {{ $user->is_active
                                              ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200'
                                              : 'bg-gray-100 text-gray-400 hover:bg-gray-200' }}"
                                    @if($user->id === auth()->id()) disabled title="Impossible de vous désactiver" @endif>
                                {{ $user->is_active ? 'Actif' : 'Inactif' }}
                            </button>
                        </form>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex items-center justify-end gap-1">
                            <a href="{{ route('users.edit', $user) }}"
                               class="btn-ghost btn-xs text-gray-500 hover:text-blue-600">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </a>
                            @if($user->id !== auth()->id())
                                <form method="POST" action="{{ route('users.destroy', $user) }}"
                                      onsubmit="return confirm('Supprimer «{{ $user->name }}» ?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-ghost btn-xs text-gray-400 hover:text-red-500">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-4 py-10 text-center text-gray-400 italic">
                        Aucun utilisateur.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($users->hasPages())
    <div class="mt-4">{{ $users->links() }}</div>
@endif

</x-layouts.app>
