<?php

namespace App\Support;

final class Format
{
    public static function bytes(int|float|null $bytes, int $precision = 1): string
    {
        if ($bytes === null) {
            return '—';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return number_format($bytes, $i === 0 ? 0 : $precision, ',', '.').' '.$units[$i];
    }

    public static function date(?int $timestamp): string
    {
        return $timestamp ? date('d/m/Y H:i', $timestamp) : '—';
    }
}
