@extends('errors.layout')
@section('code', '404')
@section('title', 'Page introuvable')
@section('message', "Cette page n'existe pas ou a été déplacée. Vérifiez l'adresse, ou repartez de l'accueil.")
@section('actions')
    <a href="{{ url('/') }}" class="btn btn-primaire">Retour à l'accueil</a>
    <a href="{{ route('dashboard') }}" class="btn btn-contour">Mon tableau de bord</a>
@endsection
