# Correo para comprobantes electrónicos

## Estado actual

Ya existe un módulo de correo SMTP en Lumiere. Hacienda **no envía** los correos
al cliente: el sistema que factura envía el XML firmado y, opcionalmente, el PDF.

La configuración local se validó con SMTP2GO y un correo real de prueba.

## Cómo lograr que llegue como “Lumiere” desde otro dominio

No se debe usar un dominio aleatorio ni falsificar el remitente. Los correos
modernos validan SPF, DKIM y DMARC; un “From” inventado cae en spam o se
rechaza.

La forma correcta es:

1. Usar un dominio o subdominio propio, por ejemplo:
   - `facturacion.tudominio.com`
   - `mail.tudominio.com`
   - `correo.tudominio.com`
2. Verificarlo en un proveedor de correo transaccional.
3. Publicar los registros DNS que el proveedor indique:
   - SPF.
   - DKIM.
   - DMARC (se puede iniciar con `p=none` y luego endurecer).
4. Configurar el remitente:
   - Nombre visible: **Lumiere**.
   - Correo: `facturacion@mail.tudominio.com` o similar.
   - Reply-To: el correo real de atención.

El cliente verá “Lumiere” como nombre, aunque la dirección técnica sea del
subdominio. Lo importante es que el dominio esté autenticado.

## Proveedores recomendados

| Proveedor | Ventaja | Nota |
|---|---|---|
| **Brevo** | Tiene plan gratuito y API/SMTP sencillos | Buen punto de partida |
| **Resend** | API moderna y simple | Muy cómodo para integrar |
| **Mailgun** | Robusto para transaccionales | Más orientado a volumen |
| **SendGrid** | Conocido y con plantillas | Buen soporte |
| **Amazon SES** | Muy económico a volumen | Requiere más configuración |
| **Zoho Mail** | Buzón normal con dominio propio | Menos pensado para adjuntos masivos |
| **Google Workspace** | Se puede usar SMTP | Límites diarios y configuración de app password |

Recomendación práctica para Lumiere: **Brevo o Resend**, con un subdominio
propio. Si ya tienen Google Workspace o Zoho, también se puede usar su SMTP,
pero para facturación masiva conviene un proveedor transaccional.

## Lo que ya está implementado

Agregar una sección **Correo** dentro de Hacienda:

- Proveedor: Brevo, Resend o SMTP.
- API key o credenciales.
- Nombre del remitente: Lumiere.
- Correo remitente del subdominio verificado.
- Reply-To.
- Modo prueba: enviar solo a una dirección de prueba.
- Adjuntar XML firmado.
- Adjuntar PDF cuando esté implementado.
- Enviar automáticamente al aceptar Hacienda.
- Reintentar y registrar el resultado del envío.

La habilitación exige un test exitoso. Cambios de servidor, usuario, remitente
o contraseña reinician la validación.

## Importante

- No se debe usar un dominio que no se controle.
- El nombre “Lumiere” se puede mostrar siempre; la dirección técnica debe ser
  de un dominio autenticado.
- Antes de activar el envío automático hay que verificar SPF/DKIM/DMARC y hacer
  una prueba real a Gmail, Outlook y Yahoo.
