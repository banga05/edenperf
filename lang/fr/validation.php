<?php

// Messages de validation en français (sous-ensemble utilisé par le site)
return [
    'accepted' => 'Le champ :attribute doit être accepté.',
    'array' => 'Le champ :attribute est invalide.',
    'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
    'in' => 'La valeur choisie pour :attribute est invalide.',
    'integer' => 'Le champ :attribute doit être un nombre entier.',
    'max' => [
        'numeric' => 'Le champ :attribute ne doit pas dépasser :max.',
        'string' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
        'array' => 'Le champ :attribute ne doit pas contenir plus de :max éléments.',
        'file' => 'Le fichier :attribute ne doit pas dépasser :max Ko.',
    ],
    'min' => [
        'numeric' => 'Le champ :attribute doit être au moins :min.',
        'string' => 'Le champ :attribute doit contenir au moins :min caractères.',
        'array' => 'Le champ :attribute doit contenir au moins :min éléments.',
        'file' => 'Le fichier :attribute doit faire au moins :min Ko.',
    ],
    'regex' => 'Le format du champ :attribute est invalide.',
    'required' => 'Le champ :attribute est obligatoire.',
    'string' => 'Le champ :attribute doit être un texte.',
    'numeric' => 'Le champ :attribute doit être un nombre.',
    'unique' => 'Cette valeur de :attribute est déjà utilisée.',
    'confirmed' => 'La confirmation du champ :attribute ne correspond pas.',
    'image' => 'Le champ :attribute doit être une image.',
    'mimes' => 'Le fichier :attribute doit être de type : :values.',
    'date' => 'Le champ :attribute doit être une date valide.',
    'boolean' => 'Le champ :attribute doit être vrai ou faux.',
    'url' => 'Le champ :attribute doit être une adresse web valide.',

    'between' => [
        'numeric' => 'Le champ :attribute doit être entre :min et :max.',
        'string' => 'Le champ :attribute doit contenir entre :min et :max caractères.',
        'array' => 'Le champ :attribute doit contenir entre :min et :max éléments.',
        'file' => 'Le fichier :attribute doit faire entre :min et :max Ko.',
    ],
    'size' => [
        'array' => 'Le champ :attribute doit contenir :size éléments.',
        'string' => 'Le champ :attribute doit contenir :size caractères.',
        'numeric' => 'Le champ :attribute doit valoir :size.',
        'file' => 'Le fichier :attribute doit faire :size Ko.',
    ],
    'current_password' => 'Le mot de passe actuel est incorrect.',
    'different' => 'Les champs :attribute et :other doivent être différents.',
    'required_with' => 'Le champ :attribute est obligatoire quand :values est rempli.',
    'uploaded' => "Le fichier :attribute n'a pas pu être envoyé (trop lourd ?).",

    'attributes' => [],
];
