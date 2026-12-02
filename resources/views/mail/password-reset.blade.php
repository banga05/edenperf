<x-mail::message>
# Nouveau mot de passe

Bonjour {{ \Illuminate\Support\Str::before($user->name, ' ') }},

Vous avez demandé à changer le mot de passe de votre accès au back-office d'Eden Performances.

<x-mail::button :url="$url">
Choisir un nouveau mot de passe
</x-mail::button>

Ce lien est valable {{ $hours }} heures. Si vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail : votre mot de passe actuel reste valable.
</x-mail::message>
