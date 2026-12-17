@props(['registration'])
@php
    use App\Models\Order;
    use App\Models\QuoteRequest;

    $r = $registration;
    $orders = $r->orders;
    $pending = $orders->firstWhere('status', 'en_attente');
    $paid = $orders->where('status', 'paye');
    $total = $r->totalPrice();
    $percent = (int) \App\Models\Setting::get('training_deposit_percent');
    $suggested = $pending?->amount ?? ($total ? ($percent > 0 && $percent < 100 ? (int) max(100, round($total * $percent / 100, -2)) : $total) : null);
    $canManage = auth()->user()->can('inscriptions-traiter');
    $first = \Illuminate\Support\Str::before(trim($r->name), ' ');
@endphp
<x-admin.section {{ $attributes }} id="paiement" title="Paiement" icon="banknotes" :intro="$total ? 'Tarif : '.QuoteRequest::money($total).($r->participants > 1 ? ' pour '.$r->participants.' participants' : '') : 'Formation sur devis'">
    <div class="space-y-4">
        @foreach ($paid as $order)
            <div class="flex items-start gap-3 rounded-2xl border border-green-200 bg-green-50 p-3.5 text-sm">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-white text-green-700 ring-1 ring-green-200"><x-icon name="check" class="size-4" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold text-ink">{{ $order->is_deposit ? 'Acompte reçu' : 'Payé' }} : {{ $order->amountLabel() }}</span>
                    <span class="block text-slate-600">{{ $order->methodLabel() ? 'par '.$order->methodLabel().', ' : '' }}le {{ $order->paid_at->timezone('Africa/Dakar')->translatedFormat('j M Y') }} · {{ $order->reference }}</span>
                    @if ($order->is_deposit && $order->total_amount)<span class="block text-slate-600">Reste à régler : <strong>{{ QuoteRequest::money($order->total_amount - $paid->sum('amount')) }}</strong></span>@endif
                </span>
                @if ($canManage && $order->email)
                    <form method="POST" action="{{ route('admin.orders.resend', $order) }}">@csrf<button type="submit" class="text-xs font-semibold text-brand-700 hover:underline">Renvoyer le reçu</button></form>
                @endif
            </div>
        @endforeach

        @if ($pending)
            @php
                $link = $pending->publicUrl();
                $msg = "Bonjour {$first},\n\nPour réserver votre place à la formation « {$r->training->title} », voici le lien pour régler ".($pending->is_deposit ? "l'acompte de " : '').$pending->amountLabel()." (Wave ou Orange Money) :\n{$link}\n\nMerci !";
            @endphp
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-3.5 text-sm">
                <p class="font-semibold text-amber-900">En attente : {{ $pending->amountLabel() }}{{ $pending->is_deposit ? ' (acompte)' : '' }}</p>
                <p class="mt-0.5 text-amber-900/80">Lien de paiement {{ $pending->reference }}, créé le {{ $pending->created_at->timezone('Africa/Dakar')->translatedFormat('j M') }}.@if ($pending->reminded_at) Rappel envoyé le {{ $pending->reminded_at->timezone('Africa/Dakar')->translatedFormat('j M') }}.@endif @if ($pending->expiresAt()) Annulé automatiquement le {{ $pending->expiresAt()->timezone('Africa/Dakar')->translatedFormat('j M') }} s'il n'est pas payé.@endif</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <a href="{{ $r->whatsappUrl() }}?text={{ rawurlencode($msg) }}" target="_blank" rel="noopener" class="btn-outline !bg-white !px-3 !py-2 text-xs"><x-icon name="whatsapp" class="size-4 text-[#25D366]" /> Envoyer le lien</a>
                    <button type="button" class="btn-outline !bg-white !px-3 !py-2 text-xs" data-copy="{{ $link }}"><x-icon name="clipboard" class="size-4" /> Copier le lien</button>
                    @if ($canManage)
                        <button type="button" class="btn-primary !px-3 !py-2 text-xs" data-toggle-panel="reg-paye-{{ $pending->id }}" aria-expanded="false" aria-controls="reg-paye-{{ $pending->id }}"><x-icon name="check" class="size-4" /> Paiement reçu</button>
                    @endif
                </div>
                @if ($canManage)
                    <form id="reg-paye-{{ $pending->id }}" hidden method="POST" action="{{ route('admin.orders.paid', $pending) }}" class="mt-3 grid gap-3 rounded-xl bg-white p-3">
                        @csrf
                        <label class="block"><span class="field-label">Payé par</span>
                            <select name="payment_method" class="field" required>
                                @foreach (Order::METHODS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                            </select></label>
                        <label class="block"><span class="field-label">Note <span class="font-normal text-slate-500">(facultatif)</span></span>
                            <input name="note" class="field" maxlength="500" placeholder="Ex. : n° de transaction"></label>
                        <button type="submit" class="btn-accent">Confirmer le paiement</button>
                        <p class="text-xs text-slate-500">L'inscription passe en « {{ $pending->is_deposit ? 'Confirmée' : 'Payée' }} »{{ $r->email ? ' et le reçu part par e-mail' : '' }}.</p>
                    </form>
                @endif
            </div>
        @endif

        @if ($canManage && $r->status !== 'annule')
            <form method="POST" action="{{ route('admin.registrations.payment', $r) }}" class="grid gap-2">
                @csrf
                <label class="block">
                    <span class="field-label">{{ $pending ? 'Changer le montant demandé' : ($paid->isNotEmpty() ? 'Demander un autre paiement (solde…)' : 'Montant à régler') }}</span>
                    <span class="relative block">
                        <input name="amount" inputmode="numeric" class="field !pr-20" value="{{ old('amount', $paid->isNotEmpty() && ! $pending ? ($total ? max(0, $total - $paid->sum('amount')) : '') : $suggested) }}" placeholder="Ex. : 25 000" maxlength="12">
                        <span class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-sm font-semibold text-slate-500">F CFA</span>
                    </span>
                    @error('amount') <span class="field-error block">{{ $message }}</span> @enderror
                </label>
                <button type="submit" class="btn-outline">{{ $pending ? 'Mettre à jour le lien' : 'Créer le lien de paiement' }}</button>
            </form>
        @endif
    </div>
</x-admin.section>
