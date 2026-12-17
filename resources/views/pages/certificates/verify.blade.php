<x-layouts.site :title="'Attestation '.$number" description="Vérification d'une attestation de formation Eden Performances." :noindex="true">
    <section class="bg-brand-950 pt-32 pb-14 text-white sm:pt-36">
        <div class="container-page max-w-2xl">
            <p class="eyebrow !text-accent-300">Vérification d'attestation</p>
            <h1 class="mt-3 font-display text-3xl leading-tight font-semibold text-balance text-white sm:text-4xl">{{ $r ? 'Attestation authentique' : 'Attestation introuvable' }}</h1>
            <p class="mt-3 text-brand-100/80">N° {{ $number }}</p>
        </div>
    </section>
    <section class="container-page max-w-2xl py-12 sm:py-16">
        @if ($r)
            <div class="card p-6 sm:p-8">
                <div class="flex items-center gap-3 text-green-700">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-green-50"><x-icon name="check" class="size-6" /></span>
                    <p class="font-semibold">Cette attestation a bien été délivrée par {{ $site['company_name'] }}.</p>
                </div>
                <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Participant</dt><dd class="mt-0.5 font-semibold text-ink">{{ $r->name }}</dd></div>
                    <div><dt class="text-slate-500">Formation</dt><dd class="mt-0.5 font-semibold text-ink">{{ $r->training->title }}</dd></div>
                    @if ($r->session)<div><dt class="text-slate-500">Session</dt><dd class="mt-0.5 font-semibold text-ink">{{ ucfirst($r->session->datesLabel()) }}</dd></div>@endif
                    @if ($r->training->duration)<div><dt class="text-slate-500">Durée</dt><dd class="mt-0.5 font-semibold text-ink">{{ $r->training->duration }}</dd></div>@endif
                    <div><dt class="text-slate-500">Délivrée le</dt><dd class="mt-0.5 font-semibold text-ink">{{ $r->certificate_issued_at?->timezone('Africa/Dakar')->translatedFormat('j F Y') }}</dd></div>
                </dl>
            </div>
        @else
            <div class="card p-6 text-slate-700 sm:p-8">
                Aucune attestation ne correspond à ce numéro. Vérifiez sa saisie, ou contactez-nous au {{ $site['phone'] }}.
            </div>
        @endif
        <a href="{{ route('trainings.index') }}" class="btn-outline mt-6">Découvrir nos formations</a>
    </section>
</x-layouts.site>
