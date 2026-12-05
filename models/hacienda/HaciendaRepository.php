<?php

namespace models\hacienda;

use config\conexion;

class HaciendaRepository
{
    /** La emisión electrónica queda desactivada; Hacienda solo guarda datos para el XML manual. */
    public const FE_ENABLED = false;

    private $con;

    public function __construct()
    {
        $this->con = new conexion();
    }

    public function config()
    {
        $row = $this->con->SQR_ONEROW("SELECT * FROM fe_config WHERE idfeconfig = 1");
        return $row['data'] ?? array();
    }

    public function xmlDefaults()
    {
        $config = $this->config();
        $raw = (string) ($config['xml_defaults_json'] ?? '');
        $data = $raw !== '' ? json_decode($raw, true) : array();
        if (!is_array($data)) $data = array();
        return array(
            'emisor' => is_array($data['emisor'] ?? null) ? $data['emisor'] : array(),
            'receptor' => is_array($data['receptor'] ?? null) ? $data['receptor'] : array(),
            'factura' => is_array($data['factura'] ?? null) ? $data['factura'] : array(),
        );
    }

    public function saveXmlDefaults(array $data)
    {
        $limpio = array(
            'emisor' => array(),
            'receptor' => array(),
            'factura' => array(),
        );
        foreach ($limpio as $grupo => $vacio) {
            foreach (($data[$grupo] ?? array()) as $campo => $valor) {
                $campo = preg_replace('/[^a-z0-9_]/i', '', (string) $campo);
                if ($campo === '') continue;
                $limpio[$grupo][$campo] = mb_substr(trim((string) $valor), 0, 250, 'UTF-8');
            }
        }
        return $this->con->SQ(
            "UPDATE fe_config SET xml_defaults_json = :json WHERE idfeconfig = 1",
            array(':json' => json_encode($limpio, JSON_UNESCAPED_UNICODE))
        );
    }

    public function saveConfig(array $data, $usuario = 0)
    {
        $config = $this->config();
        $password = $config['password_encrypted'] ?? null;
        if (!empty($data['password_hacienda'])) {
            $password = HaciendaCrypto::encrypt($data['password_hacienda']);
        }
        $sql = "UPDATE fe_config SET ambiente = :ambiente, habilitado = :habilitado,
                envio_manual = :manual, envio_automatico = :automatico,
                razon_social = :razon_social, cedula_juridica = :cedula,
                tipo_identificacion = :tipo_identificacion, nombre_comercial = :nombre_comercial,
                telefono = :telefono, correo = :correo,
                proveedor_sistemas = :proveedor, codigo_actividad = :actividad,
                cabys_envio = :cabys_envio, concepto_envio = :concepto_envio, tarifa_iva_envio = :tarifa_iva_envio,
                sucursal = :sucursal, terminal = :terminal,
                provincia = :provincia, canton = :canton, distrito = :distrito, barrio = :barrio,
                otras_senas = :senas, usuario_hacienda = :usuario, password_encrypted = :password,
                modificado_por = :modificado WHERE idfeconfig = 1";
        return $this->con->SQ($sql, array(
            ':ambiente' => $data['ambiente'] === 'production' ? 'production' : 'staging',
            ':habilitado' => !empty($data['habilitado']) ? 1 : 0,
            ':manual' => !empty($data['envio_manual']) ? 1 : 0,
            ':automatico' => !empty($data['envio_automatico']) ? 1 : 0,
            ':razon_social' => trim((string) ($data['razon_social'] ?? '')) ?: null,
            ':cedula' => trim((string) ($data['cedula_juridica'] ?? '')) ?: null,
            ':tipo_identificacion' => trim((string) ($data['tipo_identificacion'] ?? '')) ?: null,
            ':nombre_comercial' => trim((string) ($data['nombre_comercial'] ?? '')) ?: null,
            ':telefono' => trim((string) ($data['telefono'] ?? '')) ?: null,
            ':correo' => trim((string) ($data['correo'] ?? '')) ?: null,
            ':proveedor' => trim((string) ($data['proveedor_sistemas'] ?? 'Lumiere')) ?: 'Lumiere',
            ':actividad' => trim((string) ($data['codigo_actividad'] ?? '')),
            ':cabys_envio' => preg_replace('/\D+/', '', (string) ($data['cabys_envio'] ?? '')) ?: null,
            ':concepto_envio' => trim((string) ($data['concepto_envio'] ?? '')) ?: null,
            ':tarifa_iva_envio' => max(0, min(100, (float) ($data['tarifa_iva_envio'] ?? 0))),
            ':sucursal' => str_pad(trim((string) ($data['sucursal'] ?? '001')), 3, '0', STR_PAD_LEFT),
            ':terminal' => str_pad(trim((string) ($data['terminal'] ?? '00001')), 5, '0', STR_PAD_LEFT),
            ':provincia' => trim((string) ($data['provincia'] ?? '1')),
            ':canton' => trim((string) ($data['canton'] ?? '01')),
            ':distrito' => trim((string) ($data['distrito'] ?? '01')),
            ':barrio' => trim((string) ($data['barrio'] ?? '')) ?: null,
            ':senas' => trim((string) ($data['otras_senas'] ?? '')) ?: null,
            ':usuario' => trim((string) ($data['usuario_hacienda'] ?? '')) ?: null,
            ':password' => $password,
            ':modificado' => (int) $usuario,
        ));
    }

