@props(['record', 'subject' => 'Eden Performances'])
{{-- Messages tout prêts : choisir un modèle, ajuster le texte, ouvrir WhatsApp / l'e-mail ou copier. --}}
@php $templates = $record->messageTemplates(); @endphp
<section class="card p-5 sm:p-7" data-messages data-log="{{ $record->followUpRoute('message') }}"
         data-whatsapp="{{ $record->whatsappUrl() }}" data-email="{{ $record->email }}" data-subject="{{ $subject }}">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-semibold">Messages tout prêts</h2>
        @can('parametres-gerer')<a href="{{ route('admin.settings.edit') }}#messages" class="text-sm font-medium text-brand-700 hover:underline">Modifier les modèles</a>@endcan
    </div>

    @if (! $templates)
        <p class="mt-3 text-sm text-slate-500">Aucun modèle pour ce type de fiche. Ajoutez-en dans <a href="{{ route('admin.settings.edit') }}#messages" class="font-semibold text-brand-700">Paramètres</a>.</p>
    @else
        <div class="mt-4 flex flex-wrap gap-2" role="group" aria-label="Choisir un modèle">
            @foreach ($templates as $i => $t)
                <button type="button" data-template="{{ $i }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}"
                        class="rounded-full px-3.5 py-1.5 text-sm font-medium ring-1 ring-inset transition aria-pressed:bg-brand-950 aria-pressed:text-white aria-pressed:ring-brand-950 bg-white text-slate-700 ring-slate-200 hover:bg-slate-50">{{ $t['label'] }}</button>
            @endforeach
        </div>
        <label class="mt-4 block"><span class="sr-only">Texte du message</span>
            <textarea data-message rows="8" class="field text-sm leading-relaxed">{{ $templates[0]['text'] }}</textarea></label>
        <p class="mt-1.5 text-xs text-slate-500">Vous pouvez modifier le texte avant l'envoi. L'ouverture est notée dans l'historique.</p>
        <div class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-3">
            <button type="button" data-send="whatsapp" class="btn-whatsapp"><x-icon name="whatsapp" /> Envoyer sur WhatsApp</button>
            @if ($record->email)
                <button type="button" data-send="email" class="btn-outline"><x-icon name="mail" /> Envoyer par e-mail</button>
            @endif
            <button type="button" data-send="copie" class="btn border border-slate-200 bg-white text-slate-700 hover:bg-slate-50"><x-icon name="clipboard" class="size-4" /> <span data-copy-label>Copier le texte</span></button>
        </div>
        <script type="application/json" data-templates>@json($templates)</script>
    @endif
</section>
