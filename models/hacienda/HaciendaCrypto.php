<?php

namespace models\hacienda;

class HaciendaCrypto
{
    private const CIPHER = 'aes-256-cbc';

    public static function encrypt($plain)
    {
        $key = self::key();
        $iv = random_bytes(16);
        $cipher = openssl_encrypt((string) $plain, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) throw new \RuntimeException('No se pudo cifrar el dato sensible.');
        return base64_encode($iv . $cipher);
    }

    public static function decrypt($encoded)
    {
        $raw = base64_decode((string) $encoded, true);
        if ($raw === false || strlen($raw) < 17) throw new \RuntimeException('Dato cifrado inválido.');
        $iv = substr($raw, 0, 16);
        $cipher = substr($raw, 16);
        $plain = openssl_decrypt($cipher, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv);
        if ($plain === false) throw new \RuntimeException('No se pudo descifrar el dato sensible.');
        return $plain;
    }

    private static function key()
    {
        $raw = getenv('LUMIERE_FE_KEY');
        if (!$raw && defined('LUMIERE_FE_KEY')) $raw = LUMIERE_FE_KEY;
        if (!$raw && isset($GLOBALS['LUMIERE_FE_KEY'])) $raw = $GLOBALS['LUMIERE_FE_KEY'];
        if (!$raw) {
            // Clave local derivada del secreto de base de datos. En producción se
            // debe definir LUMIERE_FE_KEY en el entorno.
            $raw = (string) ($GLOBALS['DB_PASS'] ?? '') . '|lumiere-fe-v4.4';
        }
        return hash('sha256', $raw, true);
    }
}
