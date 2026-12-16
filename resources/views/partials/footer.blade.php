@use('App\Support\Site')
<footer class="relative isolate overflow-hidden bg-brand-950 text-brand-100/70">
    <div class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-accent-500/60 to-transparent"></div>
    <div class="absolute -top-48 left-1/2 -z-10 size-[40rem] -translate-x-1/2 rounded-full bg-brand-700/25 blur-[140px]"></div>

    <div class="container-page grid gap-12 py-16 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1.2fr] lg:py-20">
        <div class="sm:col-span-2 lg:col-span-1">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                <span class="flex size-12 items-center justify-center rounded-2xl bg-white p-1.5 shadow-lg"><img src="{{ asset('images/logo/eden-mark-96.png') }}" alt="" width="40" height="40"></span>
                <span class="font-display text-xl font-bold text-white">Eden <span class="text-accent-400">Performances</span></span>
            </a>
            <p class="mt-5 max-w-sm text-sm leading-relaxed">{{ $site['slogan'] }}. Sites et applications web, formations informatiques et tableaux de bord Excel pour les entreprises au Sénégal, depuis {{ $site['founded_year'] }}.</p>
            <div class="mt-6 flex gap-2.5">
                @if ($site['facebook'])
                    <a href="{{ $site['facebook'] }}" target="_blank" rel="noopener" class="flex size-10 items-center justify-center rounded-full border border-white/10 bg-white/5 text-white transition hover:border-accent-400 hover:bg-accent-500" aria-label="Facebook"><x-icon name="facebook" class="size-[1.1rem]" /></a>
                @endif
                @if ($site['instagram'])
                    <a href="{{ $site['instagram'] }}" target="_blank" rel="noopener" class="flex size-10 items-center justify-center rounded-full border border-white/10 bg-white/5 text-white transition hover:border-accent-400 hover:bg-accent-500" aria-label="Instagram"><x-icon name="instagram" class="size-[1.1rem]" /></a>
                @endif
                <a href="{{ Site::whatsapp() }}" target="_blank" rel="noopener" class="flex size-10 items-center justify-center rounded-full border border-white/10 bg-white/5 text-white transition hover:border-accent-400 hover:bg-accent-500" aria-label="WhatsApp"><x-icon name="whatsapp" class="size-[1.1rem]" /></a>
            </div>
        </div>

        <div>
            <h2 class="text-sm font-semibold tracking-[0.14em] !text-white uppercase">Services</h2>
            <ul class="mt-5 space-y-3 text-sm">
                @foreach ($navPoles as $key => $p)
                    <li><a href="{{ $p['url'] }}" class="transition hover:text-white">{{ $p['name'] }}</a></li>
                @endforeach
            </ul>
        </div>

        <div>
            <h2 class="text-sm font-semibold tracking-[0.14em] !text-white uppercase">Entreprise</h2>
            <ul class="mt-5 space-y-3 text-sm">
                <li><a href="{{ route('projects') }}" class="transition hover:text-white">Réalisations</a></li>
                <li><a href="{{ route('trainings.index') }}" class="transition hover:text-white">Calendrier des formations</a></li>
                @if (\App\Models\Download::visible()->exists())
                    <li><a href="{{ route('downloads.index') }}" class="transition hover:text-white">Modèles Excel gratuits</a></li>
                @endif
                <li><a href="{{ route('blog.index') }}" class="transition hover:text-white">Publications</a></li>
                <li><a href="{{ route('contact') }}" class="transition hover:text-white">Contact & devis</a></li>
                <li><a href="{{ route('legal') }}" class="transition hover:text-white">Mentions légales</a></li>
                <li><a href="{{ route('privacy') }}" class="transition hover:text-white">Confidentialité</a></li>
            </ul>
        </div>

        <div>
            <h2 class="text-sm font-semibold tracking-[0.14em] !text-white uppercase">Nous trouver</h2>
            <ul class="mt-5 space-y-4 text-sm">
                <li class="flex gap-3"><x-icon name="map" class="mt-0.5 size-5 shrink-0 text-accent-400" /><span>{{ $site['address'] }}<br>{{ $site['city'] }}, {{ $site['country'] }}</span></li>
                <li class="flex gap-3"><x-icon name="phone" class="mt-0.5 size-5 shrink-0 text-accent-400" /><a href="{{ Site::tel() }}" class="hover:text-white">{{ $site['phone'] }}</a></li>
                <li class="flex gap-3"><x-icon name="mail" class="mt-0.5 size-5 shrink-0 text-accent-400" /><a href="mailto:{{ $site['email'] }}" class="hover:text-white">{{ $site['email'] }}</a></li>
                <li class="flex gap-3"><x-icon name="clock" class="mt-0.5 size-5 shrink-0 text-accent-400" /><span>{{ $site['opening_hours'] }}</span></li>
            </ul>
        </div>
    </div>

    <div class="border-t border-white/10">
        <div class="container-page flex flex-col gap-2 py-6 pb-24 text-xs text-brand-100/50 sm:flex-row sm:items-center sm:justify-between sm:pb-6">
            <p>© {{ date('Y') }} {{ $site['legal_name'] }}. Tous droits réservés.</p>
            <p>RCCM {{ $site['rccm'] }} · NINEA {{ $site['ninea'] }} · <a href="{{ route('login') }}" rel="nofollow" class="underline-offset-2 transition hover:text-white hover:underline">Espace admin</a></p>
        </div>
    </div>
</footer>
