@extends('errors.layout')

@section('code', '404')
@section('title', 'Seite nicht gefunden')
@section('message', 'Das gesuchte Thema, Forum oder Benutzerprofil existiert nicht mehr oder wurde verschoben. Über die Forensuche findest du die gewünschten Inhalte schnell wieder.')

@section('extra_actions')
    <a href="/search" class="btn btn-secondary">Forensuche öffnen</a>
@endsection
