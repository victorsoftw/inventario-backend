<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Etiqueta UTC</title>
    <style>
        @page {
            margin: 0;
            size: 5.9cm 2.9cm;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: Arial, sans-serif;
            width: 5.9cm;
            height: 2.9cm;
            overflow: hidden;
        }
        .etiqueta {
            width: 5.9cm;
            height: 2.9cm;
            padding: 1.5mm 2mm;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .header {
            font-size: 5.5pt;
            font-weight: bold;
            text-align: center;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }
        .carrera {
            font-size: 4.8pt;
            text-align: center;
            color: #444;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .desc {
            font-size: 5pt;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-align: center;
        }
        .code-wrap {
            text-align: center;
        }
        .code-img {
            max-width: 100%;
            height: auto;
            max-height: <?= ($modo ?? 'barras') === 'qr' ? '13mm' : '10mm' ?>;
            display: block;
            margin: 0 auto;
        }
        .code-text {
            font-size: 5pt;
            letter-spacing: 1px;
            margin-top: 0.5mm;
            text-align: center;
            font-family: 'Courier New', monospace;
        }
    </style>
</head>
<body>
    <div class="etiqueta">
        <div class="header">UNIVERSIDAD TECNOLÓGICA DE LA COSTA</div>
        <?php if (!empty($bien['carrera_nombre'])): ?>
        <div class="carrera"><?= htmlspecialchars($bien['carrera_nombre']) ?></div>
        <?php endif; ?>
        <div class="desc"><?= htmlspecialchars(mb_strimwidth($bien['descripcion'], 0, 55, '…')) ?></div>
        <div class="desc" style="font-size:4.5pt; color:#333;">
            <?= htmlspecialchars($bien['marca_nombre']) ?> <?= htmlspecialchars($bien['modelo_nombre']) ?>
            &nbsp;·&nbsp; S/N: <?= htmlspecialchars($bien['num_serie']) ?>
        </div>
        <div class="code-wrap">
            <img src="<?= $code_base64 ?>" class="code-img" alt="Codigo">
            <div class="code-text"><?= htmlspecialchars($bien['num_inventario']) ?></div>
        </div>
    </div>
</body>
</html>
