<x-mail::message>
# {{ $registration->status === 'attente' ? "Liste d'attente" : 'Nouvelle inscription' }} : {{ $registration->training->title }}

**{{ $registration->name }}**@if ($registration->company) — {{ $registration->company }}@endif

- Session : {{ $registration->session ? $registration->session->datesLabel().($registration->session->schedule ? ' ('.$registration->session->schedule.')' : '') : 'pas de date choisie (intéressé par une prochaine session)' }}
- Participants : {{ $registration->participants }}
- Téléphone / WhatsApp : {{ $registration->phone }}
@if ($registration->email)
- E-mail : {{ $registration->email }}
@endif
@if ($registration->level)
- Niveau : {{ \App\Models\Training::LEVELS[$registration->level] ?? $registration->level }}
@endif
@if ($registration->status === 'attente')

**La session est complète** : l'inscription a été placée en liste d'attente.
@endif

@if ($registration->message)
**Message :**

{{ $registration->message }}
@endif

<x-mail::button :url="$registration->whatsappUrl()" color="success">
Répondre sur WhatsApp
</x-mail::button>

Reçue le {{ $registration->created_at->timezone('Africa/Dakar')->format('d/m/Y à H:i') }} (inscription n° {{ $registration->id }}).
</x-mail::message>
