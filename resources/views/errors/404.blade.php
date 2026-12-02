@extends('errors.layout')
@section('title', 'Page introuvable')
@section('code', '404')
@section('heading', 'Page introuvable')
@section('message', "Cette page n'existe pas ou a été déplacée.")
@section('actions')
    <a href="{{ route('home') }}" class="btn-primary">Retour à l'accueil</a>
    <a href="{{ route('contact') }}" class="btn-outline">Nous contacter</a>
@endsection
