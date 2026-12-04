<?php

namespace models\hacienda;

/**
 * Cliente SMTP mínimo para enviar el XML/PDF de facturación sin depender de
 * un servicio externo en tiempo de ejecución.
 */
class HaciendaSmtpMailer
{
    private $socket;
    private $timeout = 20;

    public function enviar(array $config, $to, $subject, $html, array $attachments = array())
    {
        try {
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) throw new \RuntimeException('El correo del destinatario no es válido.');
            $this->conectar($config);
            $this->autenticar($config);
            $this->enviarMensaje($config, $to, $subject, $html, $attachments);
            $this->cmd('QUIT', array(221));
            $this->cerrar();
            return array('estado' => true);
        } catch (\Throwable $e) {
            $this->cerrar();
            return array('estado' => false, 'error' => $e->getMessage());
        }
    }

    private function conectar(array $config)
    {
        $host = trim((string) ($config['email_host'] ?? ''));
        $port = (int) ($config['email_port'] ?? 2525);
        $security = $config['email_security'] ?? 'tls';
        if ($host === '') throw new \RuntimeException('Falta el servidor SMTP.');
        $url = ($security === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $context = stream_context_create(array('ssl' => array('verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false)));
        $errno = 0; $errstr = '';
        $this->socket = @stream_socket_client($url, $errno, $errstr, $this->timeout, STREAM_CLIENT_CONNECT, $context);
        if (!$this->socket) throw new \RuntimeException('No se pudo conectar al SMTP: ' . ($errstr ?: $errno));
        stream_set_timeout($this->socket, $this->timeout);
        $this->leer(220);
        $this->cmd('EHLO ' . (gethostname() ?: 'localhost'), array(250));
        if ($security === 'tls') {
            $this->cmd('STARTTLS', array(220));
            $ok = stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if (!$ok) throw new \RuntimeException('No se pudo iniciar STARTTLS.');
            $this->cmd('EHLO ' . (gethostname() ?: 'localhost'), array(250));
        }
    }

    private function autenticar(array $config)
    {
        $user = (string) ($config['email_usuario'] ?? '');
        $pass = (string) ($config['email_password'] ?? '');
        if ($user === '') return;
        $this->cmd('AUTH LOGIN', array(334));
        $this->cmd(base64_encode($user), array(334));
        $this->cmd(base64_encode($pass), array(235));
    }

    private function enviarMensaje(array $config, $to, $subject, $html, array $attachments)
    {
        $from = (string) ($config['email_from'] ?? '');
        $fromName = (string) ($config['email_from_name'] ?? 'Lumiere');
        $replyTo = (string) ($config['email_reply_to'] ?? '');
        $this->cmd('MAIL FROM:<' . $from . '>', array(250));
        $this->cmd('RCPT TO:<' . $to . '>', array(250, 251));
        $this->cmd('DATA', array(354));

        $boundary = '=_Lumiere_' . bin2hex(random_bytes(10));
        $headers = array(
            'Date: ' . date(DATE_RFC2822),
            'From: ' . $this->encoded($fromName) . ' <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: ' . $this->encoded($subject),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $this->dominio($from) . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/mixed; boundary="' . $boundary . '"',
        );
        if ($replyTo !== '') $headers[] = 'Reply-To: <' . $replyTo . '>';
        $body = implode("\r\n", $headers) . "\r\n\r\n";
        $body .= '--' . $boundary . "\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html), 76, "\r\n") . "\r\n";
        foreach ($attachments as $attachment) {
            $filename = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) ($attachment['name'] ?? 'adjunto'));
            $body .= '--' . $boundary . "\r\n"
                . 'Content-Type: ' . ($attachment['type'] ?? 'application/octet-stream') . '; name="' . $filename . "\"\r\n"
                . "Content-Transfer-Encoding: base64\r\n"
                . 'Content-Disposition: attachment; filename="' . $filename . "\"\r\n\r\n"
                . chunk_split(base64_encode((string) ($attachment['content'] ?? '')), 76, "\r\n") . "\r\n";
        }
        $body .= '--' . $boundary . "--\r\n";
        $body = preg_replace('/^\./m', '..', $body);
        fwrite($this->socket, $body . "\r\n.\r\n");
        $this->leer(250);
    }

    private function cmd($command, array $expect)
    {
        fwrite($this->socket, $command . "\r\n");
        return $this->leer($expect);
    }

    private function leer($expect)
    {
        $expect = (array) $expect;
        $response = '';
        while (($line = fgets($this->socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') break;
        }
        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $expect, true)) {
            throw new \RuntimeException('SMTP respondió ' . $code . ': ' . trim($response));
        }
        return trim($response);
    }

    private function encoded($text)
    {
        return '=?UTF-8?B?' . base64_encode((string) $text) . '?=';
    }

    private function dominio($email)
    {
        $parts = explode('@', (string) $email);
        return $parts[1] ?? 'localhost';
    }

    private function cerrar()
    {
        if ($this->socket) {
            @fclose($this->socket);
            $this->socket = null;
        }
    }
}
