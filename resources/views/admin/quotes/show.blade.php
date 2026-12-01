<x-layouts.admin :title="'Demande de '.$quote->name">
    <x-slot:header>
        <div>
            <a href="{{ route('admin.quotes.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Toutes les demandes</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $quote->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $quote->poleLabel() }} · reçue le {{ $quote->created_at->timezone('Africa/Dakar')->format('d/m/Y à H:i') }} · n° {{ $quote->id }}</p>
        </div>
        <x-admin.status-badge :status="$quote->status" class="self-start !px-3.5 !py-1.5 !text-sm sm:self-center" />
    </x-slot:header>

    <div class="grid gap-6 lg:grid-cols-[1.5fr_1fr]">
        <div class="space-y-6">
            {{-- Actions rapides --}}
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <a href="{{ $quote->whatsappUrl() }}?text={{ rawurlencode('Bonjour '.\Illuminate\Support\Str::before($quote->name, ' ').", c'est Eden Performances. Merci pour votre demande concernant : ".$quote->poleLabel().'.') }}" target="_blank" rel="noopener" class="btn-whatsapp !py-3.5"><x-icon name="whatsapp" /> WhatsApp</a>
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $quote->phone) }}" class="btn-primary !py-3.5"><x-icon name="phone" /> Appeler</a>
                @if ($quote->email)
                    <a href="mailto:{{ $quote->email }}?subject={{ rawurlencode('Votre demande — Eden Performances') }}" class="btn-outline !py-3.5"><x-icon name="mail" /> E-mail</a>
                @else
                    <span class="btn border border-dashed border-slate-300 !py-3.5 text-slate-400">Pas d'e-mail</span>
                @endif
            </div>

            {{-- Coordonnées + détails --}}
            <section class="card p-5 sm:p-7">
                <h2 class="text-lg font-semibold">Informations</h2>
                <dl class="mt-4 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Téléphone / WhatsApp</dt><dd class="mt-0.5 font-medium text-ink">{{ $quote->phone }}</dd></div>
                    <div><dt class="text-slate-500">E-mail</dt><dd class="mt-0.5 font-medium break-all text-ink">{{ $quote->email ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Entreprise / structure</dt><dd class="mt-0.5 font-medium text-ink">{{ $quote->company ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Pôle</dt><dd class="mt-0.5 font-medium text-ink">{{ $quote->poleLabel() }}</dd></div>
                    @foreach ($quote->readableDetails() as $label => $value)
                        <div><dt class="text-slate-500">{{ $label }}</dt><dd class="mt-0.5 font-medium text-ink">{{ $value }}</dd></div>
                    @endforeach
                </dl>
                @if ($quote->message)
                    <div class="mt-6 border-t border-slate-100 pt-5">
                        <h3 class="text-sm text-slate-500">Message</h3>
                        <p class="mt-2 leading-relaxed whitespace-pre-line text-slate-800">{{ $quote->message }}</p>
                    </div>
                @endif
            </section>

            <details class="text-xs text-slate-500">
                <summary class="cursor-pointer">Informations techniques</summary>
                <p class="mt-2 break-all">Page d'origine : {{ $quote->source_url ?: '—' }}<br>IP : {{ $quote->ip ?: '—' }}<br>Navigateur : {{ $quote->user_agent ?: '—' }}</p>
            </details>
        </div>

        {{-- Suivi --}}
        <div class="space-y-6">
            <form method="POST" action="{{ route('admin.quotes.update', $quote) }}" class="card space-y-5 p-5 sm:p-7" data-once>
                @csrf
                @method('PATCH')
                <h2 class="text-lg font-semibold">Suivi</h2>
                <fieldset>
                    <legend class="field-label">Statut</legend>
                    <div class="grid gap-2">
                        @foreach (\App\Models\QuoteRequest::STATUSES as $key => $label)
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                                <input type="radio" name="status" value="{{ $key }}" @checked(old('status', $quote->status) === $key) class="size-4 accent-brand-700">
                                <x-admin.status-badge :status="$key" />
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div>
                    <label for="notes" class="field-label">Notes internes</label>
                    <textarea id="notes" name="notes" rows="5" class="field" placeholder="Ex. : rappelé le 02/12, attend le devis pour un site vitrine…">{{ old('notes', $quote->notes) }}</textarea>
                    <p class="mt-1.5 text-xs text-slate-500">Visibles uniquement dans le back-office.</p>
                </div>
                <button type="submit" class="btn-primary w-full !py-3.5">Enregistrer</button>
            </form>

            <div class="flex justify-end">
                <x-admin.delete-button :action="route('admin.quotes.destroy', $quote)" label="Supprimer la demande" confirm="Supprimer définitivement cette demande ?" />
            </div>
        </div>
    </div>
</x-layouts.admin>
