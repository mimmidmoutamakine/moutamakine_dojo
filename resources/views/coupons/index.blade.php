<x-layouts.app title="Coupons">
<div class="space-y-5">
    <div class="page-header">
        <div>
            <h1 class="page-title">Coupons de réduction</h1>
        </div>
        <a href="{{ route('coupons.create') }}" class="btn-primary btn-sm">+ Nouveau coupon</a>
    </div>

    <div class="card">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Type</th>
                        <th>Valeur</th>
                        <th>Usages</th>
                        <th>Expire le</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($coupons as $coupon)
                        <tr>
                            <td><code class="font-mono text-sm bg-gray-100 px-2 py-0.5 rounded">{{ $coupon->code }}</code></td>
                            <td>
                                <span class="{{ $coupon->type === 'percentage' ? 'badge-blue' : 'badge-green' }}">
                                    {{ $coupon->type === 'percentage' ? 'Pourcentage' : 'Fixe' }}
                                </span>
                            </td>
                            <td class="text-sm font-semibold">
                                {{ $coupon->type === 'percentage' ? $coupon->value.'%' : number_format($coupon->value,0).' Dh' }}
                            </td>
                            <td class="text-xs text-gray-500">
                                {{ $coupon->used_count ?? 0 }}{{ $coupon->max_uses ? ' / '.$coupon->max_uses : '' }}
                            </td>
                            <td class="text-xs {{ $coupon->expires_at && $coupon->expires_at->isPast() ? 'text-red-500' : 'text-gray-500' }}">
                                {{ $coupon->expires_at?->format('d/m/Y') ?? 'Sans limite' }}
                            </td>
                            <td>
                                @if($coupon->is_valid)
                                    <span class="badge-green">Valide</span>
                                @else
                                    <span class="badge-red">Invalide</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex gap-1">
                                    <a href="{{ route('coupons.edit', $coupon) }}" class="btn-ghost btn-xs">Modifier</a>
                                    <form method="POST" action="{{ route('coupons.destroy', $coupon) }}" onsubmit="return confirm('Supprimer ?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-danger btn-xs">✕</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-10 text-gray-400 text-sm">Aucun coupon</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
</x-layouts.app>
