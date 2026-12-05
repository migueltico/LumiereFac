<?php

namespace controllers;

use config\view;
use config\Permissions;
use models\hacienda\HaciendaRepository;
use models\hacienda\HaciendaService;
use models\hacienda\HaciendaCrypto;
use models\adminModel as admin;

class haciendaController
{
    private function permitido($permiso = null)
    {
        if (Permissions::isAdmin()) return true;
        $modulo = false;
        foreach (array('hacienda_modulo', 'hacienda_config', 'hacienda_emitir', 'hacienda_cabys', 'hacienda_secuencias', 'hacienda_correo', 'historial_diario_modulo', 'facturacion_modulo') as $perm) {
            if (!empty($_SESSION['permisos'][$perm])) { $modulo = true; break; }
        }
        if (!$modulo) return false;
        if ($permiso === null) return true;
        if (!empty($_SESSION['permisos'][$permiso])) return true;
        // Compatibilidad: un rol anterior con solo hacienda_modulo conserva el acceso completo.
        $granulares = array('hacienda_config', 'hacienda_emitir', 'hacienda_cabys', 'hacienda_secuencias', 'hacienda_correo');
        foreach ($granulares as $g) {
            if (!empty($_SESSION['permisos'][$g])) return false;
        }
        return !empty($_SESSION['permisos']['hacienda_modulo']);
    }

