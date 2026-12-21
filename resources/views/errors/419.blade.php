@extends('errors.layout')
@section('code', '419')
@section('title', 'Page expirée')
@section('message', "Cette page est restée ouverte trop longtemps. Reconnectez-vous, puis refaites votre saisie : elle n'a pas été enregistrée.")
@section('actions')
    <a href="{{ route('login') }}" class="btn btn-primaire">Me reconnecter</a>
@endsection
