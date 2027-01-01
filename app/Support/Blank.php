<?php

namespace App\Support;

/**
 * Canonical empty shapes for nested clinical data, so the API always returns
 * complete structures (the UI binds to every key) and stored nulls become ''.
 */
class Blank
{
    public static function eyes(mixed $v): array
    {
        return ['OD' => $v, 'OS' => $v];
    }

    public static function triage(): array
    {
        $va = ['scDist' => '', 'ccDist' => '', 'ph' => '', 'nearSc' => '', 'nearCc' => ''];

        return [
            'vitals' => ['bp' => '', 'pulse' => '', 'temp' => '', 'spo2' => '', 'rbs' => '', 'weight' => ''],
            'va' => self::eyes($va),
            'pupils' => self::eyes(['size' => '', 'reaction' => 'Brisk']),
            'colorVision' => self::eyes('Not tested'),
            'confrontation' => self::eyes('Full'),
            'autoref' => self::eyes(['sph' => '', 'cyl' => '', 'axis' => '']),
            'kerato' => self::eyes(['k1' => '', 'k2' => '', 'axis' => '']),
            'amsler' => self::eyes('Not tested'),
        ];
    }

    public static function slit(): array
    {
        return self::eyes(['lids' => '', 'conjunctiva' => '', 'cornea' => '', 'ac' => '', 'iris' => '', 'lens' => '', 'other' => '']);
    }

    public static function fundus(): array
    {
        return self::eyes(['media' => '', 'disc' => '', 'cdr' => '', 'macula' => '', 'vessels' => '', 'periphery' => '', 'other' => '']);
    }

    public static function refraction(): array
    {
        return self::eyes(['sph' => '', 'cyl' => '', 'axis' => '', 'add' => '', 'va' => '']);
    }

    /** Overlay stored values on a default structure; null/missing values keep the default. */
    public static function fill(array $defaults, ?array $stored): array
    {
        foreach ($defaults as $k => $d) {
            if (! is_array($stored) || ! array_key_exists($k, $stored) || $stored[$k] === null) {
                continue;
            }
            $defaults[$k] = is_array($d) && is_array($stored[$k]) ? self::fill($d, $stored[$k]) : $stored[$k];
        }

        return $defaults;
    }

    public static function num(?float $v): string
    {
        return $v === null ? '' : rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
    }
}
