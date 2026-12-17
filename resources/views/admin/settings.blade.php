@php
    // Champs simples regroupés par thème : clé => [icône, type, aide, exemple]
    $groups = [
        'coordonnees' => ['Coordonnées', 'phone', 'Comment vos clients vous joignent. Affiché dans l’en-tête, le pied de page et la page Contact.', [
            'phone' => ['phone', 'tel', 'Tel qu’il s’affiche sur le site.', '+221 78 383 91 62'],
            'whatsapp' => ['whatsapp', 'whatsapp', 'Chiffres uniquement, indicatif 221 compris. Utilisé par tous les boutons WhatsApp du site.', '221783839162'],
            'email' => ['mail', 'email', 'Adresse visible par les visiteurs.', 'contact@edenperf.com'],
        ]],
        'adresse' => ['Adresse et horaires', 'map', 'Affichés sur la page Contact, dans le pied de page et pour Google (fiche entreprise).', [
            'address' => ['map', 'text', 'Rue, immeuble, quartier.', 'Immeuble 63F, Fass Delorme'],
            'city' => ['map', 'text', null, 'Dakar'],
            'opening_hours' => ['clock', 'text', 'Texte libre, tel qu’il s’affiche.', 'Lundi – samedi, 9 h – 19 h'],
        ]],
        'reseaux' => ['Réseaux sociaux', 'facebook', 'Liens des icônes du pied de page. Laissez vide pour masquer un réseau.', [
            'facebook' => ['facebook', 'url', null, 'https://www.facebook.com/…'],
            'instagram' => ['instagram', 'url', null, 'https://www.instagram.com/…'],
        ]],
        'paiement' => ['Paiements', 'banknotes', 'Numéros indiqués aux clients pour régler un modèle Excel ou une formation par transfert. Laissez vide : le client est prévenu que vous le contactez sur WhatsApp.', [
            'payment_wave' => ['banknotes', 'tel', 'Numéro du compte Wave qui reçoit les paiements.', '78 383 91 62'],
            'payment_orange_money' => ['banknotes', 'tel', 'Numéro Orange Money qui reçoit les paiements.', '78 383 91 62'],
            'training_deposit_percent' => ['academic', 'number', 'Part du tarif à régler pour réserver sa place (ex. 30). Vide : le participant paie la totalité.', '30'],
            'unpaid_reminder_hours' => ['bell', 'hours', 'Délai avant l’e-mail de rappel au client (et votre alerte « à relancer »). Vide : pas de rappel.', '24'],
            'unpaid_cancel_days' => ['clock', 'days', 'Délai avant l’annulation automatique d’un paiement non reçu. Vide : jamais.', '7'],
        ]],
        'devis' => ['Devis, factures et attestations', 'document', 'Valeurs proposées à chaque nouveau devis ou facture (modifiables un par un), signataire des attestations de formation et mentions légales imprimées en bas des PDF.', [
            'estimate_valid_days' => ['clock', 'validity', 'Date de validité proposée : aujourd’hui + ce nombre de jours. Vide : sans limite.', '30'],
            'invoice_due_days' => ['clock', 'validity', 'Échéance proposée : date d’envoi de la facture + ce nombre de jours. Vide : pas d’échéance.', '15'],
            'certificate_signatory' => ['users', 'text', 'Imprimé sous « Pour Eden Performances » sur les attestations.', 'La Direction'],
            'rccm' => ['shield', 'text', 'Registre du commerce, imprimé en pied de page.', 'SN DKR 2021 B 24125'],
            'ninea' => ['shield', 'text', 'Imprimé en pied de page des devis et factures.', '008722911'],
            'estimate_terms' => ['document', 'textarea', 'Acompte, modes de paiement, délais… Une condition par ligne.', ''],
            'invoice_terms' => ['document', 'textarea', 'Imprimées en bas des factures : moyens de paiement, coordonnées bancaires… Une condition par ligne.', ''],
        ]],
        'alertes' => ['Alertes e-mail', 'bell', 'Où arrivent les nouvelles demandes de devis, les inscriptions et les rappels de relance.', [
            'notification_email' => ['bell', 'email', 'Utilisez une adresse que vous consultez chaque jour.', 'contact@edenperf.com'],
        ]],
    ];
    $nav = collect($groups)->map(fn ($g) => [$g[0], $g[1]])->all()
        + ['chiffres' => ['Chiffres clés', 'chart'], 'messages' => ['Messages tout prêts', 'chat']];
    $groupErrors = fn ($keys) => collect($keys)->contains(fn ($k) => $errors->has($k) || $errors->has($k.'.*'));
    $stats = old('stats', $values['stats'] ?? []);
    $templates = old('message_templates', $values['message_templates'] ?? []);
