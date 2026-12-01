@props([
    'title' => 'Prêt à donner un coup d\'accélérateur à votre activité ?',
    'text' => 'Parlez-nous de votre projet. Le premier échange et le devis sont gratuits et sans engagement.',
    'href' => null,
])
@use('App\Support\Site')
@php $href ??= route('contact').'#devis'; @endphp
<section class="container-page py-20 sm:py-28">
    <div class="reveal relative isolate overflow-hidden rounded-[2rem] bg-brand-950 px-6 py-14 sm:px-14 sm:py-20">
        <div class="bg-grid absolute inset-0 -z-10 opacity-70"></div>
        <div class="absolute -top-32 -right-20 -z-10 size-96 rounded-full bg-brand-500/50 blur-[100px]"></div>
        <div class="absolute -bottom-40 -left-20 -z-10 size-96 rounded-full bg-accent-500/35 blur-[100px]"></div>
        <div class="grid items-center gap-10 lg:grid-cols-[1.4fr_1fr]">
            <div>
                <h2 class="max-w-2xl text-3xl leading-tight font-semibold !text-white sm:text-[2.6rem]">{{ $title }}</h2>
                <p class="mt-5 max-w-xl text-lg text-brand-100/80">{{ $text }}</p>
                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ $href }}" class="btn-accent !px-7 !py-4 text-base">Demander un devis gratuit <x-icon name="arrow-right" class="size-4" /></a>
                    <a href="{{ Site::whatsapp() }}" target="_blank" rel="noopener" class="btn-ghost-light !px-7 !py-4 text-base"><x-icon name="whatsapp" class="size-5 text-[#25D366]" /> Discuter sur WhatsApp</a>
                </div>
            </div>
            <div class="glass rounded-3xl p-6 sm:p-7">
                <p class="text-sm font-medium text-brand-100/70">Une question ? Un conseiller vous répond.</p>
                <ul class="mt-5 space-y-4">
                    <li><a href="{{ Site::tel() }}" class="flex items-center gap-4 text-white hover:text-accent-300"><span class="flex size-11 items-center justify-center rounded-2xl bg-white/10"><x-icon name="phone" /></span><span><span class="block text-xs text-brand-100/60">Téléphone</span><span class="font-semibold">{{ $site['phone'] }}</span></span></a></li>
                    <li><a href="mailto:{{ $site['email'] }}" class="flex items-center gap-4 text-white hover:text-accent-300"><span class="flex size-11 items-center justify-center rounded-2xl bg-white/10"><x-icon name="mail" /></span><span><span class="block text-xs text-brand-100/60">E-mail</span><span class="font-semibold">{{ $site['email'] }}</span></span></a></li>
                    <li class="flex items-center gap-4 text-white"><span class="flex size-11 items-center justify-center rounded-2xl bg-white/10"><x-icon name="clock" /></span><span><span class="block text-xs text-brand-100/60">Horaires</span><span class="font-semibold">{{ $site['opening_hours'] }}</span></span></li>
                </ul>
            </div>
        </div>
    </div>
</section>
