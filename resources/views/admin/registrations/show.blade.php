@php $r = $registration; @endphp
<x-layouts.admin :title="'Inscription de '.$r->name">
    <x-slot:header>
        <div>
            <a href="{{ route('admin.registrations.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Toutes les inscriptions</a>
            <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $r->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $r->training->title }} · reçue le {{ $r->created_at->timezone('Africa/Dakar')->format('d/m/Y à H:i') }} · n° {{ $r->id }}</p>
        </div>
        <x-admin.registration-status :status="$r->status" class="self-start !px-3.5 !py-1.5 !text-sm sm:self-center" />
    </x-slot:header>

    <div class="grid gap-6 lg:grid-cols-[1.5fr_1fr]">
        <div class="space-y-6">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <a href="{{ $r->whatsappUrl() }}?text={{ rawurlencode('Bonjour '.\Illuminate\Support\Str::before($r->name, ' ').", c'est Eden Performances. Merci pour votre inscription à la formation « ".$r->training->title.' ».') }}" target="_blank" rel="noopener" class="btn-whatsapp !py-3.5"><x-icon name="whatsapp" /> WhatsApp</a>
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $r->phone) }}" class="btn-primary !py-3.5"><x-icon name="phone" /> Appeler</a>
                @if ($r->email)
                    <a href="mailto:{{ $r->email }}?subject={{ rawurlencode('Votre inscription — '.$r->training->title) }}" class="btn-outline !py-3.5"><x-icon name="mail" /> E-mail</a>
                @else
                    <span class="btn border border-dashed border-slate-300 !py-3.5 text-slate-400">Pas d'e-mail</span>
                @endif
            </div>

            <x-admin.follow-up.reminder :record="$r" />

            <section class="card p-5 sm:p-7">
                <h2 class="text-lg font-semibold">Informations</h2>
                <dl class="mt-4 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Formation</dt><dd class="mt-0.5 font-medium text-ink"><a href="{{ route('admin.trainings.edit', $r->training) }}" class="hover:text-brand-700">{{ $r->training->title }}</a></dd></div>
                    <div><dt class="text-slate-500">Session</dt><dd class="mt-0.5 font-medium text-ink">{{ $r->session ? ucfirst($r->session->datesLabel()).($r->session->schedule ? ' · '.$r->session->schedule : '') : 'Aucune (intéressé par une prochaine date)' }}</dd></div>
                    <div><dt class="text-slate-500">Téléphone / WhatsApp</dt><dd class="mt-0.5 font-medium text-ink">{{ $r->phone }}</dd></div>
                    <div><dt class="text-slate-500">E-mail</dt><dd class="mt-0.5 font-medium break-all text-ink">{{ $r->email ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Entreprise</dt><dd class="mt-0.5 font-medium text-ink">{{ $r->company ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Niveau déclaré</dt><dd class="mt-0.5 font-medium text-ink">{{ \App\Models\Training::LEVELS[$r->level] ?? '—' }}</dd></div>
                </dl>
                @if ($r->message)
                    <div class="mt-6 border-t border-slate-100 pt-5">
                        <h3 class="text-sm text-slate-500">Message</h3>
                        <p class="mt-2 leading-relaxed whitespace-pre-line text-slate-800">{{ $r->message }}</p>
                    </div>
                @endif
            </section>

            <x-admin.follow-up.messages :record="$r" :subject="'Votre inscription — '.$r->training->title" />

            <x-admin.follow-up.timeline :record="$r" received="Inscription reçue via le site" />
        </div>

        <div class="space-y-6 lg:sticky lg:top-6 lg:self-start">
            <form method="POST" action="{{ route('admin.registrations.update', $r) }}" class="card space-y-5 p-5 sm:p-7" data-once>
                @csrf
                @method('PATCH')
                <h2 class="text-lg font-semibold">Suivi</h2>
                <fieldset>
                    <legend class="field-label">Statut</legend>
                    <div class="grid gap-2">
                        @foreach (\App\Models\Registration::STATUSES as $key => $label)
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-2.5 text-sm transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                                <input type="radio" name="status" value="{{ $key }}" @checked(old('status', $r->status) === $key) class="size-4 accent-brand-700">
                                <x-admin.registration-status :status="$key" />
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="grid grid-cols-[1fr_6rem] gap-3">
                    <label class="block"><span class="field-label">Session</span>
                        <select name="training_session_id" class="field">
                            <option value="">Sans date</option>
                            @foreach ($r->training->sessions as $s)<option value="{{ $s->id }}" @selected((string) old('training_session_id', $r->training_session_id) === (string) $s->id)>{{ $s->starts_on->format('d/m/Y') }}{{ $s->isPast() ? ' (passée)' : '' }}</option>@endforeach
                        </select></label>
                    <label class="block"><span class="field-label">Pers.</span><input type="number" name="participants" min="1" max="50" class="field text-center" value="{{ old('participants', $r->participants) }}"></label>
                </div>
                <p class="text-xs text-slate-500">Chaque changement est noté dans l'historique. « Payée » ou « Annulée » retire la relance prévue.</p>
                <button type="submit" class="btn-primary w-full !py-3.5">Enregistrer</button>
            </form>
            <div class="flex justify-end">
                <x-admin.delete-button :action="route('admin.registrations.destroy', $r)" label="Supprimer l'inscription" />
            </div>
        </div>
    </div>
</x-layouts.admin>
