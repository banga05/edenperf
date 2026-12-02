<x-mail::message>
# Bienvenue {{ \Illuminate\Support\Str::before($user->name, ' ') }} !

{{ $inviter ? $inviter->name.' vous a créé' : 'Un compte vous a été créé' }} un accès au **back-office d'Eden Performances** ({{ $user->roleLabel() }}).

Pour l'activer, choisissez votre mot de passe :

<x-mail::button :url="$url">
Choisir mon mot de passe
</x-mail::button>

Ce lien est valable {{ $hours }} heures. Ensuite, vous vous connecterez avec votre e-mail **{{ $user->email }}** sur {{ route('login') }}.

Si vous n'attendiez pas cette invitation, ignorez simplement cet e-mail.
</x-mail::message>
