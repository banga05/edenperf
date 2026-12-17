@use('App\Support\Site')
@php
    $first = \Illuminate\Support\Str::before(trim($order->name), ' ');
    $fileUrl = $order->fileUrl();
    $wave = $site['payment_wave'] ?? null;
    $om = $site['payment_orange_money'] ?? null;
    $training = $order->isTraining();
    $reg = $order->registration;
    $waText = $training
        ? 'Bonjour, je viens de m\'inscrire à la formation « '.$reg?->training?->title.' » (réf. '.$order->reference.', '.$order->amountLabel().').'
        : 'Bonjour, je viens de commander le modèle « '.$order->item_name.' » (réf. '.$order->reference.', '.$order->amountLabel().').';
    $money = fn ($v) => \App\Models\QuoteRequest::money((int) $v);
@endphp
<x-layouts.site :title="($training ? 'Inscription ' : 'Commande ').$order->reference" :description="$training ? 'Suivi de votre inscription et de son paiement.' : 'Suivi de votre commande de modèle Excel.'" :noindex="true">
    <section class="bg-brand-950 pt-32 pb-16 text-white sm:pt-36">
        <div class="container-page max-w-3xl">
            <p class="eyebrow !text-accent-300">{{ $training ? 'Inscription' : 'Commande' }} {{ $order->reference }}</p>
            <h1 class="mt-3 font-display text-3xl text-white leading-tight font-semibold text-balance sm:text-4xl">
                @if ($order->isPaid()) {{ $training ? 'Merci '.$first.', votre place est confirmée' : 'Merci '.$first.', votre modèle est prêt' }}
                @elseif ($order->status === 'annule') {{ $training ? 'Paiement annulé' : 'Commande annulée' }}
                @elseif ($cancelled) Paiement non terminé
                @else {{ $training ? 'Inscription enregistrée, '.$first.' !' : 'Merci '.$first.', plus qu’une étape' }}
                @endif
            </h1>
            @if ($training && $reg)
                <p class="mt-3 text-brand-100/80">{{ Site::fr($reg->training->title) }}</p>
                <ul class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm text-brand-100/80">
                    @if ($reg->session)<li class="flex items-center gap-2"><x-icon name="calendar" class="size-4 text-accent-300" />{{ ucfirst($reg->session->datesLabel()) }}{{ $reg->session->schedule ? ' · '.$reg->session->schedule : '' }}</li>@endif
                    @if ($reg->session?->location)<li class="flex items-center gap-2"><x-icon name="map" class="size-4 text-accent-300" />{{ $reg->session->location }}</li>@endif
                    <li class="flex items-center gap-2"><x-icon name="users" class="size-4 text-accent-300" />{{ $reg->participants }} participant{{ $reg->participants > 1 ? 's' : '' }}</li>
                </ul>
            @else
                <p class="mt-3 text-brand-100/80">{{ Site::fr($order->item_name) }} · <strong class="text-white">{{ $order->amountLabel() }}</strong></p>
            @endif
        </div>
    </section>

    <section class="container-page max-w-3xl py-12 sm:py-16">
        @if (session('error'))
            <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ session('error') }}</div>
        @endif

        @if ($order->isPaid() && $training)
            <div class="card relative overflow-hidden p-6 text-center sm:p-10" role="status">
                <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-green-500 to-green-600"></div>
                <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-green-50 text-green-600"><x-icon name="check" class="size-8" /></span>
                <h2 class="mt-5 text-2xl font-semibold">{{ $order->is_deposit ? 'Acompte reçu' : 'Paiement reçu' }}</h2>
                <p class="mt-1 font-display text-3xl font-semibold text-green-700">{{ $order->amountLabel() }}</p>
                <p class="mt-2 text-slate-600">Votre place est réservée.{{ $order->email ? ' Le reçu vous a été envoyé par e-mail ('.$order->email.').' : '' }}</p>
                @if ($order->is_deposit && $order->total_amount)
                    <p class="mx-auto mt-5 max-w-md rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600">Reste à régler : <strong class="text-ink">{{ $money($order->total_amount - $order->amount) }}</strong>, au plus tard le premier jour de la formation.</p>
                @endif
                <p class="mt-5 text-xs text-slate-500">Référence {{ $order->reference }} · payé{{ $order->methodLabel() ? ' par '.$order->methodLabel() : '' }} le {{ $order->paid_at->timezone('Africa/Dakar')->translatedFormat('j F Y') }}</p>
            </div>
        @elseif ($order->isPaid())
            <div class="card relative overflow-hidden p-6 text-center sm:p-10" role="status">
                <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-green-500 to-green-600"></div>
                <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-green-50 text-green-600"><x-icon name="check" class="size-8" /></span>
                <h2 class="mt-5 text-2xl font-semibold">Paiement reçu</h2>
                <p class="mt-2 text-slate-600">Nous vous avons aussi envoyé le lien par e-mail ({{ $order->email }}).</p>
                @if ($fileUrl)
                    <a href="{{ $fileUrl }}" class="btn-accent mt-6 w-full !py-4 text-base sm:w-auto sm:!px-10"><x-icon name="download" class="size-5" /> Télécharger le modèle</a>
                    <p class="mt-3 text-xs text-slate-500">{{ $order->download?->fileLabel() }} · gardez la page de cette commande : elle vous redonne un lien à tout moment.</p>
                @else
                    <p class="mt-6 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">Le fichier est momentanément indisponible. Écrivez-nous sur WhatsApp, nous vous l'envoyons tout de suite.</p>
                @endif
            </div>
        @elseif ($order->status === 'annule')
            <div class="card p-6 text-center sm:p-10">
                <p class="text-slate-600">{{ $training ? 'Ce lien de paiement a été annulé.' : 'Cette commande a été annulée.' }} Pour toute question, écrivez-nous sur WhatsApp.</p>
                @if ($order->download?->isVisible())
                    <a href="{{ route('downloads.show', $order->download) }}" class="btn-primary mt-6">Revoir le modèle</a>
                @endif
            </div>
        @else
            <div class="card relative overflow-hidden p-6 sm:p-8">
                <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-brand-700 via-brand-500 to-accent-500"></div>
                @if ($cancelled)
                    <p class="mb-5 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">Le paiement n'a pas été terminé. Vous pouvez réessayer, ou payer par transfert ci-dessous.</p>
                @endif

                @if ($training)
                    <div class="mb-6 flex flex-col gap-1 rounded-2xl bg-brand-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm text-brand-900">{{ $order->is_deposit ? 'Acompte pour réserver votre place' : 'Montant de votre inscription' }}@if ($order->is_deposit && $order->total_amount)<span class="block text-xs text-brand-800/80">sur un total de {{ $money($order->total_amount) }} ; le reste se règle au plus tard le premier jour.</span>@endif</p>
                        <p class="font-display text-2xl font-semibold text-brand-900">{{ $order->amountLabel() }}</p>
                    </div>
                @endif
                @if ($online)
                    <h2 class="text-xl font-semibold">Payer en ligne</h2>
                    <p class="mt-1 text-sm text-slate-600">Wave, Orange Money, Free Money ou carte bancaire, sur la page sécurisée de notre partenaire PayTech.</p>
                    <form method="POST" action="{{ \Illuminate\Support\Facades\URL::signedRoute('orders.pay', ['order' => $order->reference]) }}" class="mt-5">
                        @csrf
                        <button type="submit" class="btn-accent w-full !py-4 text-base sm:w-auto sm:!px-10"><x-icon name="banknotes" class="size-5" /> Payer {{ $order->amountLabel() }}</button>
                    </form>
                    @if ($wave || $om)<p class="mt-8 border-t border-slate-100 pt-6 text-sm font-semibold text-ink">Ou par transfert</p>@endif
                @else
                    <h2 class="text-xl font-semibold">Comment payer</h2>
                @endif

                @if ($wave || $om)
                    <p class="mt-1 text-sm text-slate-600">Envoyez <strong class="text-ink">{{ $order->amountLabel() }}</strong> à l'un de ces numéros :</p>
                    <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach (array_filter(['Wave' => $wave, 'Orange Money' => $om]) as $label => $number)
                            <li class="flex items-center justify-between gap-3 rounded-2xl bg-slate-50 p-4">
                                <span><span class="block text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ $label }}</span><span class="font-display text-lg font-semibold text-ink">{{ $number }}</span></span>
                                <span class="flex size-10 items-center justify-center rounded-xl bg-white text-brand-700 ring-1 ring-slate-200"><x-icon name="phone" class="size-5" /></span>
                            </li>
                        @endforeach
                    </ul>
                    <ol class="mt-5 space-y-2 text-sm text-slate-600">
                        <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700">1</span>Indiquez la référence <strong class="font-mono text-ink">{{ $order->reference }}</strong> si l'application le permet.</li>
                        <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700">2</span>Envoyez-nous la capture du paiement sur WhatsApp.</li>
                        <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700">3</span>{{ $training ? 'Votre place est confirmée dès la vérification, et vous recevez le reçu.' : 'Vous recevez le modèle par e-mail dès la vérification (en général dans l’heure, aux heures d’ouverture).' }}</li>
                    </ol>
                @elseif (! $online)
                    <p class="mt-2 text-slate-600">Nous vous contactons très vite sur WhatsApp ({{ $order->phone }}) pour le paiement par Wave ou Orange Money. {{ $training ? 'Votre place est confirmée dès réception.' : 'Dès réception, le modèle vous est envoyé par e-mail.' }}</p>
                @endif

                <a href="{{ Site::whatsapp($waText) }}" target="_blank" rel="noopener" class="btn-whatsapp mt-6 w-full sm:w-auto"><x-icon name="whatsapp" class="size-5" /> Nous écrire sur WhatsApp</a>
            </div>
            @if ($order->expiresAt())
                <p class="mt-4 text-center text-sm text-slate-600">À régler avant le <strong class="text-ink">{{ $order->expiresAt()->timezone('Africa/Dakar')->translatedFormat('j F') }}</strong>{{ $training ? ' pour garantir votre place.' : ', sinon la commande sera annulée.' }}</p>
            @endif
            <p class="mt-2 text-center text-xs text-slate-500">Gardez cette page{{ $order->email ? ' (lien aussi envoyé à '.$order->email.')' : '' }} : {{ $training ? 'elle confirmera votre place dès le paiement reçu.' : 'elle affichera votre modèle dès le paiement confirmé.' }}</p>
        @endif
    </section>
</x-layouts.site>
