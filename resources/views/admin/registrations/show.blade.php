@php
    use App\Models\Training;
    use Illuminate\Support\Str;

    $r = $registration;
    $initials = collect(preg_split('/\s+/', trim($r->name)))->filter(fn ($w) => preg_match('/^\p{L}/u', $w))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $tel = preg_replace('/[^0-9+]/', '', $r->phone);
    $firstName = Str::before(trim($r->name), ' ');
    $s = $r->session;

    // Étapes du suivi
    $steps = ['nouveau' => 'Nouvelle', 'contacte' => 'Contacté', 'confirme' => 'Confirmée', 'paye' => 'Payée'];
    $order = array_keys($steps);
    $current = array_search($r->status, $order, true);
    $reached = fn ($key) => $current !== false && array_search($key, $order, true) <= $current;

    // Montant estimé (prix de la session, sinon de la formation)
    $unit = $s?->price ?? $r->training->price;
    $amount = $unit ? $unit * $r->participants : null;
@endphp
<x-layouts.admin :title="'Inscription de '.$r->name">
    {{-- Fil d'Ariane + navigation entre fiches --}}
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="{{ route('admin.registrations.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Toutes les inscriptions</a>
        <div class="flex items-center gap-1">
            <a @if ($newer) href="{{ route('admin.registrations.show', $newer) }}" @endif @class(['flex size-9 items-center justify-center rounded-full ring-1 ring-slate-200', 'bg-white text-slate-600 hover:text-brand-700' => $newer, 'pointer-events-none text-slate-300' => ! $newer]) title="Inscription plus récente" aria-label="Inscription plus récente">‹</a>
            <span class="px-1 text-xs text-slate-500">n° {{ $r->id }}</span>
            <a @if ($older) href="{{ route('admin.registrations.show', $older) }}" @endif @class(['flex size-9 items-center justify-center rounded-full ring-1 ring-slate-200', 'bg-white text-slate-600 hover:text-brand-700' => $older, 'pointer-events-none text-slate-300' => ! $older]) title="Inscription plus ancienne" aria-label="Inscription plus ancienne">›</a>
        </div>
    </div>

    {{-- ═══ En-tête : le participant ═══ --}}
    <section class="relative isolate overflow-hidden rounded-3xl bg-brand-950 text-white">
        <div class="bg-grid absolute inset-0 -z-10 opacity-50"></div>
        <div class="absolute -top-24 -right-16 -z-10 size-72 rounded-full bg-accent-500/30 blur-[90px]"></div>
        <div class="p-5 sm:p-7">
            <div class="flex items-start gap-4">
                <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-accent-400 to-accent-600 font-display text-xl font-semibold shadow-lg shadow-black/30 sm:size-16 sm:text-2xl">{{ $initials ?: '?' }}</span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-semibold !text-white sm:text-3xl">{{ $r->name }}</h1>
                        <x-admin.registration-status :status="$r->status" class="!bg-white" />
                    </div>
                    <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-brand-100/80">
                        <span class="flex items-center gap-1.5"><x-icon :name="$r->training->icon ?: 'academic'" class="size-4" /> {{ $r->training->title }}</span>
                        <span class="flex items-center gap-1.5"><x-icon name="users" class="size-4" /> {{ $r->participants }} participant(s)</span>
                        @if ($r->company)<span class="flex items-center gap-1.5"><x-icon name="briefcase" class="size-4" /> {{ $r->company }}</span>@endif
                        <span class="flex items-center gap-1.5" title="{{ $r->created_at->timezone('Africa/Dakar')->format('d/m/Y à H:i') }}"><x-icon name="clock" class="size-4" /> Reçue {{ $r->created_at->timezone('Africa/Dakar')->diffForHumans() }}</span>
                    </p>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-3 gap-2 sm:flex sm:flex-wrap">
                <a href="{{ $r->whatsappUrl() }}?text={{ rawurlencode('Bonjour '.$firstName.", c'est Eden Performances. Merci pour votre inscription à la formation « ".$r->training->title.' ».') }}" target="_blank" rel="noopener" class="btn-whatsapp !px-3 sm:!px-6"><x-icon name="whatsapp" /> <span>WhatsApp</span></a>
                <a href="tel:{{ $tel }}" class="btn bg-white !px-3 text-brand-950 hover:bg-brand-50 sm:!px-6"><x-icon name="phone" /> <span>Appeler</span></a>
                @if ($r->email)
                    <a href="mailto:{{ $r->email }}?subject={{ rawurlencode('Votre inscription — '.$r->training->title) }}" class="btn border border-white/25 !px-3 text-white hover:bg-white/10 sm:!px-6"><x-icon name="mail" /> <span>E-mail</span></a>
                @else
                    <span class="btn cursor-not-allowed border border-dashed border-white/20 !px-3 text-white/40 sm:!px-6" title="Pas d'e-mail fourni"><x-icon name="mail" /> <span>E-mail</span></span>
                @endif
            </div>
        </div>

        {{-- Étapes du suivi : cliquer pour changer le statut --}}
        @can('inscriptions-traiter')
        <form method="POST" action="{{ route('admin.registrations.status', $r) }}" class="border-t border-white/10 bg-black/15 px-5 py-4 sm:px-7">
            @csrf
            @method('PATCH')
            <p class="mb-3 text-xs font-semibold tracking-wider text-brand-100/60 uppercase">Suivi — cliquez sur une étape pour l'enregistrer</p>
            <div class="flex flex-col gap-2 lg:flex-row lg:items-center">
                <ol class="grid flex-1 grid-cols-4 gap-2">
                    @foreach ($steps as $key => $label)
                        @php $done = $reached($key); $isCurrent = $r->status === $key; @endphp
                        <li>
                            <button type="submit" name="status" value="{{ $key }}" @disabled($isCurrent)
                                    @class(['flex w-full flex-col items-center gap-1 rounded-xl px-1.5 py-2.5 text-center text-xs leading-tight font-medium transition sm:flex-row sm:gap-2 sm:px-3 sm:text-left sm:text-sm',
                                        'bg-white text-brand-950 shadow-lg' => $isCurrent,
                                        'bg-white/15 text-white hover:bg-white/25' => $done && ! $isCurrent,
                                        'bg-white/5 text-white/60 ring-1 ring-white/10 hover:bg-white/10 hover:text-white' => ! $done])>
                                <span @class(['flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-bold', 'bg-accent-500 text-white' => $isCurrent, 'bg-white/25' => $done && ! $isCurrent, 'ring-1 ring-white/25' => ! $done])>
                                    @if ($done && ! $isCurrent)<x-icon name="check" class="size-3.5" />@else{{ $loop->iteration }}@endif
                                </span>
                                <span>{{ $label }}</span>
                            </button>
                        </li>
                    @endforeach
                </ol>
                <span class="hidden text-white/30 lg:block">·</span>
                <div class="grid grid-cols-2 gap-2 lg:w-80 [&>button]:whitespace-nowrap">
                    <button type="submit" name="status" value="attente" @disabled($r->status === 'attente')
                            @class(['flex items-center justify-center gap-1.5 rounded-xl px-3 py-2.5 text-sm font-semibold transition', 'bg-amber-400 text-amber-950 shadow-lg' => $r->status === 'attente', 'bg-white/5 text-amber-300 ring-1 ring-amber-300/30 hover:bg-amber-400/20' => $r->status !== 'attente'])>
                        <x-icon name="clock" class="size-4" /> Liste d'attente
                    </button>
                    <button type="submit" name="status" value="annule" @disabled($r->status === 'annule')
                            @class(['flex items-center justify-center gap-1.5 rounded-xl px-3 py-2.5 text-sm font-semibold transition', 'bg-slate-200 text-slate-800 shadow-lg' => $r->status === 'annule', 'bg-white/5 text-white/60 ring-1 ring-white/10 hover:bg-white/10' => $r->status !== 'annule'])>
                        <x-icon name="x" class="size-4" /> Annulée
                    </button>
                </div>
            </div>
        </form>
        @endcan
    </section>

    {{-- Sur téléphone, les deux colonnes se fondent et l'ordre est réglé par order-* --}}
    <div class="mt-6 flex flex-col gap-6 lg:grid lg:grid-cols-[1fr_22rem] lg:items-start">
        <div class="min-w-0 space-y-6 max-lg:contents">
            {{-- ═══ Session et places ═══ --}}
            <x-admin.section class="max-lg:order-2" title="Session et places" icon="calendar" :intro="$r->training->title">
                @if ($s)
                    @php $taken = min($s->seats, $s->takenSeats()); @endphp
                    <div class="flex flex-col gap-4 rounded-2xl bg-slate-50 p-4 sm:flex-row sm:items-center">
                        <span class="flex w-16 shrink-0 flex-col items-center rounded-2xl py-2 {{ $s->isPast() ? 'bg-slate-300 text-slate-700' : 'bg-brand-950 text-white' }}">
                            <span class="font-display text-2xl leading-none font-semibold">{{ $s->starts_on->format('d') }}</span>
                            <span class="mt-1 text-[10px] uppercase">{{ $s->starts_on->translatedFormat('M Y') }}</span>
                        </span>
                        <div class="min-w-0 flex-1 text-sm">
                            <p class="font-semibold text-ink">{{ ucfirst($s->datesLabel()) }} @if ($s->isPast())<span class="text-xs font-normal text-slate-500">(passée)</span>@endif</p>
                            <p class="text-slate-600">{{ $s->schedule ? $s->schedule.' · ' : '' }}{{ $s->formatLabel() }}{{ $s->location ? ' · '.$s->location : '' }}</p>
                            <div class="mt-2 flex items-center gap-2">
                                <span class="h-1.5 w-32 overflow-hidden rounded-full bg-slate-200"><span class="block h-full rounded-full {{ $taken >= $s->seats ? 'bg-accent-500' : 'bg-brand-600' }}" style="width: {{ $s->seats ? round(100 * $taken / $s->seats) : 0 }}%"></span></span>
                                <span class="text-xs text-slate-500">{{ $taken }} / {{ $s->seats }} places prises</span>
                            </div>
                        </div>
                        <a href="{{ route('admin.registrations.index', ['session' => $s->id]) }}" class="btn-outline !py-2 text-sm">Tous les inscrits</a>
                    </div>
                @else
                    <div class="flex items-start gap-3 rounded-2xl border border-dashed border-amber-300 bg-amber-50/60 p-4 text-sm text-amber-900">
                        <x-icon name="calendar" class="mt-0.5 size-5 shrink-0" />
                        <p><strong>Pas encore de date.</strong> Cette personne est intéressée par une prochaine session : choisissez-la ci-dessous dès qu'elle est programmée.</p>
                    </div>
                @endif

                @can('inscriptions-traiter')
                <form method="POST" action="{{ route('admin.registrations.update', $r) }}" class="space-y-4" data-once>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ $r->status }}">
                    <div class="grid grid-cols-[1fr_7rem] gap-3">
                        <label class="block"><span class="field-label">Session</span>
                            <select name="training_session_id" class="field">
                                <option value="">Sans date (à programmer)</option>
                                @foreach ($r->training->sessions as $opt)
                                    <option value="{{ $opt->id }}" @selected((string) old('training_session_id', $r->training_session_id) === (string) $opt->id)>{{ ucfirst($opt->datesLabel()) }}{{ $opt->isPast() ? ' (passée)' : '' }}</option>
                                @endforeach
                            </select></label>
                        <label class="block"><span class="field-label">Participants</span>
                            <input type="number" name="participants" min="1" max="50" inputmode="numeric" class="field text-center" value="{{ old('participants', $r->participants) }}"></label>
                    </div>
                    @error('training_session_id') <p class="field-error">{{ $message }}</p> @enderror
                    @error('participants') <p class="field-error">{{ $message }}</p> @enderror
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-sm text-slate-600">
                            @if ($amount)
                                Montant estimé : <strong class="text-ink">{{ Training::money($amount) }}</strong>
                                @if ($r->participants > 1)<span class="text-xs text-slate-500">({{ $r->participants }} × {{ Training::money($unit) }})</span>@endif
                            @else
                                Prix : <strong class="text-ink">sur devis</strong>
                            @endif
                        </p>
                        <button type="submit" class="btn-primary !py-2.5">Enregistrer</button>
                    </div>
                </form>
                @endcan
            </x-admin.section>

            {{-- ═══ Son profil ═══ --}}
            @if ($r->level || $r->message)
                <x-admin.section class="max-lg:order-3" title="Son profil" icon="academic" accent>
                    @if ($r->level)
                        <div class="inline-flex items-center gap-2 rounded-2xl bg-slate-50 px-4 py-3">
                            <span class="text-xs text-slate-500">Niveau déclaré</span>
                            <span class="font-semibold text-ink">{{ Training::LEVELS[$r->level] ?? $r->level }}</span>
                        </div>
                    @endif
                    @if ($r->message)
                        <figure class="rounded-2xl border-l-4 border-accent-500 bg-accent-50/40 py-4 pr-4 pl-5">
                            <figcaption class="mb-1 text-xs font-semibold tracking-wider text-accent-700 uppercase">Son message</figcaption>
                            <blockquote class="leading-relaxed whitespace-pre-line text-slate-800">{{ $r->message }}</blockquote>
                        </figure>
                    @endif
                </x-admin.section>
            @endif

            @can('inscriptions-traiter')<div class="max-lg:order-5"><x-admin.follow-up.messages :record="$r" :subject="'Votre inscription — '.$r->training->title" /></div>@endcan

            <div class="max-lg:order-6"><x-admin.follow-up.timeline :record="$r" received="Inscription reçue via le site" /></div>
        </div>

        {{-- ═══ Colonne latérale ═══ --}}
        <div class="min-w-0 space-y-6 max-lg:contents">
            @can('inscriptions-traiter')<div class="max-lg:order-1"><x-admin.follow-up.reminder :record="$r" /></div>@endcan

            <x-admin.registration-payment class="max-lg:order-2" :registration="$r" />

            @if (\App\Support\Certificates::eligible($r))
                <x-admin.certificate class="max-lg:order-3" :registration="$r" />
            @endif

            @if (in_array($r->status, ['confirme', 'paye'], true) || $r->review_requested_at || $r->review)
                <x-admin.review-request class="max-lg:order-3" :record="$r" />
            @endif

            <x-admin.section class="max-lg:order-4" title="Coordonnées" icon="users">
                <ul class="-my-2 divide-y divide-slate-100 text-sm">
                    @foreach (array_filter([
                        ['phone', 'Téléphone / WhatsApp', $r->phone, 'tel:'.$tel],
                        $r->email ? ['mail', 'E-mail', $r->email, 'mailto:'.$r->email] : null,
                        $r->company ? ['briefcase', 'Entreprise', $r->company, null] : null,
                    ]) as [$icon, $label, $value, $href])
                        <li class="flex items-center gap-3 py-2.5">
                            <x-icon :name="$icon" class="size-4 shrink-0 text-slate-400" />
                            <span class="min-w-0 flex-1">
                                <span class="block text-xs text-slate-500">{{ $label }}</span>
                                @if ($href)<a href="{{ $href }}" class="block font-medium break-all text-ink hover:text-brand-700">{{ $value }}</a>@else<span class="block font-medium text-ink">{{ $value }}</span>@endif
                            </span>
                            <button type="button" data-copy="{{ $value }}" class="flex size-8 shrink-0 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-brand-700" title="Copier" aria-label="Copier {{ mb_strtolower($label) }}"><x-icon name="clipboard" class="size-4" /></button>
                        </li>
                    @endforeach
                    <x-admin.origin :record="$r" />
                </ul>
            </x-admin.section>

            @if ($sameContact->isNotEmpty())
                <x-admin.section class="max-lg:order-7" title="Déjà inscrit" icon="refresh" accent :intro="$sameContact->count().' autre(s) inscription(s) avec ce numéro'">
                    <ul class="-my-1 space-y-1">
                        @foreach ($sameContact as $other)
                            <li>
                                <a href="{{ route('admin.registrations.show', $other) }}" class="flex items-center justify-between gap-3 rounded-xl px-2 py-2 text-sm hover:bg-slate-50">
                                    <span class="min-w-0">
                                        <span class="block truncate font-medium text-ink">{{ $other->training?->title }}</span>
                                        <span class="block text-xs text-slate-500">{{ $other->created_at->timezone('Africa/Dakar')->translatedFormat('j M Y') }}</span>
                                    </span>
                                    <x-admin.registration-status :status="$other->status" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </x-admin.section>
            @endif

            @can('formations-voir')
            <a href="{{ route('admin.trainings.edit', $r->training) }}" class="card card-hover flex items-center gap-3 p-4 max-lg:order-8">
                <span class="icon-tile-accent !size-10 !rounded-xl"><x-icon :name="$r->training->icon ?: 'academic'" class="size-5" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block text-xs text-slate-500">Formation</span>
                    <span class="block truncate text-sm font-semibold text-ink">{{ $r->training->title }}</span>
                </span>
                <x-icon name="arrow-right" class="size-4 text-slate-400" />
            </a>
            @endcan

            @can('inscriptions-supprimer')
            <div class="flex flex-col gap-3 rounded-3xl border border-red-100 bg-red-50/40 p-5 max-lg:order-9">
                <p class="text-sm text-red-700/80">Une inscription abandonnée n'a pas besoin d'être supprimée : passez-la en « Annulée » (la place est libérée).</p>
                <x-admin.delete-button :action="route('admin.registrations.destroy', $r)" label="Supprimer l'inscription" confirm="Supprimer définitivement cette inscription et son historique ?" />
            </div>
            @endcan
        </div>
    </div>
</x-layouts.admin>
