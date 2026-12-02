@extends('errors.layout')
@section('title', 'Accès non autorisé')
@section('code', '403')
@section('heading', 'Accès non autorisé')
@section('message', "Votre compte n'a pas accès à cette partie du back-office. Si vous en avez besoin, demandez à un administrateur de l'ajouter à vos droits.")
@section('actions')
    @auth
        <a href="{{ route('admin.dashboard') }}" class="btn-primary">Retour au tableau de bord</a>
    @else
        <a href="{{ route('home') }}" class="btn-primary">Retour à l'accueil</a>
    @endauth
@endsection
