<?php

namespace models\hacienda;

class HaciendaMailService
{
    private $repo;

    public function __construct(?HaciendaRepository $repo = null)
    {
        $this->repo = $repo ?: new HaciendaRepository();
    }

    public function probar($destino)
    {
        $config = $this->mailConfig();
        if (empty($config['email_from'])) throw new \RuntimeException('Configurá el correo remitente.');
        $html = '<h2>Prueba de correo Lumiere</h2><p>Si recibiste este mensaje, la configuración SMTP funciona.</p><p>Fecha: ' . date('d/m/Y H:i') . '</p>';
        $result = (new HaciendaSmtpMailer())->enviar($config, $destino, 'Prueba de correo Lumiere', $html);
        if (!empty($result['estado'])) $this->repo->marcarEmailValidado(true);
        return $result;
    }

    public function enviarDocumento($idfe, $destino)
    {
        $doc = $this->repo->documento($idfe);
        if (!$doc) throw new \RuntimeException('Documento fiscal no encontrado.');
        if (!in_array($doc['estado'], array('aceptado', 'enviado'), true)) {
            throw new \RuntimeException('Solo se puede enviar por correo un documento enviado o aceptado por Hacienda.');
        }
        $config = $this->mailConfig();
        if (empty($config['email_habilitado']) || empty($config['email_validado'])) {
            throw new \RuntimeException('El correo no está habilitado o no fue validado.');
        }
        $attachments = array();
        if (!empty($config['email_adjuntar_xml']) && !empty($doc['xml_firmado'])) {
            $attachments[] = array('name' => $doc['tipo'] . '-' . $doc['clave'] . '.xml', 'type' => 'application/xml', 'content' => $doc['xml_firmado']);
        }
        if (!empty($config['email_adjuntar_pdf'])) {
            try {
                $pdf = (new HaciendaPdf())->generar($idfe);
                $attachments[] = array('name' => $pdf['filename'], 'type' => 'application/pdf', 'content' => $pdf['pdf']);
            } catch (\Throwable $e) {
                // Si falla el PDF no se bloquea el XML; queda registrado en el correo.
            }
        }
        $subject = ($doc['tipo'] === 'TE' ? 'Tiquete electrónico ' : 'Factura electrónica ') . $doc['clave'];
        $html = '<h2>Comprobante electrónico</h2>'
            . '<p>Estimado cliente, adjuntamos su comprobante electrónico.</p>'
            . '<p><strong>Clave:</strong> ' . htmlspecialchars($doc['clave'], ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p><strong>Estado Hacienda:</strong> ' . htmlspecialchars($doc['estado'], ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>Lumiere</p>';
        return (new HaciendaSmtpMailer())->enviar($config, $destino, $subject, $html, $attachments);
    }

    public function mailConfig()
    {
        $config = $this->repo->config();
        if (!empty($config['email_password_encrypted'])) {
            $config['email_password'] = HaciendaCrypto::decrypt($config['email_password_encrypted']);
        }
        return $config;
    }
}
