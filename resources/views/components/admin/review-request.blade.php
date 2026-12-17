@props(['record'])
@php
    $review = $record->review;
    $link = \App\Support\Reviews::url($record);
    $type = \App\Support\Reviews::type($record);
    $first = \Illuminate\Support\Str::before(trim($record->name), ' ');
    $msg = "Bonjour {$first},\n\nMerci encore pour votre confiance ! Auriez-vous une minute pour nous donner votre avis sur ".\App\Support\Reviews::subject($record)." ?\n{$link}\n\nMerci beaucoup !";
    $canAct = auth()->user()->can($type === 'formation' ? 'inscriptions-traiter' : 'devis-traiter');
@endphp
<x-admin.section {{ $attributes }} title="Avis client" icon="star" :intro="$review ? 'Avis reçu le '.$review->created_at->timezone('Africa/Dakar')->translatedFormat('j M Y') : ($record->review_requested_at ? 'Demandé le '.$record->review_requested_at->timezone('Africa/Dakar')->translatedFormat('j M Y') : 'Pas encore demandé')">
    @if ($review)
        <div class="rounded-2xl bg-slate-50 p-4">
            <div class="flex items-center justify-between gap-2">
                <span class="flex gap-0.5 text-amber-400" role="img" aria-label="{{ $review->rating }} sur 5">
                    @for ($i = 1; $i <= 5; $i++)<x-icon name="star" solid class="size-4 {{ $i <= $review->rating ? '' : 'text-slate-200' }}" />@endfor
                </span>
                <span @class(['rounded-full px-2.5 py-0.5 text-[11px] font-semibold', 'bg-green-50 text-green-700' => $review->is_published, 'bg-amber-50 text-amber-800' => ! $review->is_published])>{{ $review->is_published ? 'En ligne' : 'À valider' }}</span>
            </div>
            <p class="mt-2 text-sm text-slate-700">« {{ \Illuminate\Support\Str::limit($review->quote, 220) }} »</p>
            @can('temoignages-gerer')
                <a href="{{ route('admin.testimonials.edit', $review) }}" class="mt-3 inline-flex text-sm font-semibold text-brand-700 hover:underline">{{ $review->is_published ? 'Voir le témoignage' : 'Relire et mettre en ligne' }} →</a>
            @endcan
        </div>
    @elseif ($canAct)
        <p class="text-sm text-slate-600">Le client note sur 5 et écrit quelques mots. L'avis arrive masqué dans Témoignages : vous le relisez avant de le mettre en ligne.</p>
        <div class="mt-4 flex flex-wrap gap-2">
            @if ($record->email)
                <form method="POST" action="{{ route('admin.reviews.request', ['type' => $type, 'id' => $record->id]) }}">
                    @csrf
                    <button type="submit" class="btn-primary !px-3 !py-2 text-xs"><x-icon name="mail" class="size-4" /> {{ $record->review_requested_at ? 'Renvoyer par e-mail' : 'Demander par e-mail' }}</button>
                </form>
            @endif
            <a href="{{ $record->whatsappUrl() }}?text={{ rawurlencode($msg) }}" target="_blank" rel="noopener" class="btn-outline !px-3 !py-2 text-xs"><x-icon name="whatsapp" class="size-4 text-[#25D366]" /> Par WhatsApp</a>
            <button type="button" class="btn-outline !px-3 !py-2 text-xs" data-copy="{{ $link }}"><x-icon name="clipboard" class="size-4" /> Copier le lien</button>
        </div>
    @endif
</x-admin.section>
