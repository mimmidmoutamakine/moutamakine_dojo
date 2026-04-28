<x-layouts.app title="{{ $hr->full_name }}">
<div class="space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">{{ $hr->full_name }}</h1>
            <p class="page-subtitle">{{ $hr->role_title ?? 'RH' }} @if($hr->contract_type) · {{ $hr->contract_type }} @endif</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('hr.edit', $hr) }}" class="btn-secondary btn-sm">Modifier</a>
            <a href="{{ route('hr.index') }}" class="btn-secondary btn-sm">← Retour</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-sm">Informations personnelles</h3></div>
            <div class="card-body space-y-2 text-sm">
                @foreach([['Téléphone',$hr->phone],['Email',$hr->email],['CIN',$hr->cin],['CNSS',$hr->cnss],['RIB',$hr->rib],['Adresse',$hr->address]] as [$label,$val])
                    @if($val)
                        <div class="flex justify-between"><span class="text-gray-500">{{ $label }}</span><span>{{ $val }}</span></div>
                    @endif
                @endforeach
                @if($hr->birth_date)
                    <div class="flex justify-between"><span class="text-gray-500">Né le</span><span>{{ $hr->birth_date->format('d/m/Y') }}</span></div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="font-semibold text-sm">Informations contractuelles</h3></div>
            <div class="card-body space-y-2 text-sm">
                @if($hr->hire_date)
                    <div class="flex justify-between"><span class="text-gray-500">Embauché le</span><span>{{ $hr->hire_date->format('d/m/Y') }}</span></div>
                @endif
                @if($hr->contract_end)
                    <div class="flex justify-between">
                        <span class="text-gray-500">Fin contrat</span>
                        <span class="{{ $hr->contract_end->isPast() ? 'text-red-600 font-semibold' : '' }}">{{ $hr->contract_end->format('d/m/Y') }}</span>
                    </div>
                @endif
                @if($hr->base_salary)
                    <div class="flex justify-between"><span class="text-gray-500">Salaire base</span><span class="font-semibold">{{ number_format($hr->base_salary,0) }} Dh</span></div>
                @endif
                @if($hr->notes)
                    <div class="pt-2 border-t"><p class="text-xs text-gray-500">{{ $hr->notes }}</p></div>
                @endif
            </div>
        </div>
    </div>

    {{-- Documents --}}
    <div class="card">
        <div class="card-header">
            <h3 class="font-semibold text-sm">Documents ({{ $hr->documents->count() }})</h3>
            <button type="button" class="btn-secondary btn-xs" onclick="document.getElementById('doc-form').classList.toggle('hidden')">+ Ajouter</button>
        </div>

        <form id="doc-form" method="POST" action="{{ route('hr.documents.store', $hr) }}" enctype="multipart/form-data" class="hidden px-5 py-4 border-b border-gray-100 bg-gray-50">
            @csrf
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="form-label text-xs">Titre</label>
                    <input type="text" name="title" class="form-input" required>
                </div>
                <div>
                    <label class="form-label text-xs">Type</label>
                    <input type="text" name="type" class="form-input" placeholder="Contrat, CIN, Diplôme…">
                </div>
                <div>
                    <label class="form-label text-xs">Expire le</label>
                    <input type="date" name="expires_at" class="form-input">
                </div>
                <div class="col-span-2">
                    <label class="form-label text-xs">Fichier</label>
                    <input type="file" name="file" class="form-input">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn-primary btn-sm">Enregistrer</button>
                </div>
            </div>
        </form>

        <div class="divide-y divide-gray-50">
            @forelse($hr->documents as $doc)
                <div class="px-5 py-3 flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium">{{ $doc->title }}</p>
                        <p class="text-xs text-gray-400">{{ $doc->type ?? '' }} @if($doc->expires_at) · Expire {{ $doc->expires_at->format('d/m/Y') }} @endif</p>
                    </div>
                    <div class="flex gap-2">
                        @if($doc->file_path)
                            <a href="{{ Storage::url($doc->file_path) }}" target="_blank" class="btn-ghost btn-xs">Télécharger</a>
                        @endif
                        <form method="POST" action="{{ route('hr.documents.delete', $doc) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-danger btn-xs" onclick="return confirm('Supprimer ?')">✕</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="px-5 py-8 text-center text-xs text-gray-400">Aucun document</div>
            @endforelse
        </div>
    </div>
</div>
</x-layouts.app>
