<?php

namespace models\hacienda;

/**
 * Firmador XAdES-EPES para Hacienda CR v4.4.
 *
 * Porta la construcción de firma usada por el servicio Xynap, que ya fue
 * aceptada en staging. No usa xmlseclibs: el manejo de namespaces en contexto
 * es parte del contrato de canonicalización y se hace explícito aquí.
 */
class HaciendaSigner
{
    private const DS = 'http://www.w3.org/2000/09/xmldsig#';
    private const XADES = 'http://uri.etsi.org/01903/v1.3.2#';
    private const POLICY_URL = 'https://cdn.comprobanteselectronicos.go.cr/xml-schemas/Resoluci%C3%B3n_General_sobre_disposiciones_t%C3%A9cnicas_comprobantes_electr%C3%B3nicos_para_efectos_tributarios.pdf';
    private const POLICY_DIGEST = 'DWxin1xWOeI8OuWQXazh4VjLWAaCLAA954em7DMh0h8=';

    public function firmar($xmlString, $p12Path, $pin)
    {
        $keys = $this->extraerLlaves($p12Path, $pin);
        return $this->firmarXades($xmlString, $keys);
    }

    private function extraerLlaves($p12Path, $pin)
    {
        $pfx = file_get_contents($p12Path);
        if ($pfx === false || !openssl_pkcs12_read($pfx, $bundle, $pin)) {
            throw new \RuntimeException('No se pudo abrir el certificado .p12. Verificá el archivo y el PIN.');
        }
        if (empty($bundle['cert']) || empty($bundle['pkey'])) {
            throw new \RuntimeException('El certificado no contiene llave privada.');
        }
        $certPem = $bundle['cert'];
        $privatePem = $bundle['pkey'];
        $parsed = openssl_x509_parse($certPem);
        if (!$parsed) throw new \RuntimeException('No se pudo leer el certificado X.509.');

        $certBase64 = preg_replace('/-----(BEGIN|END) CERTIFICATE-----|\s+/', '', $certPem);
        $certDigest = base64_encode(openssl_x509_fingerprint($certPem, 'sha256', true));
        $details = openssl_pkey_get_details(openssl_pkey_get_private($privatePem));
        if (!$details || !isset($details['rsa'])) throw new \RuntimeException('No se pudo leer la llave RSA.');

        $issuer = array();
        foreach ((array) ($parsed['issuer'] ?? array()) as $key => $value) {
            $issuer[] = $key . '=' . $value;
        }
        $issuerName = implode(', ', array_reverse($issuer));

        $serial = (string) ($parsed['serialNumber'] ?? '');
        $serialDecimal = preg_match('/^[0-9a-fA-F]+$/', $serial) ? $this->hexADecimal($serial) : $serial;

        return array(
            'privateKeyPem' => $privatePem,
            'certBase64' => $certBase64,
            'certDigest' => $certDigest,
            'modulus' => base64_encode($details['rsa']['n']),
            'exponent' => base64_encode($details['rsa']['e']),
            'issuerName' => $issuerName,
            'serialDecimal' => $serialDecimal,
        );
    }