    public function certificados()
    {
        return $this->con->SQND("SELECT idcertificado, alias, archivo_nombre, serial_number, emisor, valido_desde, valido_hasta, activo, creado_el FROM fe_certificados ORDER BY creado_el DESC")['data'] ?? array();
    }

    public function certificadoActivo()
    {
        $row = $this->con->SQR_ONEROW("SELECT * FROM fe_certificados WHERE activo = 1 ORDER BY creado_el DESC LIMIT 1");
        return $row['data'] ?? null;
    }

    public function guardarCertificado($p12, $pin, $alias, $archivo, $usuario = 0)
    {
        if (!openssl_pkcs12_read($p12, $bundle, $pin)) {
            return array('estado' => false, 'error' => 'No se pudo abrir el .p12 con el PIN indicado.');
        }
        $parsed = openssl_x509_parse($bundle['cert']);
        if (!$parsed) return array('estado' => false, 'error' => 'El certificado no es válido.');
        $this->con->SQ("UPDATE fe_certificados SET activo = 0", array());
        $insert = $this->con->SQ(
            "INSERT INTO fe_certificados (alias, archivo_nombre, p12_encrypted, pin_encrypted, serial_number, emisor, valido_desde, valido_hasta, activo, creado_por)
             VALUES (:alias, :archivo, :p12, :pin, :serial, :emisor, :desde, :hasta, 1, :usuario)",
            array(
                ':alias' => $alias ?: 'Certificado Hacienda',
                ':archivo' => $archivo,
                ':p12' => HaciendaCrypto::encrypt($p12),
                ':pin' => HaciendaCrypto::encrypt($pin),
                ':serial' => (string) ($parsed['serialNumber'] ?? ''),
                ':emisor' => $this->issuer($parsed),
                ':desde' => date('Y-m-d H:i:s', (int) $parsed['validFrom_time_t']),
                ':hasta' => date('Y-m-d H:i:s', (int) $parsed['validTo_time_t']),
                ':usuario' => (int) $usuario,
            )
        );
        if (($insert['error'] ?? '00000') !== '00000') {
            return array('estado' => false, 'error' => 'No se pudo guardar el certificado.');
        }
        return array('estado' => true, 'idcertificado' => (int) $this->con->con->lastInsertId());
    }

    public function activarCertificado($id, $activo = 1)
    {
        if ($activo) $this->con->SQ("UPDATE fe_certificados SET activo = 0", array());
        return $this->con->SQ("UPDATE fe_certificados SET activo = :activo WHERE idcertificado = :id", array(':activo' => $activo ? 1 : 0, ':id' => (int) $id));
    }

    public function secuenciaInfo($tipo)
    {
        $config = $this->config();
        $ambiente = $config['ambiente'] ?? 'staging';
        $row = $this->con->SQR_ONEROW_PARAMS(
            "SELECT ultimo FROM fe_secuencias WHERE ambiente = :ambiente AND tipo = :tipo AND sucursal = :sucursal AND terminal = :terminal",
            array(':ambiente' => $ambiente, ':tipo' => $tipo, ':sucursal' => $config['sucursal'] ?? '001', ':terminal' => $config['terminal'] ?? '00001')
        );
        $ultimo = (int) ($row['data']['ultimo'] ?? 0);
        return array('ambiente' => $ambiente, 'tipo' => $tipo, 'ultimo' => $ultimo, 'siguiente' => $ultimo + 1);
    }

