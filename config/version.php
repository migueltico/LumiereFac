<?php

namespace config;

final class version
{
    /** Versión actual del sistema. No cambiar sin una instrucción explícita. */
    public const CURRENT = '2.0.0';

    public static function label(): string
    {
        return 'v' . self::CURRENT;
    }

    public static function fullLabel(): string
    {
        return 'Lumiere ' . self::label();
    }
}
