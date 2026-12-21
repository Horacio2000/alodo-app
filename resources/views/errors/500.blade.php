@extends('errors.layout')
@section('code', '500')
@section('title', 'Un problème est survenu')
@section('message', "Alodo a rencontré une erreur. Rien n'a été perdu de ce qui était déjà enregistré. Réessayez dans quelques instants.")
@section('actions')
    <a href="{{ url('/') }}" class="btn btn-primaire">Retour à l'accueil</a>
@endsection
