@extends('errors.layout')
@section('code', '429')
@section('title', 'Trop de tentatives')
@section('message', 'Par sécurité, attendez une minute avant de réessayer.')
@section('actions')
    <a href="{{ url()->previous() }}" class="btn btn-primaire">Revenir en arrière</a>
@endsection