    public function configurarSecuencia($tipo, $modo, $valor)
    {
        $config = $this->config();
        $ambiente = $config['ambiente'] ?? 'staging';
        $sucursal = $config['sucursal'] ?? '001';
        $terminal = $config['terminal'] ?? '00001';
        $valor = (int) $valor;
        if (!in_array($tipo, array('FE', 'TE', 'NC', 'ND'), true)) return array('estado' => false, 'error' => 'Tipo inválido.');
        if (!in_array($modo, array('ultimo', 'siguiente'), true)) return array('estado' => false, 'error' => 'Modo inválido.');
        if ($valor < 0 || $valor > 9999999999) return array('estado' => false, 'error' => 'El consecutivo debe estar entre 0 y 9999999999.');
        if ($modo === 'siguiente' && $valor < 1) return array('estado' => false, 'error' => 'El siguiente consecutivo debe ser al menos 1.');
        $nuevoUltimo = $modo === 'ultimo' ? $valor : ($valor - 1);
        $info = $this->secuenciaInfo($tipo);
        if ($nuevoUltimo < (int) $info['ultimo']) {
            return array('estado' => false, 'error' => 'No se puede retroceder el consecutivo. El último usado ya es ' . $info['ultimo'] . '.');
        }
        $this->con->SQ(
            "INSERT INTO fe_secuencias (ambiente, tipo, sucursal, terminal, ultimo) VALUES (:ambiente, :tipo, :sucursal, :terminal, :ultimo)
             ON DUPLICATE KEY UPDATE ultimo = VALUES(ultimo)",
            array(':ambiente' => $ambiente, ':tipo' => $tipo, ':sucursal' => $sucursal, ':terminal' => $terminal, ':ultimo' => $nuevoUltimo)
        );
        return array('estado' => true, 'ultimo' => $nuevoUltimo, 'siguiente' => $nuevoUltimo + 1);
    }

    public function siguienteSecuencia($tipo)
    {
        $config = $this->config();
        $ambiente = $config['ambiente'] ?? 'staging';
        $sucursal = $config['sucursal'] ?? '001';
        $terminal = $config['terminal'] ?? '00001';
        $tx = $this->con->beginTransaction();
        try {
            $row = $this->con->SQR_ONEROW_PARAMS(
                "SELECT idsecuencia, ultimo FROM fe_secuencias
                 WHERE ambiente = :ambiente AND tipo = :tipo AND sucursal = :sucursal AND terminal = :terminal FOR UPDATE",
                array(':ambiente' => $ambiente, ':tipo' => $tipo, ':sucursal' => $sucursal, ':terminal' => $terminal)
            );
            if (empty($row['data'])) {
                $this->con->SQ(
                    "INSERT INTO fe_secuencias (ambiente, tipo, sucursal, terminal, ultimo) VALUES (:ambiente, :tipo, :sucursal, :terminal, 1)",
                    array(':ambiente' => $ambiente, ':tipo' => $tipo, ':sucursal' => $sucursal, ':terminal' => $terminal)
                );
                $consecutivo = 1;
            } else {
                $consecutivo = (int) $row['data']['ultimo'] + 1;
                $this->con->SQ(
                    "UPDATE fe_secuencias SET ultimo = :ultimo WHERE idsecuencia = :id",
                    array(':ultimo' => $consecutivo, ':id' => (int) $row['data']['idsecuencia'])
                );
            }
            if ($tx) $this->con->commit();
            return array('consecutivo' => $consecutivo, 'sucursal' => $sucursal, 'terminal' => $terminal, 'ambiente' => $ambiente);
        } catch (\Throwable $e) {
            if ($tx) $this->con->rollBack();
            throw $e;
        }
    }

    public function guardarDocumento(array $data)
    {
        $result = $this->con->SQ(
            "INSERT INTO fe_documentos (ambiente, tipo, idfactura_ref, idnota_ref, clave, consecutivo, fecha_emision, estado, xml_sin_firma, xml_firmado, creado_por)
             VALUES (:ambiente, :tipo, :factura, :nota, :clave, :consecutivo, :fecha, :estado, :sinfirma, :firmado, :usuario)",
            array(
                ':ambiente' => $data['ambiente'],
                ':tipo' => $data['tipo'],
                ':factura' => $data['idfactura_ref'] ?: null,
                ':nota' => $data['idnota_ref'] ?: null,
                ':clave' => $data['clave'],
                ':consecutivo' => $data['consecutivo'],
                ':fecha' => $data['fecha_emision'],
                ':estado' => $data['estado'] ?? 'generado',
                ':sinfirma' => $data['xml_sin_firma'] ?? null,
                ':firmado' => $data['xml_firmado'] ?? null,
                ':usuario' => (int) ($_SESSION['id'] ?? 0),
            )
        );
        if (($result['error'] ?? '00000') !== '00000') {
            throw new \RuntimeException('No se pudo guardar el documento fiscal: ' . ($result['errorMsg'][2] ?? ''));
        }
        return (int) $this->con->con->lastInsertId();
    }

