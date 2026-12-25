<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

class HumanDate
{
    public static function text(CarbonInterface|string|null $value, bool $withTime = true): string
    {
        if ($value === null) {
            return '–';
        }

        $dt = $value instanceof CarbonInterface ? $value : Carbon::parse($value);
        $classic = Setting::getValue('date_format_style', 'human') === 'classic';

        if ($classic) {
            return $withTime ? $dt->format('d.m.Y, H:i') . ' Uhr' : $dt->format('d.m.Y');
        }

        $now = now();
        $diffSeconds = $dt->diffInSeconds($now, false);

        if ($diffSeconds >= 0 && $diffSeconds < 60) {
            return 'Gerade eben';
        }

        if ($diffSeconds >= 60 && $diffSeconds < 3600) {
            $mins = (int) floor($diffSeconds / 60);

            return $mins === 1 ? 'Vor 1 Minute' : "Vor {$mins} Minuten";
        }

        if ($dt->isToday()) {
            return $withTime ? 'Heute, ' . $dt->format('H:i') . ' Uhr' : 'Heute';
        }

        if ($dt->isYesterday()) {
            return $withTime ? 'Gestern, ' . $dt->format('H:i') . ' Uhr' : 'Gestern';
        }

        if ($diffSeconds >= 0 && $diffSeconds < 86400 * 6) {
            $days = (int) floor($diffSeconds / 86400);

            return $days === 1 ? 'Vor 1 Tag' : "Vor {$days} Tagen";
        }

        if ($dt->year === $now->year) {
            $months = [1 => 'Jan.', 2 => 'Feb.', 3 => 'März', 4 => 'Apr.', 5 => 'Mai', 6 => 'Juni', 7 => 'Juli', 8 => 'Aug.', 9 => 'Sep.', 10 => 'Okt.', 11 => 'Nov.', 12 => 'Dez.'];
            $dateStr = $dt->day . '. ' . ($months[$dt->month] ?? $dt->format('m.'));

            return $withTime ? $dateStr . ', ' . $dt->format('H:i') . ' Uhr' : $dateStr;
        }

        return $withTime ? $dt->format('d.m.Y, H:i') . ' Uhr' : $dt->format('d.m.Y');
    }

    public static function exact(CarbonInterface|string|null $value): string
    {
        if ($value === null) {
            return '';
        }

        $dt = $value instanceof CarbonInterface ? $value : Carbon::parse($value);

        return $dt->format('d.m.Y, H:i') . ' Uhr';
    }

    public static function html(CarbonInterface|string|null $value, bool $withTime = true, string $class = ''): HtmlString
    {
        if ($value === null) {
            return new HtmlString('<span>–</span>');
        }

        $dt = $value instanceof CarbonInterface ? $value : Carbon::parse($value);
        $label = e(static::text($dt, $withTime));
        $exact = e(static::exact($dt));
        $iso = e($dt->toIso8601String());
        $cls = $class !== '' ? ' class="' . e($class) . '"' : '';

        return new HtmlString("<time datetime=\"{$iso}\" title=\"{$exact}\"{$cls}>{$label}</time>");
    }
}
