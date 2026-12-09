<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /**
     * Découpage des listes « un point par ligne » du back-office.
     * Un texte collé depuis un terminal remplace parfois les retours à la ligne
     * par une longue suite d'espaces : 3 espaces ou plus comptent aussi comme un retour à la ligne.
     */
    protected const LIST_LINES = '/\r\n|\r|\n|[ \t\x{00A0}]{3,}/u';
}