    public function actualizarDocumento($id, array $data)
    {
        $sets = array();
        $params = array(':id' => (int) $id);
        foreach (array('estado', 'xml_firmado', 'respuesta_xml', 'http_status', 'intentos', 'enviado_el') as $field) {
            if (array_key_exists($field, $data)) {
                $sets[] = $field . ' = :' . $field;
                $params[':' . $field] = $data[$field];
            }
        }
        if (!$sets) return false;
        return $this->con->SQ("UPDATE fe_documentos SET " . implode(', ', $sets) . " WHERE idfe = :id", $params);
    }

    public function documento($id)
    {
        $row = $this->con->SQR_ONEROW_PARAMS("SELECT * FROM fe_documentos WHERE idfe = :id", array(':id' => (int) $id));
        return $row['data'] ?? null;
    }

    public function documentos($limit = 100)
    {
        $limit = max(1, min(500, (int) $limit));
        return $this->con->SQND("SELECT d.*, f.consecutivo AS factura_consecutivo, c.email AS cliente_email, n.serie AS nota_serie, n.consecutivo AS nota_consecutivo
            FROM fe_documentos d
            LEFT JOIN facturas f ON f.consecutivo = d.idfactura_ref
            LEFT JOIN cliente c ON c.idcliente = f.idcliente
            LEFT JOIN notas_credito_debito n ON n.idnota = d.idnota_ref
            ORDER BY d.idfe DESC LIMIT " . $limit)['data'] ?? array();
    }

    public function facturaParaComprobante($fac)
    {
        $fac = (int) $fac;
        $factura = $this->con->SQR_ONEROW_PARAMS(
            "SELECT f.*, c.nombre AS cliente_nombre, c.cedula AS cliente_cedula, c.email AS cliente_email,
                    c.telefono AS cliente_telefono, c.direccion AS cliente_direccion,
                    g.nombre_local, g.razon_social, g.cedula_juridica, g.telefono AS emisor_telefono,
                    g.direccion AS emisor_direccion, g.correo_info, g.correo_venta
             FROM facturas f
             INNER JOIN cliente c ON c.idcliente = f.idcliente
             CROSS JOIN generalinfo g
             WHERE f.consecutivo = :fac LIMIT 1",
            array(':fac' => $fac)
        );
        if (empty($factura['data'])) return null;
        $detalles = $this->con->SQND_PARAMS(
            "SELECT d.*, p.codigo, p.descripcion, p.descripcion_short, p.marca, p.estilo, p.cabys
             FROM detalle_factura d
             INNER JOIN producto p ON p.idproducto = d.idproducto
             WHERE d.idfactura = :fac ORDER BY d.iddetalle_factura ASC",
            array(':fac' => $fac)
        );
        return array('factura' => $factura['data'], 'detalles' => $detalles['data'] ?? array());
    }

    public function notaParaComprobante($idnota)
    {
        $nota = $this->con->SQR_ONEROW_PARAMS(
            "SELECT n.*, c.nombre AS cliente_nombre, c.cedula AS cliente_cedula, c.email AS cliente_email,
                    c.telefono AS cliente_telefono, c.direccion AS cliente_direccion,
                    g.nombre_local, g.razon_social, g.cedula_juridica, g.telefono AS emisor_telefono,
                    g.direccion AS emisor_direccion, g.correo_info, g.correo_venta
             FROM notas_credito_debito n
             INNER JOIN cliente c ON c.idcliente = n.idcliente
             CROSS JOIN generalinfo g
             WHERE n.idnota = :id LIMIT 1",
            array(':id' => (int) $idnota)
        );
        if (empty($nota['data'])) return null;
        $detalles = $this->con->SQND_PARAMS(
            "SELECT d.*, p.codigo, p.descripcion, p.cabys
             FROM detalles_notas d LEFT JOIN producto p ON p.idproducto = d.idproducto
             WHERE d.idnota = :id ORDER BY d.iddetallenota ASC",
            array(':id' => (int) $idnota)
        );
        return array('nota' => $nota['data'], 'detalles' => $detalles['data'] ?? array());
    }

    public function documentoAceptadoFactura($fac)
    {
        $row = $this->con->SQR_ONEROW_PARAMS(
            "SELECT * FROM fe_documentos WHERE idfactura_ref = :fac AND tipo IN ('FE','TE') AND estado = 'aceptado' ORDER BY idfe DESC LIMIT 1",
            array(':fac' => (int) $fac)
        );
        return $row['data'] ?? null;
    }

    public function encolarFactura($fac, $tipo = 'FE')
    {
        if (!self::FE_ENABLED) return false;
        $config = $this->config();
        if (empty($config['habilitado']) || empty($config['envio_automatico'])) return false;
        $ambiente = $config['ambiente'] ?? 'staging';
        $existe = $this->con->SQR_ONEROW_PARAMS(
            "SELECT idcola FROM fe_cola WHERE idfactura_ref = :fac AND estado IN ('pendiente','procesando') LIMIT 1",
            array(':fac' => (int) $fac)
        );
        if (!empty($existe['data'])) return false;
        $result = $this->con->SQ(
            "INSERT INTO fe_cola (ambiente, tipo, idfactura_ref) VALUES (:ambiente, :tipo, :fac)",
            array(':ambiente' => $ambiente, ':tipo' => $tipo, ':fac' => (int) $fac)
        );
        return ($result['error'] ?? '00000') === '00000';
    }

    public function encolarNota($idnota, $tipo = 'NC')
    {
        if (!self::FE_ENABLED) return false;
        $config = $this->config();
        if (empty($config['habilitado']) || empty($config['envio_automatico'])) return false;
        $nota = $this->con->SQR_ONEROW_PARAMS("SELECT idfactura_ref FROM notas_credito_debito WHERE idnota = :id", array(':id' => (int) $idnota));
        if (empty($nota['data'])) return false;
        $existe = $this->con->SQR_ONEROW_PARAMS(
            "SELECT idcola FROM fe_cola WHERE idnota_ref = :id AND estado IN ('pendiente','procesando') LIMIT 1",
            array(':id' => (int) $idnota)
        );
        if (!empty($existe['data'])) return false;
        $result = $this->con->SQ(
            "INSERT INTO fe_cola (ambiente, tipo, idfactura_ref, idnota_ref) VALUES (:ambiente, :tipo, :factura, :nota)",
            array(':ambiente' => $config['ambiente'] ?? 'staging', ':tipo' => $tipo, ':factura' => (int) $nota['data']['idfactura_ref'], ':nota' => (int) $idnota)
        );
        return ($result['error'] ?? '00000') === '00000';
    }

    public function tomarCola()
    {
        $tx = $this->con->beginTransaction();
        try {
            $row = $this->con->SQR_ONEROW("SELECT * FROM fe_cola WHERE estado = 'pendiente' ORDER BY idcola ASC LIMIT 1 FOR UPDATE");
            if (empty($row['data'])) {
                if ($tx) $this->con->commit();
                return null;
            }
            $this->con->SQ("UPDATE fe_cola SET estado = 'procesando', intentos = intentos + 1 WHERE idcola = :id", array(':id' => (int) $row['data']['idcola']));
            if ($tx) $this->con->commit();
            return $row['data'];
        } catch (\Throwable $e) {
            if ($tx) $this->con->rollBack();
            throw $e;
        }
    }

    public function cerrarCola($idcola, $estado, $error = null)
    {
        return $this->con->SQ(
            "UPDATE fe_cola SET estado = :estado, ultimo_error = :error, procesado_el = NOW() WHERE idcola = :id",
            array(':estado' => $estado, ':error' => $error, ':id' => (int) $idcola)
        );
    }

    public function emailClienteDocumento($idfe)
    {
        $row = $this->con->SQR_ONEROW_PARAMS("SELECT c.email FROM fe_documentos d INNER JOIN facturas f ON f.consecutivo = d.idfactura_ref LEFT JOIN cliente c ON c.idcliente = f.idcliente WHERE d.idfe = :id", array(':id' => (int) $idfe));
        return trim((string) ($row['data']['email'] ?? ''));
    }

    public function marcarEmailDocumento($idfe, $ok, $error = null)
    {
        return $this->con->SQ("UPDATE fe_documentos SET email_enviado=:ok, email_enviado_el=IF(:ok=1, NOW(), email_enviado_el), email_error=:error WHERE idfe=:id", array(':ok' => $ok ? 1 : 0, ':error' => $error ? substr($error, 0, 2000) : null, ':id' => (int) $idfe));
    }

    public function saveEmailConfig(array $data, $usuario = 0)
    {
        $actual = $this->config();
        $password = $actual['email_password_encrypted'] ?? null;
        $cambiaPassword = !empty($data['email_password']);
        if ($cambiaPassword) $password = HaciendaCrypto::encrypt($data['email_password']);
        $host = trim((string) ($data['email_host'] ?? ''));
        $port = (int) ($data['email_port'] ?? 2525);
        $security = in_array(($data['email_security'] ?? 'tls'), array('tls', 'ssl', 'none'), true) ? $data['email_security'] : 'tls';
        $usuario = trim((string) ($data['email_usuario'] ?? ''));
        $from = trim((string) ($data['email_from'] ?? ''));
        $fromName = trim((string) ($data['email_from_name'] ?? ''));
        $replyTo = trim((string) ($data['email_reply_to'] ?? ''));
        $testTo = trim((string) ($data['email_test_to'] ?? ''));
        if ($from !== '' && !filter_var($from, FILTER_VALIDATE_EMAIL)) return array('estado' => false, 'error' => 'El correo remitente no es válido.');
        if ($testTo !== '' && !filter_var($testTo, FILTER_VALIDATE_EMAIL)) return array('estado' => false, 'error' => 'El correo de prueba no es válido.');
        if ($replyTo !== '' && !filter_var($replyTo, FILTER_VALIDATE_EMAIL)) return array('estado' => false, 'error' => 'El Reply-To no es válido.');
        $configCambio = ($host !== ($actual['email_host'] ?? '')) || ($port !== (int) ($actual['email_port'] ?? 2525)) || ($security !== ($actual['email_security'] ?? 'tls')) || ($usuario !== ($actual['email_usuario'] ?? '')) || ($from !== ($actual['email_from'] ?? '')) || $cambiaPassword;
        $result = $this->con->SQ("UPDATE fe_config SET email_host=:host, email_port=:port, email_security=:security, email_usuario=:usuario,
            email_password_encrypted=:password, email_from=:email_from, email_from_name=:email_from_name, email_reply_to=:reply_to,
            email_test_to=:test_to, email_adjuntar_xml=:adj_xml, email_adjuntar_pdf=:adj_pdf, email_automatico=:automatico,
            email_habilitado=IF(:cambio=1, 0, email_habilitado), email_validado=IF(:cambio=1, 0, email_validado)
            WHERE idfeconfig=1", array(
            ':host' => $host, ':port' => $port, ':security' => $security, ':usuario' => $usuario,
            ':password' => $password, ':email_from' => $from, ':email_from_name' => $fromName,
            ':reply_to' => $replyTo, ':test_to' => $testTo,
            ':adj_xml' => !empty($data['email_adjuntar_xml']) ? 1 : 0,
            ':adj_pdf' => !empty($data['email_adjuntar_pdf']) ? 1 : 0,
            ':automatico' => !empty($data['email_automatico']) ? 1 : 0,
            ':cambio' => $configCambio ? 1 : 0,
        ));
        if (($result['error'] ?? '00000') !== '00000') return array('estado' => false, 'error' => 'No se pudo guardar la configuración de correo.');
        return array('estado' => true);
    }

