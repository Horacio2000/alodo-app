@extends('errors.layout')
@section('code', '503')
@section('title', 'Alodo revient vite')
@section('message', 'Nous faisons une mise à jour. Réessayez dans quelques minutes.')
@section('actions')
    <a href="{{ url('/') }}" class="btn btn-primaire">Réessayer</a>
@endsection
