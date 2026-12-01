@php
    $schema = [[
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'itemListElement' => $trainings->values()->map(fn ($t, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => route('trainings.show', $t), 'name' => $t->title])->all(),
    ]];
@endphp
<x-layouts.site title="Formations informatiques à Dakar : catalogue et calendrier" description="Catalogue des formations Eden Performances à Dakar : pack Office, Excel et tableaux de bord, programmation, développement web. Prochaines sessions et inscription en ligne." :schema="$schema">
    <x-page-hero eyebrow="Formations" title="Catalogue et calendrier des formations" lead="Des formations pratiques, en petit groupe, en entreprise ou à distance. Choisissez votre formation et inscrivez-vous en ligne en deux minutes." :crumbs="[['label' => 'Formations']]" />

    {{-- Prochaines sessions --}}
    @if ($sessions->isNotEmpty())
        <section class="relative z-10 container-page -mt-10">
            <div class="card overflow-hidden">
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-6 py-5">
                    <h2 class="text-xl font-semibold">Prochaines sessions</h2>
                    <span class="text-sm text-slate-500">Places limitées</span>
                </div>
                <ul class="divide-y divide-slate-100">
                    @foreach ($sessions as $s)
                        @php $left = $s->remainingSeats(); @endphp
                        <li>
                            <a href="{{ route('trainings.show', $s->training) }}#inscription" class="flex flex-col gap-3 px-6 py-4 transition hover:bg-slate-50 sm:flex-row sm:items-center sm:gap-6">
                                <span class="flex w-16 shrink-0 flex-col items-center rounded-2xl bg-brand-950 py-2 text-white">
                                    <span class="font-display text-2xl leading-none font-semibold">{{ $s->starts_on->format('d') }}</span>
                                    <span class="mt-1 text-xs uppercase">{{ $s->starts_on->translatedFormat('M') }}</span>
                                </span>
                                <span class="flex-1">
                                    <span class="block font-semibold text-ink">{{ $s->training->title }}</span>
                                    <span class="block text-sm text-slate-500">{{ ucfirst($s->datesLabel()) }}@if ($s->schedule) · {{ $s->schedule }}@endif · {{ $s->formatLabel() }}</span>
                                </span>
                                <span class="text-sm font-medium text-ink sm:w-36 sm:text-right">{{ $s->priceLabel() }}</span>
                                <span @class(['w-fit rounded-full px-3 py-1 text-xs font-semibold sm:w-32 sm:text-center', 'bg-green-50 text-green-700' => $left > 3, 'bg-accent-100 text-accent-700' => $left > 0 && $left <= 3, 'bg-slate-100 text-slate-600' => $left === 0])>
                                    {{ $left === 0 ? 'Complet' : ($left === 1 ? '1 place restante' : $left.' places restantes') }}
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <section class="section">
        <div class="container-page">
            <div class="max-w-2xl">
                <span class="eyebrow">Catalogue</span>
                <h2 class="section-title">Toutes nos formations</h2>
            </div>
            @if ($trainings->isEmpty())
                <p class="card mt-10 p-10 text-center">Le catalogue arrive bientôt.</p>
            @else
                <div class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($trainings as $training)
                        <x-training-card :training="$training" />
                    @endforeach
                </div>
            @endif
            <div class="mt-14 flex flex-col items-start gap-4 rounded-3xl bg-slate-50 p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
                <div>
                    <p class="font-display text-xl font-semibold text-ink">Une formation sur mesure pour votre équipe ?</p>
                    <p class="mt-1">Nous adaptons le programme à vos outils et à vos fichiers, dans vos locaux ou à distance.</p>
                </div>
                <a href="{{ route('contact') }}?service=formations#devis" class="btn-primary shrink-0">Demander un devis</a>
            </div>
        </div>
    </section>

    <x-cta-band />
</x-layouts.site>
