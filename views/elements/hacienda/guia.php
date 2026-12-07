<div class="container-fluid py-3" style="max-width: 980px">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">Guía de facturación electrónica</h4>
            <div class="text-muted">Configuración, activación y resolución de problemas.</div>
        </div>
        <a class="btn btn-sm btn-outline-secondary" href="/hacienda"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <div class="alert alert-warning">
        <strong>Antes de activar producción:</strong> el emisor, el certificado, las secuencias y los CABYS deben estar correctos.
        Un error de consecutivo o de CABYS puede obligar a emitir una nota de crédito.
    </div>

    <div class="card mb-3"><div class="card-header"><strong>1. Modos de trabajo</strong></div><div class="card-body">
        <ul class="mb-0">
            <li><strong>No usar factura electrónica:</strong> Lumiere sigue facturando internamente. No se genera XML ni se consume consecutivo fiscal.</li>
            <li><strong>Solo envío manual:</strong> se genera y firma; el contador decide cuándo enviarlo a Hacienda.</li>
            <li><strong>Manual + automático:</strong> además del envío manual, el worker procesa la cola.</li>
        </ul>
    </div></div>

    <div class="card mb-3"><div class="card-header"><strong>2. Orden de configuración</strong></div><div class="card-body">
        <ol class="mb-0">
            <li>Datos del emisor: razón social, cédula, actividad y domicilio.</li>
            <li>Certificado <code>.p12</code> y PIN.</li>
            <li>Credenciales del entorno de facturación de Hacienda.</li>
            <li>Consecutivos iniciales.</li>
            <li>CABYS de los productos.</li>
            <li>Correo: guardar, testear y habilitar.</li>
            <li>Probar en staging antes de producción.</li>
        </ol>
    </div></div>

    <div class="card mb-3"><div class="card-header"><strong>3. Consecutivos</strong></div><div class="card-body">
        <p>El sistema guarda el <strong>último consecutivo usado</strong> y calcula el siguiente. La pantalla permite configurar dos formas:</p>
        <ul>
            <li><strong>Último consecutivo usado:</strong> si se pone 11, la próxima será 12.</li>
            <li><strong>Siguiente consecutivo a usar:</strong> si se pone 12, la próxima será 12.</li>
        </ul>
        <p><strong>Si facturaron por fuera después de usar el sistema:</strong> averigüen cuál fue el último número externo, entren a Consecutivos y actualicen el <em>último usado</em> a ese número. Luego revisen que el próximo no exista en Hacienda. El sistema nunca reutiliza ni retrocede un consecutivo.</p>
        <p class="mb-0"><strong>Si Hacienda rechaza por consecutivo duplicado:</strong> no se debe reintentar el mismo XML. Se debe avanzar el consecutivo a un número libre y generar un comprobante nuevo.</p>
    </div></div>

    <div class="card mb-3"><div class="card-header"><strong>4. CABYS</strong></div><div class="card-body">
        <p>Cada producto debe tener <strong>un</strong> CABYS. El catálogo puede tener varias alternativas para una categoría; el sistema sugiere una y el usuario la revisa.</p>
        <ul class="mb-0">
            <li>Usar <strong>Asignar por categoría</strong> para productos masivos.</li>
            <li>Usar la búsqueda de Hacienda para validar un código.</li>
            <li>Revisar manualmente categorías mixtas, belleza y accesorios.</li>
            <li>El IVA del producto debe coincidir con el IVA del CABYS.</li>
        </ul>
    </div></div>

    <div class="card mb-3"><div class="card-header"><strong>5. Correo</strong></div><div class="card-body">
        <p>El correo no se habilita solo. Primero se guarda la configuración SMTP, se envía un <strong>Test de correo</strong> y, si llega correctamente, se habilita el envío.</p>
        <ul class="mb-0">
            <li>El remitente debe pertenecer a un dominio verificado en el proveedor (SPF/DKIM/DMARC).</li>
            <li>El nombre visible puede ser <strong>Lumiere</strong>.</li>
            <li>XML y PDF son adjuntos opcionales.</li>
            <li>El envío automático al aceptar Hacienda es opcional.</li>
            <li>Si el cliente no tiene correo, el documento queda registrado con error de correo y no se envía.</li>
        </ul>
    </div></div>

    <div class="card mb-3"><div class="card-header"><strong>6. Errores frecuentes</strong></div><div class="card-body">
        <div class="table-responsive">
<table class="table table-sm mb-0">
            <thead><tr><th>Error</th><th>Qué revisar</th></tr></thead>
            <tbody>
                <tr><td>Cédula del emisor</td><td>Que coincida con el certificado y el padrón.</td></tr>
                <tr><td>Actividad económica</td><td>Código correcto en Hacienda.</td></tr>
                <tr><td>Domicilio</td><td>Provincia, cantón, distrito y señas.</td></tr>
                <tr><td>CABYS</td><td>Que exista, tenga 13 dígitos y coincida el IVA.</td></tr>
                <tr><td>Consecutivo</td><td>No repetir; actualizar el último usado si facturaron por fuera.</td></tr>
                <tr><td>Certificado</td><td>Vigente, PIN correcto y emisor correcto.</td></tr>
                <tr><td>Correo</td><td>Test exitoso, remitente verificado y puerto/TLS correctos.</td></tr>
            </tbody>
        </table>
</div>
    </div></div>

    <div class="card"><div class="card-header"><strong>7. Reglas de oro</strong></div><div class="card-body">
        <ul class="mb-0">
            <li>No reutilizar una clave ni un consecutivo.</li>
            <li>No editar el XML firmado.</li>
            <li>No borrar documentos aceptados.</li>
            <li>No activar producción sin respaldo.</li>
            <li>Las notas de crédito deben referirse a una factura aceptada y del mismo cliente.</li>
        </ul>
    </div></div>
</div>