@endphp
<x-layouts.admin title="Paramètres">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold sm:text-3xl">Paramètres du site</h1>
            <p class="mt-1 text-sm text-slate-500">Coordonnées, alertes, chiffres clés et messages. Les modifications s’affichent immédiatement sur le site.</p>
        </div>
        <a href="{{ route('home') }}" target="_blank" class="btn-outline self-start sm:self-center"><x-icon name="external" class="size-4" /> Voir le site</a>
    </x-slot:header>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="grid gap-6 lg:grid-cols-[15rem_1fr]" data-once data-dirty-form>
        @csrf
        @method('PUT')

        {{-- ═══ Sommaire ═══ --}}
        <nav class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] lg:sticky lg:top-20 lg:mx-0 lg:flex-col lg:self-start lg:overflow-visible lg:px-0" aria-label="Sections des paramètres" data-settings-nav>
            @foreach ($nav as $anchor => [$label, $icon])
                @php
                    $keys = match ($anchor) { 'chiffres' => ['stats'], 'messages' => ['message_templates'], default => array_keys($groups[$anchor][3]) };
                    $hasError = $groupErrors($keys);
                @endphp
                <a href="#{{ $anchor }}" data-nav-link="{{ $anchor }}"
                   class="flex shrink-0 items-center gap-3 rounded-xl px-4 py-2.5 text-sm font-medium text-slate-600 ring-1 ring-slate-200 transition hover:bg-white hover:text-brand-700 lg:ring-0 data-[active]:bg-white data-[active]:text-brand-800 data-[active]:shadow-sm data-[active]:ring-1 data-[active]:ring-slate-200">
                    <x-icon :name="$icon" class="size-4 text-brand-600" />
                    <span class="flex-1">{{ $label }}</span>
                    @if ($hasError)<span class="size-2 rounded-full bg-red-500" title="À corriger"></span>@endif
                </a>
            @endforeach
        </nav>

        <div class="min-w-0 space-y-6 pb-24">
            {{-- ═══ Champs simples, par thème ═══ --}}
            @foreach ($groups as $anchor => [$title, $icon, $intro, $groupFields])
                <section id="{{ $anchor }}" class="card scroll-mt-20 overflow-hidden" data-section>
                    <div class="flex items-start gap-4 border-b border-slate-100 px-5 py-4 sm:px-7 sm:py-5">
                        <span class="icon-tile !size-10 shrink-0 !rounded-xl"><x-icon :name="$icon" class="size-5" /></span>
                        <div>
                            <h2 class="text-lg font-semibold">{{ $title }}</h2>
                            <p class="text-sm text-slate-500">{{ $intro }}</p>
                        </div>
                    </div>
                    <div @class(['grid gap-5 p-5 sm:p-7', 'sm:grid-cols-2' => count($groupFields) > 1])>
                        @foreach ($groupFields as $key => [$fIcon, $type, $help, $placeholder])
                            <div @class(['sm:col-span-2' => in_array($key, ['address', 'opening_hours', 'estimate_terms', 'invoice_terms']) || (count($groupFields) === 3 && $loop->last && $anchor === 'coordonnees')])>
                                <label for="s-{{ $key }}" class="field-label">{{ $fields[$key][0] }}</label>
                                @if ($type === 'textarea')
                                    <textarea id="s-{{ $key }}" name="{{ $key }}" rows="4" class="field" maxlength="3000" @if ($help) aria-describedby="h-{{ $key }}" @endif>{{ old($key, $values[$key] ?? '') }}</textarea>
                                @else
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center text-slate-400"><x-icon :name="$fIcon" class="size-[1.1rem]" /></span>
                                    <input id="s-{{ $key }}" name="{{ $key }}" class="field !pl-11 {{ in_array($type, ['whatsapp', 'url']) ? '!pr-24' : '' }}"
                                           value="{{ old($key, $values[$key] ?? '') }}" placeholder="{{ $placeholder }}"
                                           @if ($type === 'email') type="email" autocomplete="email" @elseif ($type === 'url') type="url" @elseif ($type === 'whatsapp') inputmode="numeric" data-whatsapp-input @elseif ($type === 'tel') type="tel" @elseif ($type === 'number') type="number" inputmode="numeric" min="10" max="100" @elseif ($type === 'hours') type="number" inputmode="numeric" min="1" max="720" @elseif ($type === 'days') type="number" inputmode="numeric" min="1" max="90" @elseif ($type === 'validity') type="number" inputmode="numeric" min="1" max="365" @endif
                                           aria-invalid="{{ $errors->has($key) ? 'true' : 'false' }}" @if ($help) aria-describedby="h-{{ $key }}" @endif>
                                    @if ($type === 'whatsapp')
                                        <a href="https://wa.me/{{ old($key, $values[$key] ?? '') }}" target="_blank" rel="noopener" data-whatsapp-test class="absolute inset-y-1.5 right-1.5 flex items-center gap-1 rounded-lg bg-green-50 px-3 text-xs font-semibold text-green-700 hover:bg-green-100">Tester ↗</a>
                                    @elseif ($type === 'url')
                                        <a href="{{ old($key, $values[$key] ?? '') ?: '#' }}" target="_blank" rel="noopener" data-url-test class="absolute inset-y-1.5 right-1.5 flex items-center gap-1 rounded-lg bg-slate-100 px-3 text-xs font-semibold text-slate-600 hover:bg-slate-200">Ouvrir ↗</a>
                                    @endif
                                </div>
                                @endif
                                @if ($help)<p id="h-{{ $key }}" class="mt-1.5 text-xs text-slate-500">{{ $help }}</p>@endif
                                @error($key) <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach

            {{-- ═══ Chiffres clés ═══ --}}
            <section id="chiffres" class="card scroll-mt-20 overflow-hidden" data-section>
                <div class="flex items-start gap-4 border-b border-slate-100 px-5 py-4 sm:px-7 sm:py-5">
                    <span class="icon-tile !size-10 shrink-0 !rounded-xl"><x-icon name="chart" class="size-5" /></span>
                    <div>
                        <h2 class="text-lg font-semibold">Chiffres clés</h2>
                        <p class="text-sm text-slate-500">Les 4 chiffres affichés sous le bandeau de la page d’accueil. L’aperçu se met à jour pendant la saisie.</p>
                    </div>
                </div>
                {{-- Aperçu, comme sur le site --}}
                <div class="bg-brand-950 px-5 py-6 sm:px-7">
                    <p class="mb-3 text-[11px] font-semibold tracking-wider text-brand-100/60 uppercase">Aperçu</p>
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                        @foreach ($stats as $i => $stat)
                            <div class="text-center" data-stat-preview="{{ $i }}">
                                <span class="block font-display text-3xl font-semibold text-white"><span data-p="value">{{ $stat['value'] ?? '' }}</span><span data-p="suffix" class="text-accent-400">{{ \App\Support\Site::statSuffix($stat['suffix'] ?? '') }}</span></span>
                                <span data-p="label" class="mt-1 block text-xs text-brand-100/80">{{ $stat['label'] ?? '' }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-7">
                    @foreach ($stats as $i => $stat)
                        <fieldset class="rounded-2xl border border-slate-200 p-4" data-stat="{{ $i }}">
                            <legend class="px-1 text-xs font-semibold text-slate-500">Chiffre {{ $i + 1 }}</legend>
                            <div class="grid grid-cols-[1fr_5rem] gap-2">
                                <label class="block"><span class="field-label !text-xs">Valeur</span>
                                    <input name="stats[{{ $i }}][value]" data-stat-input="value" class="field font-semibold" value="{{ $stat['value'] ?? '' }}" placeholder="30" maxlength="10" aria-invalid="{{ $errors->has("stats.$i.value") ? 'true' : 'false' }}"></label>
                                <label class="block"><span class="field-label !text-xs">Suffixe</span>
                                    <input name="stats[{{ $i }}][suffix]" data-stat-input="suffix" class="field text-center" value="{{ $stat['suffix'] ?? '' }}" placeholder="+" maxlength="10"></label>
                            </div>
                            <label class="mt-2 block"><span class="field-label !text-xs">Libellé</span>
                                <input name="stats[{{ $i }}][label]" data-stat-input="label" class="field" value="{{ $stat['label'] ?? '' }}" placeholder="projets livrés" maxlength="60" aria-invalid="{{ $errors->has("stats.$i.label") ? 'true' : 'false' }}"></label>
                            @error("stats.$i.value") <p class="field-error">{{ $message }}</p> @enderror
                            @error("stats.$i.label") <p class="field-error">{{ $message }}</p> @enderror
                        </fieldset>
                    @endforeach
                </div>
            </section>

            {{-- ═══ Messages tout prêts ═══ --}}
            <section id="messages" class="card scroll-mt-20 overflow-hidden" data-section>
                <div class="flex items-start gap-4 border-b border-slate-100 px-5 py-4 sm:px-7 sm:py-5">
                    <span class="icon-tile !size-10 shrink-0 !rounded-xl"><x-icon name="chat" class="size-5" /></span>
                    <div>
                        <h2 class="text-lg font-semibold">Messages tout prêts</h2>
                        <p class="text-sm text-slate-500">Proposés sur chaque fiche de demande ou d’inscription, pour répondre en un clic sur WhatsApp ou par e-mail. Cliquez sur un modèle pour le modifier.</p>
                    </div>
                </div>
                <div class="p-5 sm:p-7">
                    <div class="rounded-2xl bg-brand-50/60 p-4">
                        <p class="text-sm font-medium text-ink">Mots remplacés automatiquement</p>
                        <p class="mt-0.5 text-xs text-slate-500">Placez le curseur dans un texte, puis cliquez sur un mot pour l’insérer.</p>
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach (['{prenom}' => 'Prénom du client', '{nom}' => 'Nom complet', '{structure}' => 'Son entreprise', '{sujet}' => 'Pôle ou formation', '{session}' => 'Dates de la session', '{telephone}' => 'Votre téléphone', '{adresse}' => 'Votre adresse', '{site}' => 'Adresse du site', '{signature}' => 'Eden Performances + téléphone'] as $code => $help)
                                <button type="button" data-insert-var="{{ $code }}" title="{{ $help }}" class="rounded-lg bg-white px-2.5 py-1 text-xs ring-1 ring-brand-100 transition hover:bg-brand-700 hover:text-white hover:ring-brand-700">
                                    <span class="font-semibold">{{ $help }}</span> <code class="opacity-60">{{ $code }}</code>
                                </button>
                            @endforeach
                        </div>
                    </div>
                    @error('message_templates') <p class="field-error mt-3">{{ $message }}</p> @enderror
                    @if ($errors->has('message_templates.*'))<p class="field-error mt-3">{{ $errors->first('message_templates.*') }}</p>@endif
                    <x-admin.repeater class="mt-5" name="message_templates" :items="$templates" view="admin.partials.message-template" add-label="Ajouter un modèle" compact />
                </div>
            </section>
        </div>

        {{-- ═══ Barre d'enregistrement ═══ --}}
        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom,0px))] shadow-[0_-8px_24px_-12px_rgba(6,17,49,.25)] backdrop-blur sm:px-6 lg:left-72 lg:px-8">
            <div class="mx-auto flex max-w-[1800px] items-center justify-between gap-3">
                <p class="flex items-center gap-2 text-sm text-slate-500" data-dirty-label aria-live="polite">
                    <span class="size-2 rounded-full bg-slate-300" data-dirty-dot></span>
                    <span data-dirty-text>Aucune modification</span>
                </p>
                <button type="submit" class="btn-primary !px-6 sm:!px-10">Enregistrer</button>
            </div>
        </div>
    </form>
</x-layouts.admin>
