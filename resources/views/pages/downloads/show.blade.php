@use('App\Support\Site')
@php
    $paid = $download->isPaid();
    $online = \App\Support\PayTech::enabled();
    $schema = [[
        '@context' => 'https://schema.org',
        '@type' => 'CreativeWork',
        'name' => $download->title,
        'description' => $download->summary,
        'image' => $download->imageUrl(),
        'inLanguage' => 'fr',
        'isAccessibleForFree' => ! $paid,
        'offers' => ['@type' => 'Offer', 'price' => (int) $download->price, 'priceCurrency' => 'XOF', 'availability' => 'https://schema.org/InStock'],
        'publisher' => ['@id' => url('/').'#organisation'],
    ], [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Modèles Excel', 'item' => route('downloads.index')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $download->title, 'item' => url()->current()],
        ],
    ]];
    $pole = $download->pole ? \App\Support\Poles::find($download->pole) : null;
    $hasErrors = $errors->any();
@endphp
<x-layouts.site :title="$download->meta_title ?: $download->title.($paid ? ' — Modèle Excel' : ' — Modèle gratuit')" :description="$download->meta_description ?: $download->summary" :image="$download->imageUrl()" :schema="$schema">

    <x-page-hero :eyebrow="$paid ? 'Modèle Excel · '.$download->priceLabel() : 'Modèle gratuit'" :title="$download->title" :lead="$download->summary" :crumbs="[['label' => 'Modèles Excel', 'url' => route('downloads.index')], ['label' => \Illuminate\Support\Str::limit($download->title, 40)]]">
        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
            @if ($paid)
                <a href="#telecharger" class="btn-accent !px-7 !py-4 text-base">Acheter · {{ $download->priceLabel() }} <x-icon name="cart" class="size-4" /></a>
            @else
                <a href="#telecharger" class="btn-accent !px-7 !py-4 text-base">Télécharger gratuitement <x-icon name="download" class="size-4" /></a>
            @endif
        </div>
        <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-brand-100/80">
            @foreach (array_filter($paid ? [$download->fileLabel(), 'Paiement Wave ou Orange Money'.($online ? ', carte' : ''), 'Fichier envoyé par e-mail'] : ['100 % gratuit', $download->fileLabel(), 'Lien reçu aussi par e-mail']) as $point)
                <li class="flex items-center gap-2"><span class="flex size-5 items-center justify-center rounded-full bg-accent-500/20 text-accent-300"><x-icon name="check" class="size-3" /></span>{{ $point }}</li>
            @endforeach
        </ul>
        <x-slot:aside>
            @if ($download->image)
                <img {{ \App\Support\Media::img($download->image, '(min-width: 1024px) 560px, 100vw', ['alt' => 'Aperçu : '.$download->title, 'fetchpriority' => 'high']) }} class="aspect-[16/10] w-full rounded-[2rem] border border-white/15 object-cover object-top shadow-2xl">
            @else
                <div class="hidden rounded-[2rem] bg-white p-4 shadow-2xl lg:block"><x-illustration name="dashboards" :bg="false" class="w-full" /></div>
            @endif
        </x-slot:aside>
    </x-page-hero>

    <section class="container-page grid gap-12 py-16 sm:py-20 lg:grid-cols-[1.4fr_1fr] lg:gap-16">
        <div class="space-y-12">
            @if ($download->features)
                <div>
                    <h2 class="text-2xl font-semibold sm:text-3xl">Ce que contient le modèle</h2>
                    <ul class="mt-6 grid gap-3 sm:grid-cols-2">
                        @foreach ($download->features as $feature)
                            <li class="flex gap-3 rounded-2xl bg-slate-50 p-4"><span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-accent-500 text-white"><x-icon name="check" class="size-3.5" /></span><span class="text-slate-700">{{ $feature }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($download->body)
                <div class="prose-eden [&_h2]:mt-8 [&_h2]:mb-2 [&_h2]:text-xl [&_h2]:text-brand-800 [&_h2]:sm:text-2xl">{!! $download->bodyHtml() !!}</div>
            @endif

            <div class="relative isolate overflow-hidden rounded-3xl bg-brand-950 p-7 sm:p-9">
                <div class="absolute -right-10 -bottom-16 -z-10 size-56 rounded-full bg-accent-500/40 blur-3xl"></div>
                <p class="font-display text-xl font-semibold text-white sm:text-2xl">Besoin d'un tableau de bord fait pour vos chiffres ?</p>
                <p class="mt-2 text-brand-100/80">Nous construisons des tableaux de bord sur mesure à partir de vos propres fichiers (ventes, stocks, trésorerie, clients…) et formons vos équipes à les utiliser.</p>
                <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ $pole['url'] ?? route('contact') }}#devis" class="btn-accent">Demander un devis gratuit <x-icon name="arrow-right" class="size-4" /></a>
                    <a href="{{ Site::whatsapp('Bonjour, j\'ai vu le modèle « '.$download->title.' » et je souhaite un tableau de bord sur mesure.') }}" target="_blank" rel="noopener" class="btn-ghost-light"><x-icon name="whatsapp" class="size-5 text-[#25D366]" /> WhatsApp</a>
                </div>
            </div>
        </div>

        <aside class="lg:sticky lg:top-28 lg:self-start" id="telecharger">
            @if ($fileUrl)
                <div class="card relative overflow-hidden !rounded-[1.75rem] p-6 text-center shadow-[0_40px_80px_-40px_rgb(6_17_49/0.35)] sm:p-8" role="status">
                    <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-green-500 to-green-600"></div>
                    <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-green-50 text-green-600"><x-icon name="check" class="size-8" /></span>
                    <h2 class="mt-5 text-2xl font-semibold">Merci {{ \Illuminate\Support\Str::before(trim($lead->name), ' ') }} !</h2>
                    <p class="mt-2 text-slate-600">Votre modèle est prêt. Nous vous avons aussi envoyé le lien par e-mail{{ $lead->email ? ' ('.$lead->email.')' : '' }}.</p>
                    <a href="{{ $fileUrl }}" class="btn-accent mt-6 w-full !py-4 text-base" data-download-link><x-icon name="download" class="size-5" /> Télécharger le modèle</a>
                    <p class="mt-3 text-xs text-slate-500">{{ $download->fileLabel() }} · lien valable {{ \App\Models\Download::LINK_DAYS }} jours</p>
                </div>
            @else
                <form method="POST" action="{{ $paid ? route('orders.store', $download) : route('downloads.request', $download) }}" data-quote-form @if ($hasErrors) data-has-errors @endif class="card relative overflow-hidden !rounded-[1.75rem] p-6 shadow-[0_40px_80px_-40px_rgb(6_17_49/0.35)] sm:p-8" novalidate>
                    <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-brand-700 via-brand-500 to-accent-500"></div>
                    @csrf
                    <input type="hidden" name="_ts" value="">
                    <div class="hidden" aria-hidden="true"><label>Site web <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                    @if ($paid)
                        <div class="flex items-baseline justify-between gap-3">
                            <h2 class="text-2xl font-semibold">Acheter le modèle</h2>
                            <p class="shrink-0 font-display text-2xl font-semibold text-brand-800">{{ $download->priceLabel() }}</p>
                        </div>
                        <p class="mt-1 text-sm text-slate-500">{{ $online ? 'Paiement sécurisé par Wave, Orange Money, Free Money ou carte.' : 'Paiement par Wave ou Orange Money.' }} Le fichier vous est envoyé par e-mail dès le paiement confirmé.</p>
                    @else
                        <h2 class="text-2xl font-semibold">Recevoir le modèle</h2>
                        <p class="mt-1 text-sm text-slate-500">Gratuit. Le lien de téléchargement s'affiche aussitôt et vous est aussi envoyé par e-mail.</p>
                    @endif

                    @if ($hasErrors)
                        <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">Merci de vérifier les champs indiqués ci-dessous.</div>
                    @endif

                    <div class="mt-6 grid gap-4">
                        <div>
                            <label for="d-name" class="field-label">Nom complet *</label>
                            <input id="d-name" name="name" class="field" required autocomplete="name" value="{{ old('name') }}" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
                            @error('name') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="d-phone" class="field-label">Téléphone / WhatsApp *</label>
                            <input id="d-phone" name="phone" type="tel" inputmode="tel" class="field" required autocomplete="tel" placeholder="77 000 00 00" value="{{ old('phone') }}" aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}">
                            @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="d-email" class="field-label">E-mail *</label>
                            <input id="d-email" name="email" type="email" class="field" required autocomplete="email" value="{{ old('email') }}" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                            @error('email') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="d-company" class="field-label">Entreprise <span class="font-normal text-slate-500">(facultatif)</span></label>
                            <input id="d-company" name="company" class="field" autocomplete="organization" value="{{ old('company') }}">
                        </div>
                        <label class="flex items-start gap-3 text-sm text-slate-600">
                            <input type="checkbox" name="consent" value="1" class="mt-0.5 size-4 shrink-0 rounded accent-brand-700" @checked(old('consent'))>
                            <span>{{ $paid ? "J'accepte que ces informations servent à traiter ma commande" : "J'accepte de recevoir le modèle et d'être recontacté(e)" }} par {{ $site['company_name'] }}. <a href="{{ route('privacy') }}" class="text-brand-700 underline underline-offset-2">En savoir plus</a></span>
                        </label>
                        @error('consent') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    @if ($paid)
                        <button type="submit" class="btn-accent mt-6 w-full !py-4 text-base"><x-icon name="cart" class="size-5" /> <span data-label>Commander · {{ $download->priceLabel() }}</span></button>
                        <p class="mt-3 text-center text-xs text-slate-500">{{ $online ? 'Vous serez redirigé vers la page de paiement sécurisée.' : 'Vous recevrez les instructions de paiement à l\'écran et par e-mail.' }}</p>
                    @else
                        <button type="submit" class="btn-accent mt-6 w-full !py-4 text-base"><x-icon name="download" class="size-5" /> <span data-label>Télécharger gratuitement</span></button>
                    @endif
                </form>
            @endif
        </aside>
    </section>

    @if ($others->isNotEmpty())
        <section class="bg-slate-50 py-20 sm:py-24">
            <div class="container-page">
                <span class="eyebrow">À découvrir aussi</span>
                <h2 class="section-title">Autres modèles Excel</h2>
                <div class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($others as $other)
                        <x-download-card :download="$other" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts.site>
