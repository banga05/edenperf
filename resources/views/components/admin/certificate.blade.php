@props(['registration'])
@php
    $r = $registration;
    $canAct = auth()->user()->can('inscriptions-traiter');
    $first = \Illuminate\Support\Str::before(trim($r->name), ' ');
@endphp
<x-admin.section {{ $attributes }} title="Attestation" icon="academic" :intro="$r->certificate_sent_at ? 'Envoyée le '.$r->certificate_sent_at->timezone('Africa/Dakar')->translatedFormat('j M Y') : ($r->certificate_number ? 'N° '.$r->certificate_number : 'Attestation de participation (PDF)')">
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.certificates.pdf', $r) }}" target="_blank" rel="noopener" class="btn-outline !px-3 !py-2 text-xs"><x-icon name="eye" class="size-4" /> Aperçu PDF</a>
        @if ($canAct)
            @if ($r->email)
                <form method="POST" action="{{ route('admin.certificates.send', $r) }}">@csrf
                    <button class="btn-primary !px-3 !py-2 text-xs"><x-icon name="mail" class="size-4" /> {{ $r->certificate_sent_at ? 'Renvoyer' : 'Envoyer' }} par e-mail</button></form>
            @endif
            @php
                $link = \App\Support\Certificates::downloadUrl($r);
                $msg = "Bonjour {$first},\n\nFélicitations pour la formation « {$r->training->title} » ! Voici votre attestation de participation (PDF) :\n{$link}\n\nÀ bientôt,\n".\App\Models\Setting::get('company_name');
            @endphp
            <a href="{{ $r->whatsappUrl() }}?text={{ rawurlencode($msg) }}" target="_blank" rel="noopener" class="btn-outline !px-3 !py-2 text-xs"><x-icon name="whatsapp" class="size-4 text-[#25D366]" /> Par WhatsApp</a>
        @endif
    </div>
    @if ($r->certificate_number)
        <p class="mt-3 text-xs text-slate-500">N° {{ $r->certificate_number }} · <a href="{{ \App\Support\Certificates::verifyUrl($r) }}" target="_blank" rel="noopener" class="underline">page de vérification</a></p>
    @endif
</x-admin.section>
