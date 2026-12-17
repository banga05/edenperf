@php
    $first = \Illuminate\Support\Str::before(trim($record->name), ' ');
    $labels = [1 => 'Décevant', 2 => 'Moyen', 3 => 'Bien', 4 => 'Très bien', 5 => 'Excellent'];
@endphp
<x-layouts.site title="Votre avis" description="Donnez votre avis sur Eden Performances." :noindex="true">
    <section class="bg-brand-950 pt-32 pb-14 text-white sm:pt-36">
        <div class="container-page max-w-2xl">
            <p class="eyebrow !text-accent-300">Votre avis</p>
            <h1 class="mt-3 font-display text-3xl leading-tight font-semibold text-balance text-white sm:text-4xl">
                {{ $review ? 'Merci '.$first.' !' : 'Bonjour '.$first.', comment ça s’est passé ?' }}
            </h1>
            <p class="mt-3 text-brand-100/80">{{ $review ? 'Votre avis est bien reçu.' : 'Votre avis sur '.$subject.', en une minute.' }}</p>
        </div>
    </section>

    <section class="container-page max-w-2xl py-12 sm:py-16">
        @if ($review)
            <div class="card p-6 text-center sm:p-10" role="status">
                <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-green-50 text-green-600"><x-icon name="check" class="size-8" /></span>
                <div class="mt-5 flex justify-center gap-1 text-amber-400" role="img" aria-label="{{ $review->rating }} sur 5">
                    @for ($i = 1; $i <= 5; $i++)<x-icon name="star" solid class="size-6 {{ $i <= $review->rating ? '' : 'text-slate-200' }}" />@endfor
                </div>
                <blockquote class="mx-auto mt-4 max-w-lg text-slate-700">« {{ $review->quote }} »</blockquote>
                <p class="mt-6 text-sm text-slate-500">Nous le relisons avant de le publier sur le site. Merci pour votre confiance !</p>
                <a href="{{ route('home') }}" class="btn-outline mt-6">Retour au site</a>
            </div>
        @else
            <form method="POST" action="{{ $action }}" class="card relative overflow-hidden p-6 sm:p-8" novalidate>
                <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-brand-700 via-brand-500 to-accent-500"></div>
                @csrf
                <div class="hidden" aria-hidden="true"><label>Site web <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                @if ($errors->any())
                    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">Merci de vérifier les champs indiqués ci-dessous.</div>
                @endif

                <fieldset>
                    <legend class="field-label !mb-2">Votre note *</legend>
                    <div class="star-rating">
                        @foreach (array_reverse($labels, true) as $value => $label)
                            <input type="radio" id="r-{{ $value }}" name="rating" value="{{ $value }}" class="sr-only" @checked((int) old('rating') === $value) required>
                            <label for="r-{{ $value }}" title="{{ $label }}"><x-icon name="star" solid class="size-10 sm:size-11" /><span class="sr-only">{{ $value }} sur 5 : {{ $label }}</span></label>
                        @endforeach
                    </div>
                    @error('rating') <p class="field-error">{{ $message }}</p> @enderror
                </fieldset>

                <div class="mt-6 grid gap-4">
                    <div>
                        <label for="v-quote" class="field-label">Votre avis *</label>
                        <textarea id="v-quote" name="quote" rows="5" class="field" maxlength="1200" required placeholder="Ce que vous avez apprécié, ce que cela vous a apporté, ce que nous pourrions améliorer…">{{ old('quote') }}</textarea>
                        @error('quote') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="v-name" class="field-label">Nom affiché *</label>
                            <input id="v-name" name="name" class="field" required maxlength="120" value="{{ old('name', $record->name) }}" autocomplete="name">
                            @error('name') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="v-role" class="field-label">Fonction / entreprise <span class="font-normal text-slate-500">(facultatif)</span></label>
                            <input id="v-role" name="role" class="field" maxlength="120" value="{{ old('role', $record->company) }}" placeholder="Ex. : Gérante, Boutique Awa">
                        </div>
                    </div>
                    <label class="flex items-start gap-3 text-sm text-slate-600">
                        <input type="checkbox" name="consent" value="1" class="mt-0.5 size-4 shrink-0 rounded accent-brand-700" @checked(old('consent'))>
                        <span>J'accepte que mon avis soit publié sur le site d'{{ $site['company_name'] }} avec le nom et la fonction indiqués. <a href="{{ route('privacy') }}" class="text-brand-700 underline underline-offset-2">En savoir plus</a></span>
                    </label>
                    @error('consent') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn-accent mt-6 w-full !py-4 text-base sm:w-auto sm:!px-10"><x-icon name="star" class="size-5" /> Envoyer mon avis</button>
            </form>
        @endif
    </section>
</x-layouts.site>