    private function firmarXades($xmlString, $keys)
    {
        $sigId = 'Signature-' . $this->uuid();
        $sigValueId = 'SignatureValue-' . $sigId;
        $refDocId = 'Reference-' . $this->uuid();
        $signedPropsId = 'SignedProperties-' . $sigId;
        $keyInfoId = 'KeyInfoId-' . $sigId;
        $xadesObjId = 'XadesObjectId-' . $this->uuid();
        $qualifPropsId = 'QualifyingProperties-' . $this->uuid();

        $docC14n = $this->c14nDocumento($xmlString);
        $documentDigest = base64_encode(hash('sha256', $docC14n, true));

        $signingTime = date('Y-m-d\TH:i:s-06:00');
        $signingTime = htmlspecialchars($signingTime, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $prop = '<xades:SignedProperties xmlns:ds="' . self::DS . '" xmlns:xades="' . self::XADES . '" Id="' . $signedPropsId . '">'
            . '<xades:SignedSignatureProperties>'
            . '<xades:SigningTime>' . $signingTime . '</xades:SigningTime>'
            . '<xades:SigningCertificate><xades:Cert><xades:CertDigest>'
            . '<ds:DigestMethod Algorithm="http://www.w3.org/2001/04/xmlenc#sha256" />'
            . '<ds:DigestValue>' . $keys['certDigest'] . '</ds:DigestValue>'
            . '</xades:CertDigest><xades:IssuerSerial>'
            . '<ds:X509IssuerName>' . $this->xml($keys['issuerName']) . '</ds:X509IssuerName>'
            . '<ds:X509SerialNumber>' . $keys['serialDecimal'] . '</ds:X509SerialNumber>'
            . '</xades:IssuerSerial></xades:Cert></xades:SigningCertificate>'
            . '<xades:SignaturePolicyIdentifier><xades:SignaturePolicyId><xades:SigPolicyId>'
            . '<xades:Identifier>' . self::POLICY_URL . '</xades:Identifier><xades:Description />'
            . '</xades:SigPolicyId><xades:SigPolicyHash>'
            . '<ds:DigestMethod Algorithm="http://www.w3.org/2001/04/xmlenc#sha256" />'
            . '<ds:DigestValue>' . self::POLICY_DIGEST . '</ds:DigestValue>'
            . '</xades:SigPolicyHash></xades:SignaturePolicyId></xades:SignaturePolicyIdentifier>'
            . '<xades:SignerRole><xades:ClaimedRoles><xades:ClaimedRole>Emisor</xades:ClaimedRole>'
            . '</xades:ClaimedRoles></xades:SignerRole>'
            . '</xades:SignedSignatureProperties>'
            . '<xades:SignedDataObjectProperties>'
            . '<xades:DataObjectFormat ObjectReference="#' . $refDocId . '">'
            . '<xades:MimeType>text/xml</xades:MimeType><xades:Encoding>UTF-8</xades:Encoding>'
            . '</xades:DataObjectFormat></xades:SignedDataObjectProperties></xades:SignedProperties>';

        $rootNs = $this->namespacesRaiz($xmlString);
        $rootNsAttr = $this->atributosNamespaces($rootNs);
        $prop = str_replace('<xades:SignedProperties ', '<xades:SignedProperties ' . $rootNsAttr, $prop);
        $propDigest = base64_encode(hash('sha256', $this->c14nFragmento($prop, $rootNs), true));

        $kInfo = '<ds:KeyInfo ' . $rootNsAttr . ' xmlns:ds="' . self::DS . '" Id="' . $keyInfoId . '">'
            . '<ds:X509Data><ds:X509Certificate>' . $keys['certBase64'] . '</ds:X509Certificate></ds:X509Data>'
            . '<ds:KeyValue><ds:RSAKeyValue><ds:Modulus>' . $keys['modulus'] . '</ds:Modulus>'
            . '<ds:Exponent>' . $keys['exponent'] . '</ds:Exponent></ds:RSAKeyValue></ds:KeyValue></ds:KeyInfo>';
        $kInfoDigest = base64_encode(hash('sha256', $this->c14nFragmento($kInfo, $rootNs), true));

        $sInfo = '<ds:SignedInfo ' . $rootNsAttr . ' xmlns:ds="' . self::DS . '">'
            . '<ds:CanonicalizationMethod Algorithm="http://www.w3.org/TR/2001/REC-xml-c14n-20010315" />'
            . '<ds:SignatureMethod Algorithm="http://www.w3.org/2001/04/xmldsig-more#rsa-sha256" />'
            . '<ds:Reference Id="' . $refDocId . '" URI=""><ds:Transforms>'
            . '<ds:Transform Algorithm="http://www.w3.org/2000/09/xmldsig#enveloped-signature" />'
            . '</ds:Transforms><ds:DigestMethod Algorithm="http://www.w3.org/2001/04/xmlenc#sha256" />'
            . '<ds:DigestValue>' . $documentDigest . '</ds:DigestValue></ds:Reference>'
            . '<ds:Reference Id="ReferenceKeyInfo" URI="#' . $keyInfoId . '">'
            . '<ds:DigestMethod Algorithm="http://www.w3.org/2001/04/xmlenc#sha256" />'
            . '<ds:DigestValue>' . $kInfoDigest . '</ds:DigestValue></ds:Reference>'
            . '<ds:Reference Type="http://uri.etsi.org/01903#SignedProperties" URI="#' . $signedPropsId . '">'
            . '<ds:DigestMethod Algorithm="http://www.w3.org/2001/04/xmlenc#sha256" />'
            . '<ds:DigestValue>' . $propDigest . '</ds:DigestValue></ds:Reference></ds:SignedInfo>';

        $sInfoC14n = $this->c14nFragmento($sInfo, $rootNs);
        $signature = '';
        if (!openssl_sign($sInfoC14n, $signature, $keys['privateKeyPem'], OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('No se pudo firmar el XML.');
        }
        $signatureBase64 = base64_encode($signature);

        $dsSignature = '<ds:Signature xmlns:ds="' . self::DS . '" Id="' . $sigId . '">'
            . $sInfo
            . '<ds:SignatureValue Id="' . $sigValueId . '">' . $signatureBase64 . '</ds:SignatureValue>'
            . $kInfo
            . '<ds:Object Id="' . $xadesObjId . '"><xades:QualifyingProperties xmlns:xades="' . self::XADES . '" Id="' . $qualifPropsId . '" Target="#' . $sigId . '">'
            . $prop
            . '</xades:QualifyingProperties></ds:Object></ds:Signature>';

        foreach (array('FacturaElectronica', 'NotaDebitoElectronica', 'NotaCreditoElectronica', 'TiqueteElectronico') as $root) {
            $closing = '</' . $root . '>';
            $pos = strrpos($xmlString, $closing);
            if ($pos !== false) {
                return substr($xmlString, 0, $pos) . $dsSignature . substr($xmlString, $pos);
            }
        }
        throw new \RuntimeException('No se encontró el elemento raíz del comprobante.');
    }

    private function c14nDocumento($xmlString)
    {
        $doc = new \DOMDocument('1.0', 'UTF-8');
        if (!$doc->loadXML($xmlString)) throw new \RuntimeException('XML inválido para firmar.');
        return $doc->C14N();
    }

    /**
     * Canonicaliza un fragmento con el contexto de namespaces que tendría dentro
     * del documento. Es el punto que el firmador genérico hacía mal.
     */
    private function c14nFragmento($fragment, array $rootNs)
    {
        $doc = new \DOMDocument('1.0', 'UTF-8');
        if (!$doc->loadXML($fragment)) throw new \RuntimeException('Fragmento de firma inválido.');
        $root = $doc->documentElement;
        foreach ($rootNs as $prefix => $uri) {
            if ($prefix === '') {
                if (!$root->hasAttribute('xmlns')) $root->setAttribute('xmlns', $uri);
            } else {
                $attr = 'xmlns:' . $prefix;
                if (!$root->hasAttribute($attr)) $root->setAttributeNS('http://www.w3.org/2000/xmlns/', $attr, $uri);
            }
        }
        return $doc->C14N();
    }

    private function atributosNamespaces(array $rootNs)
    {
        $attrs = array();
        foreach ($rootNs as $prefix => $uri) {
            $attrs[] = $prefix === '' ? 'xmlns="' . $uri . '"' : 'xmlns:' . $prefix . '="' . $uri . '"';
        }
        return $attrs ? implode(' ', $attrs) . ' ' : '';
    }

    private function namespacesRaiz($xmlString)
    {
        // PHP DOM no expone las declaraciones xmlns en ->attributes de forma
        // consistente; se leen del tag raíz.
        if (!preg_match('/<[^!?][^>]*>/', $xmlString, $match)) return array();
        preg_match_all('/\bxmlns(?::([A-Za-z0-9_.-]+))?="([^"]*)"/', $match[0], $decls, PREG_SET_ORDER);
        $ns = array();
        foreach ($decls as $decl) {
            $prefix = $decl[1] ?? '';
            $ns[$prefix] = html_entity_decode($decl[2], ENT_QUOTES | ENT_XML1, 'UTF-8');
        }
        return $ns;
    }

    private function uuid()
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    private function hexADecimal($hex)
    {
        $digits = array(0);
        for ($i = 0; $i < strlen($hex); $i++) {
            $carry = hexdec($hex[$i]);
            for ($j = 0; $j < count($digits); $j++) {
                $value = $digits[$j] * 16 + $carry;
                $digits[$j] = $value % 10;
                $carry = (int) floor($value / 10);
            }
            while ($carry > 0) {
                $digits[] = $carry % 10;
                $carry = (int) floor($carry / 10);
            }
        }
        return implode('', array_reverse($digits));
    }

    private function xml($value)
    {
        return htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
