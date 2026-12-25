@extends('errors.layout')

@section('code', '403')
@section('title', 'Zugriff verweigert')
@section('message', ($exception && $exception->getMessage()) ? $exception->getMessage() : 'Du hast nicht die erforderlichen Berechtigungen, um diesen Bereich oder dieses Thema aufzurufen. Melde dich ggf. mit einem berechtigten Benutzerkonto an.')

@section('extra_actions')
    <a href="/login" class="btn btn-secondary">Anmelden</a>
@endsection
