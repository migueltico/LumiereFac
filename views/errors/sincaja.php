<style>
    .sincaja-wrap {
        max-width: 720px;
        margin: 3rem auto;
    }
    .sincaja-card {
        background: #fff;
        border: 1px solid #e2eaf2;
        border-radius: 16px;
        box-shadow: 0 12px 32px rgba(18, 43, 66, .09);
        padding: 2.4rem 2rem;
        text-align: center;
    }
    .sincaja-icon {
        width: 58px;
        height: 58px;
        margin: 0 auto 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #eaf6fd;
        color: #1f83c4;
        font-size: 1.6rem;
    }
    .sincaja-card h2 {
        color: #152b3f;
        font-weight: 700;
        margin-bottom: .55rem;
    }
    .sincaja-card p {
        color: #607588;
        margin-bottom: .75rem;
    }
    .sincaja-card .btn {
        border: 0;
        border-radius: 9px;
        background: #1f83c4;
        color: #fff;
        font-weight: 600;
        padding: .55rem 1.2rem;
    }
    .sincaja-card .btn:hover {
        background: #176b9e;
    }
</style>
<div class="sincaja-wrap">
    <div class="sincaja-card">
        <div class="sincaja-icon"><i class="bi bi-lock"></i></div>
        <h2>No podés facturar sin una caja abierta</h2>
        <p class="mb-2"><?= htmlspecialchars((string) ($msg ?? 'Necesitás tener una caja habilitada para facturar.'), ENT_QUOTES, 'UTF-8') ?></p>
        <p>Solicitá a tu encargado que te genere una caja o abrí una caja desde la sección Cajas.</p>
        <button type="button" class="btn" onclick="loadPage(null,'/facturacion/cajas')">Ir a Cajas</button>
    </div>
</div>
