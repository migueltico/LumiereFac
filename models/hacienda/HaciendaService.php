<?php

namespace models\hacienda;

class HaciendaService
{
    private $repo;
    private $config;

    public function __construct(?HaciendaRepository $repo = null)
    {
        $this->repo = $repo ?: new HaciendaRepository();
        $this->config = $this->repo->config();
    }

    public function generarFactura($fac, $tipo = 'FE')
    {
        $factory = new HaciendaDocumentFactory($this->repo, $this->config);
        $data = $factory->prepararFactura($fac, $tipo);
        return $this->generar($data, 'factura');
    }

    public function generarNota($idnota, $tipo = 'NC')
    {
        $factory = new HaciendaDocumentFactory($this->repo, $this->config);
        $data = $factory->prepararNota($idnota, $tipo);
        return $this->generar($data, 'nota');
    }

    private function generar(array $data, $origen)
    {
        if (!HaciendaRepository::FE_ENABLED) throw new \RuntimeException('La facturación electrónica está desactivada.');
        $this->config = $this->repo->config();
        if (empty($this->config['habilitado'])) throw new \RuntimeException('El módulo de facturación electrónica está deshabilitado.');
        $builder = new HaciendaXmlBuilder();
        $xml = $builder->build($data['tipo'], $data['dto']);
        $id = $this->repo->guardarDocumento(array(
            'ambiente' => $data['ambiente'],
            'tipo' => $data['tipo'],
            'idfactura_ref' => $origen === 'factura' ? (int) $data['factura']['consecutivo'] : (int) $data['nota']['idfactura_ref'],
            'idnota_ref' => $origen === 'nota' ? (int) $data['nota']['idnota'] : null,
            'clave' => $data['clave'],
            'consecutivo' => $data['consecutivo'],
            'fecha_emision' => date('Y-m-d H:i:s', strtotime($data['dto']['fechaEmision'])),
            'estado' => 'generado',
            'xml_sin_firma' => $xml,
        ));
        try {
            $signed = $this->firmarXml($xml);
            $this->repo->actualizarDocumento($id, array('estado' => 'firmado', 'xml_firmado' => $signed));
        } catch (\Throwable $e) {
            $this->repo->actualizarDocumento($id, array('estado' => 'error', 'respuesta_xml' => $e->getMessage()));
            throw $e;
        }
        return array('estado' => true, 'idfe' => $id, 'clave' => $data['clave'], 'consecutivo' => $data['consecutivo']);
    }

    public function enviar($idfe)
    {
        $this->config = $this->repo->config();
        if (empty($this->config['habilitado'])) throw new \RuntimeException('El módulo de facturación electrónica está deshabilitado.');
        $doc = $this->repo->documento($idfe);
        if (!$doc) throw new \RuntimeException('El documento fiscal no existe.');
        if ($doc['estado'] === 'aceptado') return array('estado' => true, 'mensaje' => 'El documento ya fue aceptado.');
        if (empty($doc['xml_firmado'])) throw new \RuntimeException('El documento no está firmado.');
        $config = $this->repo->config();
        if (empty($config['usuario_hacienda']) || empty($config['password_encrypted'])) {
            throw new \RuntimeException('Configurá las credenciales de Hacienda antes de enviar.');
        }
        if (empty($config['codigo_actividad'])) throw new \RuntimeException('Configurá el código de actividad económica.');
        $password = HaciendaCrypto::decrypt($config['password_encrypted']);
        $token = HaciendaClient::token($doc['ambiente'], $config['usuario_hacienda'], $password);
        if (empty($token['estado'])) throw new \RuntimeException($token['error']);

        $fiscal = $this->datosFiscalesDeXml($doc['xml_firmado']);
        $resp = HaciendaClient::enviar($doc['ambiente'], $token['token'], array(
            'clave' => $doc['clave'],
            'fecha' => $fiscal['fecha'],
            'emisor_tipo' => $fiscal['emisor_tipo'],
            'emisor_numero' => $fiscal['emisor_numero'],
            'receptor_tipo' => $fiscal['receptor_tipo'],
            'receptor_numero' => $fiscal['receptor_numero'],
        ), $doc['xml_firmado']);
        $this->repo->actualizarDocumento($idfe, array(
            'estado' => $resp['estado'] ? 'enviado' : 'error',
            'http_status' => $resp['status'],
            'intentos' => ((int) $doc['intentos']) + 1,
            'enviado_el' => date('Y-m-d H:i:s'),
            'respuesta_xml' => $resp['body'],
        ));
        if (!$resp['estado']) {
            return array('estado' => false, 'error' => 'Hacienda rechazó el envío HTTP ' . $resp['status'] . '.', 'detalle' => $resp['body']);
        }
        return array('estado' => true, 'status' => $resp['status'], 'mensaje' => 'Enviado a Hacienda. Consultá el estado para confirmar la aceptación.');
    }

