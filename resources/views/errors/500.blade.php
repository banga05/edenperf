@extends('errors.layout')
@section('title', 'Erreur')
@section('code', '500')
@section('heading', 'Un problème est survenu')
@section('message', 'Nous avons été prévenus et corrigeons au plus vite. Vous pouvez aussi nous écrire sur WhatsApp.')
@section('actions')
    <a href="/" class="btn-primary">Retour à l'accueil</a>
@endsection
