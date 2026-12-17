@use('App\Support\Site')
@php
    $openSessions = $training->upcomingSessions->filter->acceptsRegistrations();
    $schema = [[
        '@context' => 'https://schema.org',
        '@type' => 'Course',
        'name' => $training->title,
        'description' => $training->summary,
        'provider' => ['@type' => 'Organization', 'name' => $site['company_name'], 'sameAs' => url('/')],
        'inLanguage' => 'fr',
        'offers' => $training->price ? ['@type' => 'Offer', 'price' => $training->price, 'priceCurrency' => 'XOF', 'category' => 'Paid'] : null,
        // Avis réels des participants (validés au back-office)
        'aggregateRating' => $reviewStats ? ['@type' => 'AggregateRating', 'ratingValue' => $reviewStats['avg'], 'reviewCount' => $reviewStats['count'], 'bestRating' => 5, 'worstRating' => 1] : null,
        'hasCourseInstance' => $openSessions->map(fn ($s) => array_filter([
            '@type' => 'CourseInstance',
            'courseMode' => $s->format === 'en_ligne' ? 'online' : ($s->format === 'hybride' ? 'blended' : 'onsite'),
            'startDate' => $s->starts_on->toDateString(),
            'endDate' => ($s->ends_on ?? $s->starts_on)->toDateString(),
            'location' => $s->location ?: null,
        ]))->values()->all(),
    ]];
    $selected = old('training_session_id', request('session'));
    $hasErrors = $errors->any();
