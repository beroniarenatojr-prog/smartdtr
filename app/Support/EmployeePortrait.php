<?php

namespace App\Support;

class EmployeePortrait
{
    /**
     * @var array<string, true>
     */
    private const MALE = [
        'jayzyl' => true,
        'jc' => true,
        'kenneth' => true,
        'joshua' => true,
    ];

    /**
     * Names the ending rule would miss.
     *
     * @var array<string, true>
     */
    private const FEMALE = [
        'elizanderi' => true,
        'florence' => true,
        'gerryvale' => true,
        'haide' => true,
        'janice' => true,
        'jennefer' => true,
        'jennifer' => true,
        'jenny' => true,
        'jolly' => true,
        'kathleen' => true,
        'khrysolite' => true,
        'liezl' => true,
        'ma' => true,
        'mary' => true,
        'marycar' => true,
        'milagros' => true,
        'mirasol' => true,
        'precious' => true,
        'sally' => true,
        'sheryl' => true,
        'sunday' => true,
        'windy' => true,
        'joyce' => true,
        'faith' => true,
        'pearl' => true,
        'grace' => true,
        'rose' => true,
        'iris' => true,
        'ruth' => true,
        'beatrice' => true,
    ];

    public static function sex(?string $recorded, string $name): string
    {
        $recorded = self::normalize($recorded);
        if ($recorded !== null) {
            return $recorded;
        }

        $first = mb_strtolower(trim(strtok(trim($name), ' ') ?: ''));
        $first = rtrim($first, '.');

        if ($first === '') {
            return 'male';
        }

        if (isset(self::MALE[$first])) {
            return 'male';
        }

        if (isset(self::FEMALE[$first])) {
            return 'female';
        }

        if (preg_match('/(ia|ie|ee|lyn|line|ine|elle|anne|ann|ette|rose|mae|joy|belle|eth|ice|a)$/u', $first)) {
            return 'female';
        }

        return 'male';
    }

    private static function normalize(?string $value): ?string
    {
        $value = mb_strtolower(trim((string) $value));

        if ($value === '') {
            return null;
        }

        if (str_contains($value, 'female') || $value === 'f') {
            return 'female';
        }

        if (str_contains($value, 'male') || $value === 'm') {
            return 'male';
        }

        return null;
    }
}
