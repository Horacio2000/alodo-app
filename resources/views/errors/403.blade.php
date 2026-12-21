@extends('errors.layout')
@section('code', '403')
@section('title', 'Accès refusé')
@section('message', "Cette page est réservée à d'autres membres ou à un autre rôle du groupe. Si vous pensez que c'est une erreur, demandez au président du groupe.")
@section('actions')
    <a href="{{ route('dashboard') }}" class="btn btn-primaire">Mon tableau de bord</a>
    <a href="{{ url('/') }}" class="btn btn-contour">Accueil</a>
@endsection
