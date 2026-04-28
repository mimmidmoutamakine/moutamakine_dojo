<x-layouts.app title="Timeline — {{ $student->full_name }}">
<div class="max-w-2xl mx-auto space-y-5">

    @php
        $grads = ['linear-gradient(135deg,#3b82f6,#2563eb)','linear-gradient(135deg,#8b5cf6,#7c3aed)','linear-gradient(135deg,#10b981,#059669)','linear-gradient(135deg,#f59e0b,#d97706)','linear-gradient(135deg,#6366f1,#4f46e5)','linear-gradient(135deg,#ec4899,#db2777)'];
        $heroGrad = $grads[ord($student->full_name[0] ?? 'A') % count($grads)];
    @endphp

    {{-- Hero --}}
    <div class="card overflow-hidden">
        <div class="h-1 w-full" style="background: {{ $heroGrad }};"></div>
        <div class="p-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-white text-sm font-bold shadow-md"
                 style="background: {{ $heroGrad }};">
                {{ substr($student->full_name, 0, 1) }}
            </div>
            <div class="flex-1">
                <h1 class="text-base font-bold text-gray-900">Timeline — {{ $student->full_name }}</h1>
                <p class="text-xs text-gray-400 mt-0.5">Historique complet des activités</p>
            </div>
            <a href="{{ route('students.show', $student) }}" class="btn-secondary btn-sm">← Profil</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">

            @php
                $events = collect();

                foreach($student->statusHistories->sortByDesc('created_at') as $h) {
                    $events->push(['type' => 'status', 'date' => $h->created_at, 'data' => $h]);
                }
                foreach($student->payments->sortByDesc('created_at') as $p) {
                    $events->push(['type' => 'payment', 'date' => $p->created_at, 'data' => $p]);
                }
                foreach($student->purchases->sortByDesc('purchased_at') as $pur) {
                    $events->push(['type' => 'purchase', 'date' => $pur->purchased_at, 'data' => $pur]);
                }

                $events = $events->sortByDesc('date');
            @endphp

            @if($events->isEmpty())
                <div class="py-8 text-center">
                    <div class="empty-state-icon mx-auto mb-3">
                        <svg class="w-7 h-7 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <p class="text-sm text-gray-400">Aucun historique pour le moment.</p>
                </div>
            @else
                <div class="relative pl-8 space-y-5">
                    {{-- Vertical line --}}
                    <div class="absolute left-3 top-2 bottom-2 w-0.5 bg-gradient-to-b from-blue-200 via-emerald-200 to-gray-100 rounded-full"></div>

                    @foreach($events as $event)
                        @php
                            $d = $event['data'];
                            $type = $event['type'];
                            if ($type === 'status') {
                                $dotGrad = 'linear-gradient(135deg,#3b82f6,#2563eb)';
                                $icon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>';
                            } elseif ($type === 'payment') {
                                $dotGrad = 'linear-gradient(135deg,#10b981,#059669)';
                                $icon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/>';
                            } else {
                                $dotGrad = 'linear-gradient(135deg,#8b5cf6,#7c3aed)';
                                $icon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>';
                            }
                        @endphp
                        <div class="relative flex items-start gap-3">
                            {{-- Dot --}}
                            <div class="w-6 h-6 rounded-full flex items-center justify-center flex-shrink-0 shadow-sm -ml-8 mt-0.5"
                                 style="background: {{ $dotGrad }};">
                                <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">{!! $icon !!}</svg>
                            </div>

                            {{-- Content --}}
                            <div class="flex-1 min-w-0 bg-gray-50/60 rounded-xl px-4 py-3 border border-gray-100 hover:bg-gray-50 transition-colors">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex-1 min-w-0">
                                        @if($type === 'status')
                                            <p class="text-sm font-semibold text-gray-800">
                                                Statut mis à jour
                                                @if($d->from_status)
                                                    <span class="badge badge-{{ \App\Models\Student::statusColor($d->from_status) }} opacity-60 ml-1">{{ $d->from_status }}</span>
                                                    <span class="text-gray-400 mx-1">→</span>
                                                @endif
                                                <span class="badge badge-{{ \App\Models\Student::statusColor($d->to_status ?? $d->status) }}">{{ $d->to_status ?? $d->status }}</span>
                                            </p>
                                            @if($d->note)
                                                <p class="text-xs text-gray-500 mt-1">{{ $d->note }}</p>
                                            @endif

                                        @elseif($type === 'payment')
                                            <p class="text-sm font-semibold text-gray-800">
                                                Paiement ·
                                                <span class="text-emerald-600">{{ number_format($d->amount_due,0) }} Dh</span>
                                                <span class="badge badge-{{ \App\Models\Payment::statusColor($d->status) }} ml-1">{{ ucfirst($d->status) }}</span>
                                            </p>
                                            <p class="text-xs text-gray-400 mt-0.5">Éch. {{ $d->due_date->format('d/m/Y') }}</p>

                                        @else
                                            <p class="text-sm font-semibold text-gray-800">
                                                Achat ·
                                                <span class="text-purple-600">{{ number_format($d->total_amount,0) }} Dh</span>
                                            </p>
                                            <p class="text-xs text-gray-400 mt-0.5">{{ $d->items->count() }} article(s)</p>
                                        @endif
                                    </div>
                                    <span class="text-[10px] text-gray-400 whitespace-nowrap flex-shrink-0 mt-1">
                                        {{ $event['date']->format('d/m/Y') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
</x-layouts.app>
