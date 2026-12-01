@use('App\Support\Site')
<x-layouts.site title="Merci pour votre demande" :noindex="true">
    <section class="relative isolate overflow-hidden py-24 text-center sm:py-32"><div class="bg-dots mask-radial absolute inset-0 -z-10"></div><div class="container-page">
        <span class="mx-auto flex size-24 items-center justify-center rounded-full bg-green-100 text-green-600 ring-[12px] ring-green-50">
            <x-icon name="check" class="size-10" />
        </span>
        <h1 class="mt-10 text-4xl font-semibold sm:text-5xl">Merci{{ $name ? ' '.$name : '' }} !</h1>
        <p class="mx-auto mt-4 max-w-xl text-lg leading-relaxed">
            Votre demande a bien été envoyée. Notre équipe vous recontacte très vite, en général dans la journée, par téléphone ou WhatsApp.
        </p>
        <div class="mt-10 flex flex-col justify-center gap-3 sm:flex-row">
            <a href="{{ Site::whatsapp('Bonjour Eden Performances, je viens d\'envoyer une demande sur votre site.') }}" target="_blank" rel="noopener" class="btn-whatsapp"><x-icon name="whatsapp" /> Nous écrire sur WhatsApp</a>
            <a href="{{ route('home') }}" class="btn-outline">Retour à l'accueil</a>
        </div>
    </div></section>
</x-layouts.site>
