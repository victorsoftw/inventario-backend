<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Resguardo Individual de Bienes</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            margin: 0;
            padding: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        th, td {
            border: 1px solid #000;
            padding: 4px;
            text-align: left;
            vertical-align: middle;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bg-gray { background-color: #d9d9d9; font-weight: bold; }
        .header-table th, .header-table td {
            border: 1px solid #000;
            text-align: center;
        }
        .logo-container {
            width: 25%;
            padding: 5px;
        }
        .logo-container img {
            width: 100%;
            max-width: 150px;
        }
        .title-container {
            width: 55%;
            font-weight: bold;
            font-size: 12px;
        }
        .meta-container {
            width: 20%;
            font-size: 10px;
        }
        .signature-table td {
            height: 50px;
            vertical-align: bottom;
            text-align: center;
            border: 1px solid #000;
            width: 50%;
        }
        .signature-title {
            background-color: #d9d9d9;
            font-weight: bold;
            height: 20px !important;
            vertical-align: middle !important;
        }
        .footer-text {
            font-size: 9px;
            text-align: justify;
            margin-top: 20px;
        }
        .page-break {
            page-break-after: always;
        }
        @page {
            margin: 1cm;
        }
        #footer {
            position: fixed;
            bottom: -30px;
            right: 0px;
            font-size: 10px;
        }
        #footer .page:after {
            content: counter(page);
        }
    </style>
</head>
<body>
    <div id="footer">
        <p class="text-right">Página | <span class="page"></span></p>
    </div>

    <!-- ENCABEZADO PRINCIPAL -->
    <?php 
        $logoPath = __DIR__ . '/../../public/logo-ut.png';
        $logoSrc = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : '';
    ?>
    <table class="header-table">
        <tr>
            <td class="logo-container" rowspan="2">
                <?php if ($logoSrc): ?>
                    <img src="<?= $logoSrc ?>" alt="Logo UT">
                <?php endif; ?>
            </td>
            <td class="title-container">
                UNIVERSIDAD TECNOLÓGICA DE LA COSTA<br>
                RESGUARDO INDIVIDUAL DE BIENES
            </td>
            <td class="meta-container">
                Fecha de emisión:<br>07/08/2025
            </td>
        </tr>
        <tr>
            <td class="bg-gray">Sistema de Gestión de la Calidad</td>
            <td>Rev. 02</td>
        </tr>
    </table>

    <!-- DATOS DEL RESGUARDANTE -->
    <table>
        <tr>
            <td colspan="4" class="bg-gray text-center">DATOS DEL RESGUARDANTE</td>
        </tr>
        <tr>
            <td colspan="2"><strong>Nombre(s):</strong> (1) <?= htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellidos']) ?></td>
            <td colspan="2" style="padding: 0;">
                <table style="width: 100%; border: none; margin: 0; padding: 0;">
                    <tr>
                        <td style="border: none; width: 50%;"><strong>Fecha de<br>elaboración:</strong></td>
                        <td style="border-top: none; border-bottom: none; border-left: 1px solid #000; border-right: none; width: 16.6%; text-align: center;"><?= date('d') ?></td>
                        <td style="border-top: none; border-bottom: none; border-left: 1px solid #000; border-right: none; width: 16.6%; text-align: center;"><?= date('m') ?></td>
                        <td style="border-top: none; border-bottom: none; border-left: 1px solid #000; border-right: none; width: 16.6%; text-align: center;"><?= date('y') ?></td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td colspan="2"><strong>Dirección:</strong> (3) <?= htmlspecialchars($usuario['adscripcion_nombre'] ?? '') ?></td>
            <td colspan="2"><strong>Departamento o Área:</strong> (4) <?= htmlspecialchars($usuario['departamento'] ?? 'N/A') ?></td>
        </tr>
        <tr>
            <td width="35%"><strong>Puesto:</strong> (5) <?= htmlspecialchars($usuario['puesto']) ?></td>
            <td width="20%" class="text-center"><strong>No. Adscripción:</strong><br>(6) <?= htmlspecialchars($usuario['num_adscripcion']) ?></td>
            <td width="25%" class="text-center"><strong>No. Resguardo:</strong><br>(7) <?= htmlspecialchars($usuario['num_resguardo']) ?></td>
            <td width="20%" class="text-center"><strong>Folio SIIA:</strong><br>(8) <?= htmlspecialchars($usuario['folio_siia']) ?></td>
        </tr>
    </table>

    <!-- RELACIÓN DE BIENES -->
    <table>
        <thead>
            <tr>
                <th colspan="7" class="bg-gray text-center">RELACIÓN DE BIENES</th>
            </tr>
            <tr class="bg-gray text-center">
                <th width="15%">No. inventario<br>(9)</th>
                <th width="30%">Descripción<br>(10)</th>
                <th width="12%">Modelo<br>(11)</th>
                <th width="12%">No. Serie<br>(12)</th>
                <th width="10%">Costo<br>(13)</th>
                <th width="8%">Estado<br>físico (14)</th>
                <th width="13%">Ubicación<br>(15)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($bienes)): ?>
            <tr>
                <td colspan="7" class="text-center">No hay bienes asignados a este resguardo.</td>
            </tr>
            <?php else: ?>
                <?php foreach ($bienes as $bien): ?>
                <tr>
                    <td class="text-center"><?= htmlspecialchars($bien['num_inventario']) ?></td>
                    <td><?= htmlspecialchars($bien['descripcion']) ?></td>
                    <td class="text-center"><?= htmlspecialchars($bien['modelo_nombre'] ?? 'N/A') ?></td>
                    <td class="text-center"><?= htmlspecialchars($bien['num_serie'] ?? 'S/N') ?></td>
                    <td class="text-right">$<?= number_format($bien['costo'] ?? 0, 2) ?></td>
                    <td class="text-center"><?= htmlspecialchars($bien['estado'] ?? 'B') ?></td>
                    <td class="text-center"><?= htmlspecialchars($bien['espacio_nombre'] ?? 'N/A') ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- FIRMAS -->
    <table class="signature-table" style="border: none; margin-top: 30px;">
        <tr style="border: none;">
            <td style="border: none; vertical-align: top;">
                <strong>Responsable del Departamento o área</strong><br><br><br>
                <?= htmlspecialchars($responsableArea ?? '') ?><br>
                _______________________________________<br>
                Nombre y Firma
            </td>
            <td style="border: none; vertical-align: top;">
                <strong>Usuario responsable</strong><br><br><br>
                <?= htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellidos']) ?><br>
                _______________________________________<br>
                Nombre y Firma
            </td>
        </tr>
        <tr style="border: none;">
            <td style="border: none; vertical-align: bottom; padding-top: 40px;">
                <strong>Autoriza<br>Director(a)</strong><br><br><br>
                <?= htmlspecialchars($director ?? '') ?><br>
                _______________________________________<br>
                Nombre y Firma
            </td>
            <td style="border: none; vertical-align: bottom; padding-top: 40px;">
                <strong>Recibe formato<br>Área de Inventario</strong><br><br>
                <div style="border: 1px solid #000; height: 80px; width: 80%; margin: 0 auto;"></div>
            </td>
        </tr>
    </table>

    <div class="footer-text">
        <p>
            La presente relación queda estrictamente en responsabilidad del resguardante. Así como también se adquiere el compromiso de que los bienes permanezcan dentro de las instalaciones, salvo previa autorización del jefe inmediato superior. Descrito lo anterior se deslinda a la Universidad de cualquier daño, pérdida o desperfecto que resulte dentro o fuera de la Institución.
        </p>
    </div>
</body>
</html>
