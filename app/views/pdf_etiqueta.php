<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Etiqueta de Código de Barras</title>
    <style>
        @page {
            margin: 5mm;
        }
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            font-size: 10px;
        }
        .etiqueta {
            width: 80mm;
            height: 40mm;
            border: 1px solid #000;
            padding: 5mm;
            box-sizing: border-box;
            text-align: center;
        }
        .header {
            font-weight: bold;
            font-size: 12px;
            margin-bottom: 2mm;
        }
        .info {
            font-size: 9px;
            margin-bottom: 2mm;
            text-align: left;
        }
        .barcode-container {
            margin-top: 2px;
        }
        .barcode {
            max-width: 100%;
            height: auto;
            max-height: 15mm;
        }
        .barcode-text {
            font-size: 9px;
            letter-spacing: 2px;
            margin-top: 1px;
        }
    </style>
</head>
<body>
    <div class="etiqueta">
        <div class="header">UNIVERSIDAD TECNOLÓGICA DE LA COSTA</div>
        <div class="info">
            <strong>Desc:</strong> <?= htmlspecialchars($bien['descripcion']) ?><br>
            <strong>Marca/Mod:</strong> <?= htmlspecialchars($bien['marca_nombre']) ?> - <?= htmlspecialchars($bien['modelo_nombre']) ?><br>
            <strong>Serie:</strong> <?= htmlspecialchars($bien['num_serie']) ?>
        </div>
        <div class="barcode-container">
            <img src="<?= $barcode_base64 ?>" class="barcode" alt="Codigo de Barras">
            <div class="barcode-text"><?= htmlspecialchars($bien['num_inventario']) ?></div>
        </div>
    </div>
</body>
</html>
