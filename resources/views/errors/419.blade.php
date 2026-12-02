@extends('errors.layout')
@section('title', 'Page expirée')
@section('code', '419')
@section('heading', 'Page expirée')
@section('message', 'La page est restée ouverte trop longtemps. Revenez en arrière, actualisez la page et recommencez.')
@section('actions')
    <a href="javascript:history.back()" class="btn-primary">Revenir en arrière</a>
@endsection
