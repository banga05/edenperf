@props(['record', 'received' => 'Demande reçue via le site'])
{{-- Historique : notes internes, changements de statut, relances, messages. --}}
@php
    $canEdit = auth()->user()?->can($record instanceof \App\Models\QuoteRequest ? 'devis-traiter' : 'inscriptions-traiter');
    $tones = ['note' => 'bg-amber-50 text-amber-700', 'status' => 'bg-brand-50 text-brand-700', 'reminder' => 'bg-red-50 text-red-600', 'message' => 'bg-green-50 text-green-700', 'download' => 'bg-violet-50 text-violet-700'];
@endphp
<section id="historique" class="card scroll-mt-20 p-5 sm:p-7">
    <h2 class="text-lg font-semibold">Historique et notes</h2>

    @if ($canEdit)
    <form method="POST" action="{{ $record->followUpRoute('note') }}" class="mt-4" data-once>
        @csrf
        <label class="block"><span class="sr-only">Nouvelle note</span>
            <textarea name="body" rows="3" class="field" required maxlength="5000" placeholder="Ex. : appelé ce matin, il attend l'accord de son associé…" aria-invalid="{{ $errors->has('body') ? 'true' : 'false' }}">{{ old('body') }}</textarea></label>
        @error('body') <p class="field-error">{{ $message }}</p> @enderror
        <div class="mt-2 flex items-center justify-between gap-3">
            <p class="text-xs text-slate-500">Visible uniquement dans le back-office.</p>
            <button type="submit" class="btn-primary !py-2.5"><x-icon name="pencil" class="size-4" /> Ajouter la note</button>
        </div>
    </form>
    @endif

    <ol class="relative mt-6 space-y-5 before:absolute before:top-2 before:bottom-2 before:left-[1.125rem] before:w-px before:bg-slate-200">
        @foreach ($record->activities as $a)
            <li class="relative flex gap-3">
                <span class="relative flex size-9 shrink-0 items-center justify-center rounded-full ring-4 ring-white {{ $tones[$a->type] ?? 'bg-slate-100 text-slate-500' }}"><x-icon :name="$a->icon()" class="size-4" /></span>
                <div class="min-w-0 flex-1 pt-1">
                    <div @class(['text-sm leading-relaxed whitespace-pre-line', 'rounded-2xl bg-amber-50/60 px-4 py-3 text-slate-800' => $a->type === 'note', 'text-slate-700' => $a->type !== 'note'])>{{ $a->body }}</div>
                    <div class="mt-1 flex items-center gap-2 text-xs text-slate-500">
                        <span title="{{ $a->created_at->timezone('Africa/Dakar')->format('d/m/Y à H:i') }}">{{ $a->user?->name ?? 'Système' }} · {{ $a->created_at->timezone('Africa/Dakar')->translatedFormat('j M Y, H:i') }}</span>
                        @if ($a->type === 'note' && $canEdit)
                            <form method="POST" action="{{ $record->followUpRoute('note.destroy', ['activity' => $a->id]) }}" data-confirm-inline>
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded px-1 text-slate-400 hover:text-red-600" data-confirm-label="Confirmer ?">Supprimer</button>
                            </form>
                        @endif
                    </div>
                </div>
            </li>
        @endforeach
        <li class="relative flex gap-3">
            <span class="relative flex size-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 ring-4 ring-white"><x-icon name="sparkles" class="size-4" /></span>
            <div class="pt-1">
                <p class="text-sm text-slate-700">{{ $received }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $record->created_at->timezone('Africa/Dakar')->translatedFormat('j M Y, H:i') }}</p>
            </div>
        </li>
    </ol>
</section>