    private function denegar()
    {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('estado' => false, 'error' => 'No tenés permiso para usar facturación electrónica.'));
    }

    public function index()
    {
        if (!$this->permitido()) { $this->denegar(); return; }
        $repo = new HaciendaRepository();
        echo view::renderElement('hacienda/xmlDefaults', array(
            'xml_defaults' => $repo->xmlDefaults(),
        ));
    }

    public function guardarXmlDefaults()
    {
        if (!$this->permitido()) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $entrada = array(
                'emisor' => isset($_POST['emisor']) && is_array($_POST['emisor']) ? $_POST['emisor'] : array(),
                'receptor' => isset($_POST['receptor']) && is_array($_POST['receptor']) ? $_POST['receptor'] : array(),
                'factura' => isset($_POST['factura']) && is_array($_POST['factura']) ? $_POST['factura'] : array(),
            );
            $repo = new HaciendaRepository();
            $resultado = $repo->saveXmlDefaults($entrada);
            if (($resultado['error'] ?? '00000') !== '00000') throw new \RuntimeException('No se pudieron guardar los datos del XML.');
            admin::saveLog('Actualizar', 'Hacienda', 'Datos fijos para XML actualizados', null, (int) ($_SESSION['id'] ?? 0));
            echo json_encode(array('estado' => true));
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(array('estado' => false, 'error' => $e->getMessage()));
        }
    }

    public function guia()
    {
        if (!$this->permitido()) { $this->denegar(); return; }
        echo view::renderElement('hacienda/guia', array());
    }

    public function guardarConfig()
    {
        if (!$this->permitido('hacienda_config')) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $repo = new HaciendaRepository();
            $config = $repo->config();
            $modo = (string) ($_POST['modo'] ?? '');
            if ($modo !== '') {
                $_POST['habilitado'] = $modo === 'disabled' ? 0 : 1;
                $_POST['envio_manual'] = $modo === 'disabled' ? 0 : 1;
                $_POST['envio_automatico'] = $modo === 'auto' ? 1 : 0;
            }
            $result = $repo->saveConfig($_POST, (int) ($_SESSION['id'] ?? 0));
            if (($result['error'] ?? '00000') !== '00000') throw new \RuntimeException('No se pudo guardar la configuración.');
            admin::saveLog('Actualizar', 'Hacienda', 'Configuración de facturación electrónica actualizada', null, (int) ($_SESSION['id'] ?? 0));
            echo json_encode(array('estado' => true));
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(array('estado' => false, 'error' => $e->getMessage()));
        }
    }

    public function subirCertificado()
    {
        if (!$this->permitido('hacienda_config')) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        try {
            if (empty($_FILES['certificado']) || ($_FILES['certificado']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new \RuntimeException('Seleccioná un archivo .p12.');
            }
            $file = $_FILES['certificado'];
            if ((int) $file['size'] > 8 * 1024 * 1024) throw new \RuntimeException('El certificado supera 8 MB.');
            $pin = trim((string) ($_POST['pin'] ?? ''));
            if ($pin === '') throw new \RuntimeException('El PIN del certificado es obligatorio.');
            $p12 = file_get_contents($file['tmp_name']);
            if ($p12 === false) throw new \RuntimeException('No se pudo leer el certificado.');
            $repo = new HaciendaRepository();
            $result = $repo->guardarCertificado($p12, $pin, trim((string) ($_POST['alias'] ?? '')), $file['name'], (int) ($_SESSION['id'] ?? 0));
            if (empty($result['estado'])) throw new \RuntimeException($result['error'] ?? 'No se pudo guardar el certificado.');
            admin::saveLog('Nuevo', 'Hacienda', 'Certificado de facturación electrónica cargado', null, (int) ($_SESSION['id'] ?? 0));
            echo json_encode(array('estado' => true, 'idcertificado' => $result['idcertificado']));
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(array('estado' => false, 'error' => $e->getMessage()));
        }
    }

    public function guardarCabys()
    {
        if (!$this->permitido('hacienda_cabys')) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $repo = new HaciendaRepository();
            $cabys = (string) ($_POST['cabys'] ?? '');
            $valid = $repo->consultarCabysHacienda($cabys);
            if (empty($valid['estado'])) throw new \RuntimeException($valid['error'] ?? 'CABYS inválido.');
            $result = $repo->guardarCabysProducto((int) ($_POST['idproducto'] ?? 0), $cabys);
            if (($result['error'] ?? '00000') !== '00000') throw new \RuntimeException($result['error'] ?? 'No se pudo guardar el CABYS.');
            echo json_encode(array('estado' => true));
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(array('estado' => false, 'error' => $e->getMessage()));
        }
    }

    public function guardarEmail()
    {
        if (!$this->permitido('hacienda_correo')) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $res = (new HaciendaRepository())->saveEmailConfig($_POST, (int) ($_SESSION['id'] ?? 0));
            if (empty($res['estado'])) throw new \RuntimeException($res['error'] ?? 'No se pudo guardar el correo.');
            echo json_encode(array('estado' => true));
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(array('estado' => false, 'error' => $e->getMessage()));
        }
    }

    public function probarEmail()
    {
        if (!$this->permitido('hacienda_correo')) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $destino = trim((string) ($_POST['email_test_to'] ?? ''));
            $res = (new \models\hacienda\HaciendaMailService())->probar($destino);
            if (empty($res['estado'])) throw new \RuntimeException($res['error'] ?? 'No se pudo enviar la prueba.');
            echo json_encode(array('estado' => true, 'mensaje' => 'Correo de prueba enviado.'));
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(array('estado' => false, 'error' => $e->getMessage()));
        }
    }

    public function habilitarEmail()
    {
        if (!$this->permitido('hacienda_correo')) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $res = (new HaciendaRepository())->setEmailHabilitado(!empty($_POST['habilitado']));
            if (empty($res['estado'])) throw new \RuntimeException($res['error'] ?? 'No se pudo habilitar.');
            echo json_encode(array('estado' => true));
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(array('estado' => false, 'error' => $e->getMessage()));
        }
    }

    public function enviarEmail()
    {
        if (!$this->permitido('hacienda_emitir')) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $res = (new \models\hacienda\HaciendaMailService())->enviarDocumento((int) ($_POST['idfe'] ?? 0), trim((string) ($_POST['correo'] ?? '')));
            if (empty($res['estado'])) throw new \RuntimeException($res['error'] ?? 'No se pudo enviar.');
            echo json_encode(array('estado' => true, 'mensaje' => 'Correo enviado.'));
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(array('estado' => false, 'error' => $e->getMessage()));
        }
    }

    public function pdfDocumento()
    {
        if (!$this->permitido('hacienda_emitir')) { $this->denegar(); return; }
        try {
            $pdf = (new \models\hacienda\HaciendaPdf())->generar((int) ($_GET['idfe'] ?? 0));
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $pdf['filename'] . '"');
            echo $pdf['pdf'];
        } catch (\Throwable $e) {
            http_response_code(404);
            echo $e->getMessage();
        }
    }

    public function configurarSecuencia()
    {
        if (!$this->permitido('hacienda_secuencias')) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $res = (new HaciendaRepository())->configurarSecuencia($_POST['tipo'] ?? 'FE', $_POST['modo'] ?? 'siguiente', $_POST['valor'] ?? 0);
            if (empty($res['estado'])) throw new \RuntimeException($res['error'] ?? 'No se pudo configurar.');
            echo json_encode($res);
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(array('estado' => false, 'error' => $e->getMessage()));
        }
    }

    public function cabysPorCategoria()
    {
        if (!$this->permitido('hacienda_cabys')) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $aplicar = !empty($_POST['aplicar']);
            $data = (new HaciendaRepository())->sugerenciasPorCategoria($aplicar);
            echo json_encode(array('estado' => true, 'aplicado' => $aplicar, 'total' => count($data), 'data' => $data));
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(array('estado' => false, 'error' => $e->getMessage()));
        }
    }

    public function buscarCabys()
    {
        if (!$this->permitido('hacienda_cabys')) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        try {
            echo json_encode((new HaciendaRepository())->buscarCabysHacienda($_POST['q'] ?? ''));
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(array('estado' => false, 'error' => $e->getMessage(), 'data' => array()));
        }
    }

    public function validarCabys()
    {
        if (!$this->permitido('hacienda_cabys')) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        try {
            echo json_encode((new HaciendaRepository())->consultarCabysHacienda($_POST['codigo'] ?? ''));
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(array('estado' => false, 'error' => $e->getMessage()));
        }
    }

    public function agregarCabysCatalogo()
    {
        if (!$this->permitido('hacienda_cabys')) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $res = (new HaciendaRepository())->agregarCabysManual($_POST['codigo'] ?? '', $_POST['categoria'] ?? '', $_POST['palabras'] ?? '', (int) ($_SESSION['id'] ?? 0));
            if (empty($res['estado'])) throw new \RuntimeException($res['error'] ?? 'CABYS inválido.');
            echo json_encode(array('estado' => true, 'data' => $res['data']));
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(array('estado' => false, 'error' => $e->getMessage()));
        }
    }

    public function eliminarCabysCatalogo()
    {
        if (!$this->permitido('hacienda_cabys')) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        try {
            (new HaciendaRepository())->eliminarCabysManual((int) ($_POST['idcabys'] ?? 0));
            echo json_encode(array('estado' => true));
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(array('estado' => false, 'error' => $e->getMessage()));
        }
    }

    public function cabysSugeridos()
    {
        if (!$this->permitido('hacienda_cabys')) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $aplicar = !empty($_POST['aplicar']);
            $resultado = (new HaciendaRepository())->asignarCabysSugeridos($aplicar);
            echo json_encode(array('estado' => true, 'aplicado' => $aplicar, 'total' => count($resultado), 'data' => array_slice($resultado, 0, 100)));
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(array('estado' => false, 'error' => $e->getMessage()));
        }
    }

    public function generar()
    {
        if (!$this->permitido('hacienda_emitir')) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $tipo = strtoupper((string) ($_POST['tipo'] ?? 'FE'));
            $service = new HaciendaService();
            if ($tipo === 'FE' || $tipo === 'TE') {
                $fac = (int) ($_POST['factura'] ?? 0);
                if ($fac <= 0) throw new \RuntimeException('Indicá el consecutivo de la factura.');
                $result = $service->generarFactura($fac, $tipo);
            } elseif ($tipo === 'NC' || $tipo === 'ND') {
                $idnota = (int) ($_POST['nota'] ?? 0);
                if ($idnota <= 0) throw new \RuntimeException('Indicá la nota interna.');
                $result = $service->generarNota($idnota, $tipo);
            } else {
                throw new \RuntimeException('Tipo de comprobante no soportado.');
            }
            echo json_encode(array('estado' => true, 'data' => $result));
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(array('estado' => false, 'error' => $e->getMessage()));
        }
    }

    public function enviar()
    {
        if (!$this->permitido('hacienda_emitir')) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $result = (new HaciendaService())->enviar((int) ($_POST['idfe'] ?? 0));
            echo json_encode($result);
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(array('estado' => false, 'error' => $e->getMessage()));
        }
    }

    public function consultar()
    {
        if (!$this->permitido('hacienda_emitir')) { $this->denegar(); return; }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $result = (new HaciendaService())->consultar((int) ($_POST['idfe'] ?? 0));
            echo json_encode($result);
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(array('estado' => false, 'error' => $e->getMessage()));
        }
    }

    public function descargar()
    {
        if (!$this->permitido('hacienda_emitir')) { $this->denegar(); return; }
        $repo = new HaciendaRepository();
        $doc = $repo->documento((int) ($_GET['idfe'] ?? 0));
        if (!$doc) { http_response_code(404); echo 'Documento no encontrado.'; return; }
        $tipo = $_GET['archivo'] ?? 'firmado';
        $contenido = $tipo === 'sinfirma' ? $doc['xml_sin_firma'] : ($tipo === 'respuesta' ? $doc['respuesta_xml'] : $doc['xml_firmado']);
        if ($contenido === null || $contenido === '') { http_response_code(404); echo 'Archivo no disponible.'; return; }
        $ext = $tipo === 'respuesta' ? 'xml' : 'xml';
        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $doc['tipo'] . '-' . $doc['clave'] . '-' . $tipo . '.' . $ext . '"');
        echo $contenido;
    }
}