    public function procesarCola($limite = 5)
    {
        $limite = max(1, min(20, (int) $limite));
        $procesados = array();
        for ($i = 0; $i < $limite; $i++) {
            $item = $this->repo->tomarCola();
            if (!$item) break;
            try {
                if ($item['tipo'] === 'FE' || $item['tipo'] === 'TE') {
                    $factura = (int) $item['idfactura_ref'];
                    $gen = $this->generarFactura($factura, $item['tipo']);
                    $env = $this->enviar($gen['idfe']);
                    if (empty($env['estado'])) throw new \RuntimeException($env['error'] ?? 'No se pudo enviar.');
                    $con = $this->consultar($gen['idfe']);
                    $estado = $con['ind_estado'] ?? '';
                    $this->repo->cerrarCola($item['idcola'], $estado === 'aceptado' ? 'completado' : 'error', $estado === 'aceptado' ? null : ('Hacienda: ' . $estado . ' ' . substr((string) ($con['mensaje'] ?? ''), 0, 500)));
                    $procesados[] = array('idcola' => (int) $item['idcola'], 'idfe' => $gen['idfe'], 'estado' => $estado);
                } elseif ($item['tipo'] === 'NC' || $item['tipo'] === 'ND') {
                    $nota = (int) $item['idnota_ref'];
                    $gen = $this->generarNota($nota, $item['tipo']);
                    $env = $this->enviar($gen['idfe']);
                    if (empty($env['estado'])) throw new \RuntimeException($env['error'] ?? 'No se pudo enviar.');
                    $con = $this->consultar($gen['idfe']);
                    $estado = $con['ind_estado'] ?? '';
                    $this->repo->cerrarCola($item['idcola'], $estado === 'aceptado' ? 'completado' : 'error', $estado === 'aceptado' ? null : ('Hacienda: ' . $estado . ' ' . substr((string) ($con['mensaje'] ?? ''), 0, 500)));
                    $procesados[] = array('idcola' => (int) $item['idcola'], 'idfe' => $gen['idfe'], 'estado' => $estado);
                } else {
                    throw new \RuntimeException('Tipo de cola no soportado.');
                }
            } catch (\Throwable $e) {
                $this->repo->cerrarCola($item['idcola'], 'error', substr($e->getMessage(), 0, 1000));
                $procesados[] = array('idcola' => (int) $item['idcola'], 'error' => $e->getMessage());
            }
        }
        return $procesados;
    }

    public function consultar($idfe)
    {
        $this->config = $this->repo->config();
        if (empty($this->config['habilitado'])) throw new \RuntimeException('El módulo de facturación electrónica está deshabilitado.');
        $doc = $this->repo->documento($idfe);
        if (!$doc) throw new \RuntimeException('El documento fiscal no existe.');
        $config = $this->repo->config();
        $password = HaciendaCrypto::decrypt($config['password_encrypted']);
        $token = HaciendaClient::token($doc['ambiente'], $config['usuario_hacienda'], $password);
        if (empty($token['estado'])) throw new \RuntimeException($token['error']);
        $resp = HaciendaClient::consultar($doc['ambiente'], $token['token'], $doc['clave']);
        if (empty($resp['estado']) || empty($resp['data'])) {
            return array('estado' => false, 'error' => 'No se pudo consultar el estado.', 'detalle' => $resp['body']);
        }
        $ind = (string) ($resp['data']['ind-estado'] ?? '');
        $estado = 'enviado';
        if ($ind === 'aceptado') $estado = 'aceptado';
        elseif ($ind === 'rechazado') $estado = 'rechazado';
        elseif ($ind === 'error') $estado = 'error';
        $this->repo->actualizarDocumento($idfe, array(
            'estado' => $estado,
            'http_status' => $resp['status'],
            'respuesta_xml' => $resp['mensaje'] ?: json_encode($resp['data']),
        ));
        if ($estado === 'aceptado') $this->enviarEmailAceptado($idfe);
        return array('estado' => true, 'ind_estado' => $ind, 'mensaje' => $resp['mensaje'], 'respuesta' => $resp['data']);
    }

