@extends('layouts.acp')

@section('title', 'Gruppenvergleich')

@section('content')
    <div class="space-y-4">
        <form method="GET" action="{{ route('acp.groups.compare') }}" class="rounded-[6px] bg-white border border-[#e5edf5] p-4 flex flex-wrap items-end gap-3">
            <div>
                <label for="compare-group-a" class="block text-[12px] font-medium text-[#50617a] mb-1">Gruppe A</label>
                <select id="compare-group-a" name="group_a" class="obb-input min-w-[200px]">
                    @foreach ($groups as $g)
                        <option value="{{ $g->id }}" @selected($groupA && $groupA->id === $g->id)>{{ $g->title }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="compare-group-b" class="block text-[12px] font-medium text-[#50617a] mb-1">Gruppe B</label>
                <select id="compare-group-b" name="group_b" class="obb-input min-w-[200px]">
                    @foreach ($groups as $g)
                        <option value="{{ $g->id }}" @selected($groupB && $groupB->id === $g->id)>{{ $g->title }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="acp-btn-primary">Vergleichen</button>
            <a href="{{ route('acp.groups.index') }}" class="acp-btn-secondary ml-auto">Zurück zu Gruppen</a>
        </form>

        <div class="rounded-[6px] bg-white border border-[#e5edf5] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-[13px]">
                    <thead>
                        <tr class="bg-[#f8fafd] border-b border-[#e5edf5] text-[12px] font-semibold text-[#50617a]">
                            <th class="px-4 py-3">Berechtigung</th>
                            <th class="px-4 py-3">{{ $groupA?->title ?? 'Gruppe A' }}</th>
                            <th class="px-4 py-3">{{ $groupB?->title ?? 'Gruppe B' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf2f7]">
                        @foreach ($rows as $row)
                            <tr class="{{ $row['diff'] ? 'bg-[#fffbeb]/60' : '' }}">
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-[#061b31]">{{ $row['meta']['label'] ?? $row['key'] }}</div>
                                    <code class="text-[11px]">{{ $row['key'] }}</code>
                                </td>
                                <td class="px-4 py-2.5">
                                    <x-status-badge :variant="$row['a'] === 'allow' ? 'success' : ($row['a'] === 'deny' ? 'danger' : 'neutral')">
                                        {{ $row['a'] }}
                                    </x-status-badge>
                                </td>
                                <td class="px-4 py-2.5">
                                    <x-status-badge :variant="$row['b'] === 'allow' ? 'success' : ($row['b'] === 'deny' ? 'danger' : 'neutral')">
                                        {{ $row['b'] }}
                                    </x-status-badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
