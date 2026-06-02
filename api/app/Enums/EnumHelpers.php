<?php

namespace App\Enums;

use Str;
use Exception;

trait EnumHelpers
{
    public static function get(): array
    {
        return array_combine(self::names(), self::values());
    }

    public static function names(): array
    {
        return array_column(self::cases(), 'name');
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function getByName($name)
    {
        $case = collect(self::cases())->first(function ($case) use ($name) {
            return Str::lower($case->name) === Str::lower($name);
        });

        if (!$case) {
            return throw new Exception("{$name} is not a valid backing value for enum " . self::class);
        }

        return $case->value;
    }

    public static function getByValue($value)
    {
        $case = collect(self::cases())->first(function ($case) use ($value) {
            return Str::lower($case->value) === Str::lower($value);
        });

        if (!$case) {
            return throw new Exception("{$value} is not a valid backing value for enum " . self::class);
        }

        return $case;
    }
}