    public function marcarEmailValidado($valor = true)
    {
        return $this->con->SQ("UPDATE fe_config SET email_validado=:v, email_validado_el=:fecha WHERE idfeconfig=1", array(':v' => $valor ? 1 : 0, ':fecha' => date('Y-m-d H:i:s')));
    }

    public function setEmailHabilitado($habilitado)
    {
        $config = $this->config();
        if ($habilitado && empty($config['email_validado'])) return array('estado' => false, 'error' => 'Primero probá el correo y esperá el envío de prueba exitoso.');
        $this->con->SQ("UPDATE fe_config SET email_habilitado=:v WHERE idfeconfig=1", array(':v' => $habilitado ? 1 : 0));
        return array('estado' => true);
    }

    public function consultarCabysHacienda($codigo)
    {
        $codigo = preg_replace('/\D+/', '', (string) $codigo);
        if (strlen($codigo) !== 13) return array('estado' => false, 'error' => 'El CABYS debe tener 13 dígitos.');
        $url = 'https://api.hacienda.go.cr/fe/cabys?codigo=' . rawurlencode($codigo);
        $curl = curl_init($url);
        curl_setopt_array($curl, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_HTTPHEADER => array('User-Agent: Lumiere/0.1')));
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);
        if ($body === false) return array('estado' => false, 'error' => 'No se pudo consultar Hacienda: ' . $error);
        $json = json_decode($body, true);
        $items = is_array($json) && isset($json['cabys']) ? $json['cabys'] : (is_array($json) ? $json : array());
        if (isset($items['codigo'])) $items = array($items);
        foreach ((array) $items as $item) {
            if (($item['codigo'] ?? '') === $codigo) {
                return array('estado' => true, 'data' => array(
                    'codigo' => $item['codigo'],
                    'descripcion' => $item['descripcion'] ?? '',
                    'impuesto' => (float) ($item['impuesto'] ?? 13),
                ));
            }
        }
        return array('estado' => false, 'error' => 'CABYS no encontrado en el catálogo de Hacienda.', 'http' => $status);
    }

    public function buscarCabysHacienda($query)
    {
        $query = trim((string) $query);
        if (mb_strlen($query) < 2) return array('estado' => false, 'error' => 'Escribí al menos 2 caracteres.', 'data' => array());
        $url = 'https://api.hacienda.go.cr/fe/cabys?q=' . rawurlencode($query);
        $curl = curl_init($url);
        curl_setopt_array($curl, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_HTTPHEADER => array('User-Agent: Lumiere/0.1')));
        $body = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);
        if ($body === false) return array('estado' => false, 'error' => 'No se pudo consultar Hacienda: ' . $error, 'data' => array());
        $json = json_decode($body, true);
        $items = is_array($json) && isset($json['cabys']) ? $json['cabys'] : (isset($json['codigo']) ? array($json) : array());
        $out = array();
        foreach (array_slice((array) $items, 0, 40) as $item) {
            $out[] = array('codigo' => $item['codigo'] ?? '', 'descripcion' => $item['descripcion'] ?? '', 'impuesto' => (float) ($item['impuesto'] ?? 13));
        }
        return array('estado' => true, 'data' => $out);
    }

    public function catalogoCabys($soloManual = false)
    {
        $where = $soloManual ? " WHERE origen = 'manual'" : '';
        return $this->con->SQND("SELECT idcabys, codigo, descripcion, categoria, palabras_clave, impuesto, origen, activo, creado_el FROM cabys_sugeridos" . $where . " ORDER BY origen DESC, orden ASC, categoria ASC")['data'] ?? array();
    }

    public function agregarCabysManual($codigo, $categoria, $palabras, $usuario = 0)
    {
        $valid = $this->consultarCabysHacienda($codigo);
        if (empty($valid['estado'])) return $valid;
        $item = $valid['data'];
        $categoria = trim((string) $categoria) ?: 'manual';
        $palabras = trim((string) $palabras);
        $this->con->SQ("INSERT INTO cabys_sugeridos (codigo, descripcion, categoria, palabras_clave, impuesto, origen, creado_por, activo)
            VALUES (:codigo, :descripcion, :categoria, :palabras, :impuesto, 'manual', :usuario, 1)
            ON DUPLICATE KEY UPDATE descripcion=VALUES(descripcion), categoria=VALUES(categoria), palabras_clave=VALUES(palabras_clave), impuesto=VALUES(impuesto), activo=1", array(
            ':codigo' => $item['codigo'], ':descripcion' => $item['descripcion'], ':categoria' => $categoria,
            ':palabras' => $palabras, ':impuesto' => $item['impuesto'], ':usuario' => (int) $usuario,
        ));
        return array('estado' => true, 'data' => $item);
    }

    public function eliminarCabysManual($idcabys)
    {
        return $this->con->SQ("DELETE FROM cabys_sugeridos WHERE idcabys = :id AND origen = 'manual'", array(':id' => (int) $idcabys));
    }

    public function cabysSugeridos()
    {
        return $this->con->SQND("SELECT codigo, descripcion, categoria, palabras_clave, impuesto, orden
            FROM cabys_sugeridos WHERE activo = 1 ORDER BY orden ASC, categoria ASC")['data'] ?? array();
    }

    public function sugerirCabys(array $producto, array $catalogo)
    {
        $texto = trim(preg_replace('/\s+/', ' ', $this->normalizar($producto['descripcion_short'] . ' ' . $producto['descripcion'] . ' ' . ($producto['marca'] ?? '') . ' ' . ($producto['estilo'] ?? ''))));
        foreach ($catalogo as $item) {
            foreach (explode(',', $item['palabras_clave']) as $palabra) {
                $palabra = trim($this->normalizar($palabra));
                if ($palabra === '') continue;
                if (preg_match('/(^|\s)' . preg_quote($palabra, '/') . '(\s|$)/u', $texto)) return $item;
            }
        }
        // Fallback general solo si la descripción parece prenda/accesorio.
        if (preg_match('/(^|\s)(ropa|prenda|prendas|moda|vestir|chaleco|conjunto)(\s|$)/u', $texto)) {
            foreach ($catalogo as $item) {
                if (($item['categoria'] ?? '') === 'general') return $item;
            }
        }
        return null;
    }

    private function mapeoCategoriaCabys($categoria)
    {
        $clave = strtolower(trim(preg_replace('/\s+/', ' ', $this->normalizar((string) $categoria))));
        $mapa = array(
            'enagua' => '2820306009900',
            'shorts' => '2820305019900',
            'body' => '2820899000100',
            'wide leg' => '2820305019900',
            'cargo pants' => '2820305019900',
            'boyfriend' => '2820305019900',
            'overall' => '2820307000000',
            'bralette' => '2820899000100',
            'brallette' => '2820899000100',
            'jogger' => '2820305019900',
            'cargo shorts' => '2820305019900',
        );
        if (!isset($mapa[$clave])) return null;
        $codigo = $mapa[$clave];
        foreach ($this->cabysSugeridos() as $item) {
            if ($item['codigo'] === $codigo) return $item;
        }
        return array('codigo' => $codigo, 'descripcion' => 'Categoría ' . $categoria, 'categoria' => $clave, 'palabras_clave' => '');
    }

    public function sugerenciasPorCategoria($aplicar = false)
    {
        $catalogo = $this->cabysSugeridos();
        $categorias = $this->con->SQND("SELECT c.idcategoria, c.descripcion AS categoria,
                COUNT(p.idproducto) AS pendientes
            FROM categoria c
            INNER JOIN producto p ON p.idcategoria = c.idcategoria
                AND (p.cabys IS NULL OR p.cabys = '')
            GROUP BY c.idcategoria, c.descripcion ORDER BY c.descripcion ASC")['data'] ?? array();
        $resultado = array();
        foreach ($categorias as $cat) {
            $sug = $this->mapeoCategoriaCabys($cat['categoria']);
            if (!$sug) $sug = $this->sugerirCabys(array('descripcion' => $cat['categoria'], 'descripcion_short' => '', 'marca' => '', 'estilo' => ''), $catalogo);
            if (!$sug) continue;
            $resultado[] = array(
                'idcategoria' => (int) $cat['idcategoria'],
                'categoria' => $cat['categoria'],
                'pendientes' => (int) $cat['pendientes'],
                'cabys' => $sug['codigo'],
                'categoria_cabys' => $sug['categoria'],
                'descripcion_cabys' => $sug['descripcion'],
            );
            if ($aplicar) {
                $this->con->SQ("UPDATE producto SET cabys = :cabys WHERE idcategoria = :cat AND (cabys IS NULL OR cabys = '')", array(':cabys' => $sug['codigo'], ':cat' => (int) $cat['idcategoria']));
            }
        }
        return $resultado;
    }

    public function asignarCabysSugeridos($aplicar = false, $limite = 500)
    {
        $catalogo = $this->cabysSugeridos();
        $productos = $this->con->SQND("SELECT idproducto, codigo, descripcion, descripcion_short, marca, estilo
            FROM producto WHERE (cabys IS NULL OR cabys = '') AND estado = 1 ORDER BY idproducto DESC LIMIT " . max(1, min(2000, (int) $limite)))['data'] ?? array();
        $resultado = array();
        foreach ($productos as $producto) {
            $sug = $this->sugerirCabys($producto, $catalogo);
            if (!$sug) continue;
            $resultado[] = array(
                'idproducto' => (int) $producto['idproducto'],
                'codigo' => $producto['codigo'],
                'producto' => $producto['descripcion_short'] ?: $producto['descripcion'],
                'cabys' => $sug['codigo'],
                'categoria' => $sug['categoria'],
                'descripcion_cabys' => $sug['descripcion'],
            );
            if ($aplicar) {
                $this->con->SQ("UPDATE producto SET cabys = :cabys WHERE idproducto = :id AND (cabys IS NULL OR cabys = '')", array(':cabys' => $sug['codigo'], ':id' => (int) $producto['idproducto']));
            }
        }
        return $resultado;
    }

    public function normalizar($texto)
    {
        $texto = mb_strtolower((string) $texto, 'UTF-8');
        $texto = strtr($texto, array('á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n'));
        return preg_replace('/[^a-z0-9\s]+/', ' ', $texto);
    }

    public function productosSinCabys($limit = 20)
    {
        $limit = max(1, min(100, (int) $limit));
        return $this->con->SQND("SELECT idproducto, codigo, descripcion_short, descripcion
            FROM producto WHERE (cabys IS NULL OR cabys = '') AND estado = 1
            ORDER BY idproducto DESC LIMIT " . $limit)['data'] ?? array();
    }

    public function guardarCabysProducto($idproducto, $cabys)
    {
        $cabys = preg_replace('/\D+/', '', (string) $cabys);
        if (strlen($cabys) !== 13) return array('estado' => false, 'error' => 'El código CABYS debe tener 13 dígitos.');
        return $this->con->SQ("UPDATE producto SET cabys = :cabys WHERE idproducto = :id", array(':cabys' => $cabys, ':id' => (int) $idproducto));
    }

    private function issuer(array $parsed)
    {
        $parts = array();
        foreach ((array) ($parsed['issuer'] ?? array()) as $k => $v) $parts[] = $k . '=' . $v;
        return implode(', ', array_reverse($parts));
    }
}