    private function enviarEmailAceptado($idfe)
    {
        try {
            $config = $this->repo->config();
            if (empty($config['email_automatico']) || empty($config['email_habilitado']) || empty($config['email_validado'])) return;
            $doc = $this->repo->documento($idfe);
            if (!$doc || !in_array($doc['tipo'], array('FE', 'TE'), true) || !empty($doc['email_enviado'])) return;
            $to = $this->repo->emailClienteDocumento($idfe);
            if ($to === '') { $this->repo->marcarEmailDocumento($idfe, false, 'El cliente no tiene correo registrado.'); return; }
            $res = (new HaciendaMailService($this->repo))->enviarDocumento($idfe, $to);
            if (empty($res['estado'])) $this->repo->marcarEmailDocumento($idfe, false, $res['error'] ?? 'No se pudo enviar.');
            else $this->repo->marcarEmailDocumento($idfe, true);
        } catch (\Throwable $e) {
            $this->repo->marcarEmailDocumento($idfe, false, $e->getMessage());
        }
    }

    private function firmarXml($xml)
    {
        $cert = $this->repo->certificadoActivo();
        if (!$cert) throw new \RuntimeException('No hay un certificado activo. Subí el .p12 y su PIN.');
        $p12 = HaciendaCrypto::decrypt($cert['p12_encrypted']);
        $pin = HaciendaCrypto::decrypt($cert['pin_encrypted']);
        $path = tempnam(sys_get_temp_dir(), 'lumiere-p12-');
        if ($path === false) throw new \RuntimeException('No se pudo preparar el certificado temporal.');
        try {
            file_put_contents($path, $p12);
            chmod($path, 0600);
            $signer = new HaciendaSigner();
            return $signer->firmar($xml, $path, $pin);
        } finally {
            if (file_exists($path)) unlink($path);
        }
    }

    private function datosFiscalesDeXml($xml)
    {
        $doc = new \DOMDocument();
        if (!$doc->loadXML($xml)) throw new \RuntimeException('El XML firmado no es válido.');
        $root = $doc->documentElement;
        $ns = $root->namespaceURI;
        $get = function ($name, $parent = null) use ($doc, $ns) {
            $parent = $parent ?: $doc->documentElement;
            $nodes = $parent->getElementsByTagNameNS($ns, $name);
            return $nodes->length ? $nodes->item(0)->nodeValue : null;
        };
        $fecha = $get('FechaEmision');
        $emisor = $doc->getElementsByTagNameNS($ns, 'Emisor')->item(0);
        $receptor = $doc->getElementsByTagNameNS($ns, 'Receptor')->item(0);
        $getId = function ($parent) use ($ns) {
            if (!$parent) return array(null, null);
            $id = $parent->getElementsByTagNameNS($ns, 'Identificacion')->item(0);
            if (!$id) return array(null, null);
            $tipo = $id->getElementsByTagNameNS($ns, 'Tipo')->item(0);
            $numero = $id->getElementsByTagNameNS($ns, 'Numero')->item(0);
            return array($tipo ? $tipo->nodeValue : null, $numero ? $numero->nodeValue : null);
        };
        list($emiTipo, $emiNum) = $getId($emisor);
        list($recTipo, $recNum) = $getId($receptor);
        return array(
            'fecha' => $fecha,
            'emisor_tipo' => $emiTipo,
            'emisor_numero' => $emiNum,
            'receptor_tipo' => $recTipo,
            'receptor_numero' => $recNum,
        );
    }


}
