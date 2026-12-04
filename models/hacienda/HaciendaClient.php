<?php

namespace models\hacienda;

class HaciendaClient
{
    private const AMBIENTES = array(
        'staging' => array(
            'idp' => 'https://idp.comprobanteselectronicos.go.cr/auth/realms/rut-stag',
            'client_id' => 'api-stag',
            'api' => 'https://api-sandbox.comprobanteselectronicos.go.cr/recepcion/v1',
        ),
        'production' => array(
            'idp' => 'https://idp.comprobanteselectronicos.go.cr/auth/realms/rut',
            'client_id' => 'api-prod',
            'api' => 'https://api.comprobanteselectronicos.go.cr/recepcion/v1',
        ),
    );

    public static function token($ambiente, $usuario, $password)
    {
        $cfg = self::config($ambiente);
        $body = http_build_query(array(
            'grant_type' => 'password',
            'client_id' => $cfg['client_id'],
            'username' => $usuario,
            'password' => $password,
        ));
        $response = self::request('POST', $cfg['idp'] . '/protocol/openid-connect/token', array(
            'Content-Type: application/x-www-form-urlencoded',
        ), $body);
        $json = json_decode($response['body'], true);
        if ($response['status'] !== 200 || empty($json['access_token'])) {
            $detail = $json['error_description'] ?? $json['error'] ?? ('HTTP ' . $response['status']);
            return array('estado' => false, 'error' => 'No se pudo autenticar con Hacienda: ' . $detail);
        }
        return array('estado' => true, 'token' => $json['access_token'], 'expires_in' => (int) ($json['expires_in'] ?? 0));
    }

    public static function enviar($ambiente, $token, array $comprobante, $signedXml)
    {
        $cfg = self::config($ambiente);
        $payload = array(
            'clave' => $comprobante['clave'],
            'fecha' => $comprobante['fecha'],
            'emisor' => array(
                'tipoIdentificacion' => $comprobante['emisor_tipo'],
                'numeroIdentificacion' => $comprobante['emisor_numero'],
            ),
            'comprobanteXml' => base64_encode($signedXml),
        );
        if (!empty($comprobante['receptor_tipo']) && !empty($comprobante['receptor_numero'])) {
            $payload['receptor'] = array(
                'tipoIdentificacion' => $comprobante['receptor_tipo'],
                'numeroIdentificacion' => $comprobante['receptor_numero'],
            );
        }
        $response = self::request('POST', $cfg['api'] . '/recepcion', array(
            'Authorization: bearer ' . $token,
            'Content-Type: application/json',
        ), json_encode($payload));
        return array(
            'estado' => $response['status'] >= 200 && $response['status'] < 300,
            'status' => $response['status'],
            'body' => $response['body'],
            'location' => $response['location'] ?? null,
        );
    }

    public static function consultar($ambiente, $token, $clave)
    {
        $cfg = self::config($ambiente);
        $response = self::request('GET', $cfg['api'] . '/recepcion/' . rawurlencode($clave), array(
            'Authorization: bearer ' . $token,
        ));
        $json = json_decode($response['body'], true);
        $mensaje = null;
        if (!empty($json['respuesta-xml'])) {
            $mensaje = base64_decode($json['respuesta-xml'], true);
            if ($mensaje === false) $mensaje = null;
        }
        return array(
            'estado' => $response['status'] === 200,
            'status' => $response['status'],
            'data' => is_array($json) ? $json : null,
            'mensaje' => $mensaje,
            'body' => $response['body'],
        );
    }

    public static function config($ambiente)
    {
        return self::AMBIENTES[$ambiente] ?? self::AMBIENTES['staging'];
    }

    private static function request($method, $url, array $headers, $body = null)
    {
        $curl = curl_init($url);
        curl_setopt_array($curl, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT => 45,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ));
        if ($body !== null) curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        $raw = curl_exec($curl);
        $error = curl_error($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $headerSize = (int) curl_getinfo($curl, CURLINFO_HEADER_SIZE);
        $location = null;
        if ($raw !== false) {
            $head = substr($raw, 0, $headerSize);
            if (preg_match('/^Location:\s*(.+)$/mi', $head, $m)) $location = trim($m[1]);
            $raw = substr($raw, $headerSize);
        }
        curl_close($curl);
        if ($raw === false) throw new \RuntimeException('Error de conexión con Hacienda: ' . $error);
        return array('status' => $status, 'body' => $raw, 'location' => $location);
    }
}