@endphp
<x-layouts.site :title="$training->meta_title ?: $training->title.' — Formation à Dakar'" :description="$training->meta_description ?: $training->summary" :image="$training->coverUrl()" :schema="$schema">

    <x-page-hero eyebrow="Formation" :title="$training->title" :lead="$training->summary" :crumbs="[['label' => 'Formations', 'url' => route('trainings.index')], ['label' => \Illuminate\Support\Str::limit($training->title, 40)]]">
        <dl class="mt-9 grid max-w-2xl grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ([['clock', 'Durée', $training->duration ?: 'Selon programme'], ['chart', 'Niveau', $training->levelLabel() ?: 'Tous niveaux'], ['banknotes', 'Tarif', $training->priceLabel()], ['users', 'Format', 'Petit groupe']] as [$icon, $label, $value])
                <div class="glass rounded-2xl p-4">
                    <x-icon :name="$icon" class="size-5 text-accent-300" />
                    <dt class="mt-2 text-xs text-brand-100/70">{{ $label }}</dt>
                    <dd class="font-semibold text-white">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
            <a href="#inscription" class="btn-accent !px-7 !py-4 text-base">Je m'inscris <x-icon name="arrow-right" class="size-4" /></a>
            <a href="{{ Site::whatsapp('Bonjour, je souhaite des informations sur la formation « '.$training->title.' ».') }}" target="_blank" rel="noopener" class="btn-ghost-light !px-7 !py-4 text-base"><x-icon name="whatsapp" class="size-5 text-[#25D366]" /> Poser une question</a>
        </div>
        @if ($training->cover)
            <x-slot:aside>
                <img {{ \App\Support\Media::img($training->cover, '(min-width: 1024px) 560px, 1px', ['alt' => '']) }} class="hidden aspect-[4/3] w-full rounded-[2rem] border border-white/15 object-cover shadow-2xl lg:block">
            </x-slot:aside>
        @endif
    </x-page-hero>

    <section class="container-page grid gap-12 py-16 sm:py-20 lg:grid-cols-[1.4fr_1fr] lg:gap-16">
        <div class="space-y-12">
            @if ($training->objectives)
                <div>
                    <h2 class="text-2xl font-semibold sm:text-3xl">Ce que vous saurez faire</h2>
                    <ul class="mt-6 grid gap-3 sm:grid-cols-2">
                        @foreach ($training->objectives as $objective)
                            <li class="flex gap-3 rounded-2xl bg-slate-50 p-4"><span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-accent-500 text-white"><x-icon name="check" class="size-3.5" /></span><span class="text-slate-700">{{ $objective }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($training->description)
                <div>
                    <h2 class="text-2xl font-semibold sm:text-3xl">Programme</h2>
                    <div class="prose-eden mt-4 [&_h2]:mt-8 [&_h2]:mb-2 [&_h2]:text-xl [&_h2]:sm:text-2xl [&_h2]:text-brand-800">{!! $training->descriptionHtml() !!}</div>
                </div>
            @endif

            @if ($training->audience || $training->prerequisites)
                <div class="grid gap-5 sm:grid-cols-2">
                    @if ($training->audience)
                        <div class="card p-6"><span class="icon-tile !size-11"><x-icon name="users" class="size-5" /></span><h3 class="mt-4 text-lg font-semibold">Pour qui ?</h3><p class="mt-2 leading-relaxed">{{ $training->audience }}</p></div>
                    @endif
                    @if ($training->prerequisites)
                        <div class="card p-6"><span class="icon-tile-accent !size-11"><x-icon name="book" class="size-5" /></span><h3 class="mt-4 text-lg font-semibold">Prérequis</h3><p class="mt-2 leading-relaxed">{{ $training->prerequisites }}</p></div>
                    @endif
                </div>
            @endif
        </div>

        {{-- Sessions + inscription --}}
        <aside class="space-y-6 lg:sticky lg:top-28 lg:self-start" id="inscription">
            <form method="POST" action="{{ route('trainings.register', $training) }}" data-quote-form @if ($hasErrors) data-has-errors @endif class="card relative overflow-hidden !rounded-[1.75rem] p-6 shadow-[0_40px_80px_-40px_rgb(6_17_49/0.35)] sm:p-8" novalidate>
                <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-brand-700 via-brand-500 to-accent-500"></div>
                @csrf
                <input type="hidden" name="_ts" value="">
                <div class="hidden" aria-hidden="true"><label>Site web <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                <h2 class="text-2xl font-semibold">Inscription</h2>
                <p class="mt-1 text-sm text-slate-500">Sans paiement en ligne : nous vous recontactons pour confirmer votre place.</p>

                @if ($hasErrors)
                    <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">Merci de vérifier les champs indiqués ci-dessous.</div>
                @endif

                <fieldset class="mt-6">
                    <legend class="field-label">Session</legend>
                    <div class="space-y-2">
                        @foreach ($openSessions as $s)
                            @php $left = $s->remainingSeats(); @endphp
                            <label class="flex cursor-pointer gap-3 rounded-xl border border-slate-200 p-3.5 transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                                <input type="radio" name="training_session_id" value="{{ $s->id }}" class="mt-1 size-4 accent-brand-700" @checked((string) $selected === (string) $s->id || ($selected === null && $loop->first))>
                                <span class="flex-1 text-sm">
                                    <span class="block font-semibold text-ink">{{ ucfirst($s->datesLabel()) }}</span>
                                    <span class="block text-slate-500">{{ $s->schedule ? $s->schedule.' · ' : '' }}{{ $s->formatLabel() }}{{ $s->location ? ' · '.$s->location : '' }}</span>
                                    <span class="mt-1 flex flex-wrap gap-x-3 text-xs">
                                        <span class="font-semibold text-ink">{{ $s->priceLabel() }}</span>
                                        <span @class(['font-semibold', 'text-green-700' => $left > 3, 'text-accent-700' => $left > 0 && $left <= 3, 'text-slate-500' => $left === 0])>{{ $left === 0 ? "Complet — liste d'attente" : ($left === 1 ? '1 place restante' : $left.' places restantes') }}</span>
                                    </span>
                                </span>
                            </label>
                        @endforeach
                        <label class="flex cursor-pointer gap-3 rounded-xl border border-slate-200 p-3.5 transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                            <input type="radio" name="training_session_id" value="" class="mt-1 size-4 accent-brand-700" @checked($openSessions->isEmpty() || $selected === '')>
                            <span class="text-sm"><span class="block font-semibold text-ink">{{ $openSessions->isEmpty() ? 'Me prévenir de la prochaine session' : 'Aucune de ces dates ne me convient' }}</span><span class="block text-slate-500">Préinscription : nous vous proposons une date.</span></span>
                        </label>
                    </div>
                    @error('training_session_id') <p class="field-error">{{ $message }}</p> @enderror
                </fieldset>

                <div class="mt-5 grid gap-4">
                    <div>
                        <label for="r-name" class="field-label">Nom complet *</label>
                        <input id="r-name" name="name" class="field" required autocomplete="name" value="{{ old('name') }}" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
                        @error('name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="r-phone" class="field-label">Téléphone / WhatsApp *</label>
                        <input id="r-phone" name="phone" type="tel" inputmode="tel" class="field" required autocomplete="tel" placeholder="77 000 00 00" value="{{ old('phone') }}" aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}">
                        @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="r-email" class="field-label">E-mail <span class="font-normal text-slate-500">(pour recevoir la confirmation)</span></label>
                        <input id="r-email" name="email" type="email" class="field" autocomplete="email" value="{{ old('email') }}" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                        @error('email') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-[1fr_7rem] gap-3">
                        <div>
                            <label for="r-company" class="field-label">Entreprise</label>
                            <input id="r-company" name="company" class="field" autocomplete="organization" value="{{ old('company') }}">
                        </div>
                        <div>
                            <label for="r-participants" class="field-label">Personnes</label>
                            <input id="r-participants" name="participants" type="number" inputmode="numeric" min="1" max="50" class="field text-center" value="{{ old('participants', 1) }}" aria-invalid="{{ $errors->has('participants') ? 'true' : 'false' }}">
                        </div>
                    </div>
                    @error('participants') <p class="field-error">{{ $message }}</p> @enderror
                    <div>
                        <label for="r-level" class="field-label">Votre niveau</label>
                        <select id="r-level" name="level" class="field">
                            <option value="">Je ne sais pas</option>
                            @foreach (array_slice(\App\Models\Training::LEVELS, 1, null, true) as $value => $label)<option value="{{ $value }}" @selected(old('level') === $value)>{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label for="r-message" class="field-label">Message <span class="font-normal text-slate-500">(facultatif)</span></label>
                        <textarea id="r-message" name="message" rows="3" class="field" placeholder="Vos attentes, vos disponibilités…">{{ old('message') }}</textarea>
                    </div>
                    <label class="flex items-start gap-3 text-sm text-slate-600">
                        <input type="checkbox" name="consent" value="1" class="mt-0.5 size-4 shrink-0 rounded accent-brand-700" @checked(old('consent'))>
                        <span>J'accepte d'être recontacté(e) au sujet de mon inscription. <a href="{{ route('privacy') }}" class="text-brand-700 underline underline-offset-2">En savoir plus</a></span>
                    </label>
                    @error('consent') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn-accent mt-6 w-full !py-4 text-base"><span data-label>Envoyer mon inscription</span> <x-icon name="arrow-right" class="size-4" /></button>
                @if ($training->price || $training->sessions->contains(fn ($s) => $s->price))
                    @php $deposit = (int) ($site['training_deposit_percent'] ?? 0); @endphp
                    <p class="mt-3 flex items-start justify-center gap-2 text-center text-xs text-slate-500"><x-icon name="banknotes" class="mt-px size-4 shrink-0 text-slate-400" />Réservez votre place {{ $deposit > 0 && $deposit < 100 ? 'avec un acompte de '.$deposit.' %' : 'en réglant' }} par Wave ou Orange Money{{ \App\Support\PayTech::enabled() ? ', ou par carte' : '' }}, juste après l'inscription.</p>
                @endif
            </form>
        </aside>
    </section>

    @if ($reviews->isNotEmpty())
        <section class="container-page pb-16 sm:pb-20">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <span class="eyebrow">Ils l'ont suivie</span>
                    <h2 class="section-title">L'avis des participants</h2>
                </div>
                @if ($reviewStats)
                    <p class="flex items-center gap-3">
                        <span class="flex gap-0.5 text-amber-400" role="img" aria-label="Note moyenne : {{ number_format($reviewStats['avg'], 1, ',', ' ') }} sur 5">
                            @for ($i = 1; $i <= 5; $i++)<x-icon name="star" solid class="size-5 {{ $i <= round($reviewStats['avg']) ? '' : 'text-slate-200' }}" />@endfor
                        </span>
                        <span class="font-display text-xl font-semibold text-ink">{{ number_format($reviewStats['avg'], 1, ',', ' ') }}/5</span>
                        <span class="text-sm text-slate-500">· {{ $reviewStats['count'] }} avis</span>
                    </p>
                @endif
            </div>
            <x-testimonials :testimonials="$reviews" class="mt-10" />
        </section>
    @endif

    @if ($others->isNotEmpty())
        <section class="bg-slate-50 py-20 sm:py-24">
            <div class="container-page">
                <div class="flex flex-col justify-between gap-6 sm:flex-row sm:items-end">
                    <div>
                        <span class="eyebrow">Catalogue</span>
                        <h2 class="section-title">Autres formations</h2>
                    </div>
                    <a href="{{ route('trainings.index') }}" class="btn-outline">Tout le catalogue <x-icon name="arrow-right" class="size-4" /></a>
                </div>
                <div class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($others as $other)
                        <x-training-card :training="$other" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts.site>
