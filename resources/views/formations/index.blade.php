<x-layouts.app title="Formations">
<div class="space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">Formations</h1>
            <p class="page-subtitle">Programmes d'enseignement</p>
        </div>
        <a href="{{ route('formations.create') }}" class="btn-primary btn-sm">+ Nouvelle formation</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($formations as $formation)
            <div class="card hover:shadow-md transition-shadow">
                <div class="p-4">
                    <div class="flex items-start justify-between mb-2">
                        <div>
                            <h3 class="font-semibold text-gray-900">{{ $formation->name }}</h3>
                            <p class="text-xs text-gray-400">{{ $formation->language }} {{ $formation->level }}</p>
                        </div>
                        @if($formation->is_active)
                            <span class="badge-green">Actif</span>
                        @else
                            <span class="badge-gray">Inactif</span>
                        @endif
                    </div>
                    @if($formation->description)
                        <p class="text-xs text-gray-500 mb-3">{{ Str::limit($formation->description, 80) }}</p>
                    @endif
                    <div class="flex justify-between text-xs text-gray-500 mb-3">
                        @if($formation->duration_weeks)
                            <span>{{ $formation->duration_weeks }} semaines</span>
                        @endif
                        @if($formation->reference_price)
                            <span class="font-semibold">{{ number_format($formation->reference_price,0) }} Dh</span>
                        @endif
                        <span>{{ $formation->groups_count }} groupe(s)</span>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('formations.show', $formation) }}" class="btn-secondary btn-sm flex-1 justify-center text-xs">Voir</a>
                        <a href="{{ route('formations.edit', $formation) }}" class="btn-ghost btn-sm">Modifier</a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full">
                <div class="empty-state py-16">
                    <p class="text-sm text-gray-500">Aucune formation</p>
                    <a href="{{ route('formations.create') }}" class="btn-primary btn-sm mt-3">+ Créer</a>
                </div>
            </div>
        @endforelse
    </div>
</div>
</x-layouts.app>
