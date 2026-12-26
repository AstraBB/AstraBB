@extends('layouts.astra')

@section('title', 'Neue PN schreiben – '.($obbSettings['board_title'] ?? 'AstraBB 1.0.0'))

@section('content')
    <form method="POST" action="{{ route('pm.store') }}">
        @csrf
        <table class="obb-table">
            <thead>
                <tr class="obb-tabletitle">
                    <th colspan="2" class="px-2 py-1 text-left">Neue Private Nachricht senden</th>
                </tr>
            </thead>
            <tbody>
                <tr class="obb-tablea">
                    <td class="px-2 py-1.5 w-36 font-bold">Empfänger:</td>
                    <td class="px-2 py-1.5">
                        <input type="text" name="recipient" value="{{ old('recipient', $to) }}" required placeholder="Benutzername..." class="obb-input w-full">
                    </td>
                </tr>
                <tr class="obb-tableb">
                    <td class="px-2 py-1.5 font-bold">Betreff:</td>
                    <td class="px-2 py-1.5">
                        <input type="text" name="subject" value="{{ old('subject', $subject) }}" required class="obb-input w-full">
                    </td>
                </tr>
                <tr class="obb-tablea">
                    <td class="px-2 py-1.5 align-top font-bold">Nachricht:</td>
                    <td class="px-2 py-1.5">
                        <x-astra-editor
                            id="pm-body"
                            name="body"
                            :value="old('body', $body)"
                            :rows="8"
                            :required="true"
                            toolset="forum"
                            :showPreview="true"
                            placeholder="Schreibe deine Private Nachricht …"
                        />
                    </td>
                </tr>
                <tr class="obb-tableb">
                    <td colspan="2" class="px-2 py-2 text-center">
                        <button type="submit" class="obb-btn">Nachricht senden</button>
                        <a href="{{ route('pm.index') }}" class="obb-btn">Abbrechen</a>
                    </td>
                </tr>
            </tbody>
        </table>
    </form>
@endsection
