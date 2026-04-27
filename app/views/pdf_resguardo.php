<?php
/**
 * Plantilla HTML/CSS para el PDF de Resguardo Individual.
 * Basada en la plantilla oficial: "2. Resguardo Individual 2025.md"
 * Variables esperadas: $usuario, $bienes, $responsableArea, $director
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
    body { font-family: Helvetica, Arial, sans-serif; font-size: 10pt; color: #111; margin: 0; }
    .header { text-align: center; margin-bottom: 12px; border-bottom: 2px solid #000; padding-bottom: 10px; }
    .header h1 { font-size: 14pt; margin: 0 0 4px 0; text-transform: uppercase; }
    .header h2 { font-size: 12pt; margin: 0 0 6px 0; font-weight: normal; }
    .header p  { font-size: 9pt; margin: 2px 0; color: #444; }
    h3 { font-size: 11pt; text-transform: uppercase; margin: 15px 0 8px 0; background-color: #eee; padding: 4px; border: 1px solid #ccc; }
    .grid { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
    .grid td { font-size: 9.5pt; padding: 4px 6px; border: 1px solid #ddd; }
    .grid .label { font-weight: bold; width: 25%; background-color: #f9f9f9; }
    table.bienes { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 8.5pt; }
    table.bienes th { background: #e0e0e0; border: 1px solid #666; padding: 5px; text-align: center; }
    table.bienes td { border: 1px solid #888; padding: 4px 5px; text-align: center; }
    table.bienes td.desc { text-align: left; }
    .firmas { width: 100%; margin-top: 40px; table-layout: fixed; }
    .firmas td { text-align: center; padding: 6px 10px; font-size: 9pt; vertical-align: top; }
    .firmas .linea { border-top: 1px solid #000; width: 90%; margin: 40px auto 4px auto; }
    .footer-note { font-size: 8.5pt; margin-top: 30px; color: #333; text-align: justify; line-height: 1.4; border: 1px solid #ccc; padding: 10px; background-color: #fcfcfc; }
    .estado-B { color: #27ae60; font-weight: bold; }
    .estado-R { color: #e67e22; font-weight: bold; }
    .estado-M { color: #e74c3c; font-weight: bold; }
    .sello-box { border: 1px dashed #999; height: 60px; width: 100%; margin-top: 10px; }
</style>
</head>
<body>
<div class="header">
    <h1>UNIVERSIDAD TECNOLÓGICA DE LA COSTA</h1>
    <h2>RESGUARDO INDIVIDUAL DE BIENES</h2>
    <p><strong>Fecha de emisión:</strong> <?= date('d/m/Y') ?> &nbsp;&nbsp;|&nbsp;&nbsp; <strong>Revisión:</strong> Rev. 02</p>
</div>

<h3>Datos del Resguardante</h3>
<table class="grid">
<tr>
    <td class="label">Nombre(s):</td>
    <td colspan="3"><?= htmlspecialchars(strtoupper(($usuario['nombre'] ?? '') . ' ' . ($usuario['apellidos'] ?? ''))) ?></td>
    <td class="label">Fecha de elaboración:</td>
    <td style="text-align: center;">DÍA: <strong><?= date('d') ?></strong> &nbsp; MES: <strong><?= date('m') ?></strong> &nbsp; AÑO: <strong><?= date('Y') ?></strong></td>
</tr>
<tr>
    <td class="label">Dirección:</td>
    <td colspan="3"><?= htmlspecialchars($usuario['adscripcion_nombre'] ?? 'N/A') ?></td>
    <td class="label">Departamento o Área:</td>
    <td><?= htmlspecialchars($usuario['adscripcion_nombre'] ?? 'N/A') ?></td>
</tr>
<tr>
    <td class="label">Puesto:</td>
    <td colspan="3"><?= htmlspecialchars($usuario['puesto'] ?? 'PROFESOR DE ASIGNATURA') ?></td>
    <td class="label">No. Adscripción:</td>
    <td><?= htmlspecialchars($usuario['num_adscripcion'] ?? 'N/A') ?></td>
</tr>
<tr>
    <td class="label">No. Resguardo:</td>
    <td colspan="3"><?= htmlspecialchars($usuario['num_resguardo'] ?? 'N/A') ?></td>
    <td class="label">Folio SIIA:</td>
    <td><?= htmlspecialchars($usuario['folio_siia'] ?? 'N/A') ?></td>
</tr>
</table>

<h3>Relación de Bienes</h3>
<table class="bienes">
<thead>
<tr>
    <th style="width: 15%;">No. Inventario</th>
    <th style="width: 25%;">Descripción</th>
    <th style="width: 12%;">Modelo</th>
    <th style="width: 12%;">No. Serie</th>
    <th style="width: 8%;">Costo</th>
    <th style="width: 8%;">Estado Físico</th>
    <th style="width: 20%;">Ubicación</th>
</tr>
</thead>
<tbody>
<?php foreach ($bienes as $b): ?>
    <?php 
        $estadoClass = '';
        $estadoStr   = strtoupper($b['estado'] ?? 'B');
        if ($estadoStr === 'B' || $estadoStr === 'BUENO' || $estadoStr === 'USABLE') { $estadoClass = 'estado-B'; $estadoStr = 'B'; }
        elseif ($estadoStr === 'R' || $estadoStr === 'REGULAR') { $estadoClass = 'estado-R'; $estadoStr = 'R'; }
        else { $estadoClass = 'estado-M'; $estadoStr = 'M'; }
    ?>
    <tr>
        <td><?= htmlspecialchars($b['num_inventario'] ?? '') ?></td>
        <td class="desc"><?= htmlspecialchars(strtoupper($b['descripcion'] ?? '')) ?></td>
        <td><?= htmlspecialchars($b['modelo_nombre'] ?? 'N/A') ?></td>
        <td><?= htmlspecialchars($b['num_serie'] ?? 'S/N') ?></td>
        <td>$<?= number_format((float)($b['costo'] ?? 0), 2) ?></td>
        <td class="<?= $estadoClass ?>"><?= $estadoStr ?></td>
        <td class="desc"><?= htmlspecialchars($b['ubicacion'] ?? $b['espacio_nombre'] ?? 'N/A') ?></td>
    </tr>
<?php endforeach; ?>
</tbody>
</table>

<div class="footer-note">
    <strong>CLÁUSULA DE RESPONSABILIDAD LEGAL:</strong> La presente relación queda estrictamente en responsabilidad del resguardante. Así como también se adquiere el compromiso de que los bienes permanezcan dentro de las instalaciones, salvo previa autorización del jefe inmediato superior. Descrito lo anterior se deslinda a la Universidad de cualquier daño, pérdida o desperfecto que resulte dentro o fuera de la Institución.
</div>

<table class="firmas">
<tr>
    <td>
        <div class="linea"></div>
        <strong><?= htmlspecialchars(strtoupper($responsableArea ?? '')) ?></strong><br>
        Responsable del Departamento o Área
    </td>
    <td>
        <div class="linea"></div>
        <strong><?= htmlspecialchars(strtoupper(($usuario['nombre'] ?? '') . ' ' . ($usuario['apellidos'] ?? ''))) ?></strong><br>
        Usuario Responsable
    </td>
    <td>
        <div class="linea"></div>
        <strong><?= htmlspecialchars(strtoupper($director ?? '')) ?></strong><br>
        Autoriza - Director(a)
    </td>
    <td style="width: 20%;">
        <div class="sello-box"></div>
        <div style="margin-top: 5px; font-weight: bold; font-size: 8pt;">Recibe formato - Área de Inventario</div>
    </td>
</tr>
</table>

</body>
</html>
