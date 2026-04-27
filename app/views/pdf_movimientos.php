<?php
/**
 * Plantilla HTML/CSS para el PDF de Movimientos Internos de Bienes.
 * Basada en: "3. Movimientos Internos bienes 2025.md"
 * Variables esperadas: $fecha, $responsableBaja, $responsableAlta, $motivo, $observaciones, $bienes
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
    .grid { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    .grid td { font-size: 9pt; padding: 4px 6px; border: 1px solid #ddd; }
    .grid .label { font-weight: bold; width: 30%; background-color: #f9f9f9; }
    .col-half { width: 48%; display: inline-block; vertical-align: top; }
    table.split { width: 100%; border-collapse: collapse; }
    table.split td.side { vertical-align: top; width: 50%; padding: 0 5px; }
    table.bienes { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 8pt; }
    table.bienes th { background: #e0e0e0; border: 1px solid #666; padding: 4px; text-align: center; }
    table.bienes td { border: 1px solid #888; padding: 3px 4px; text-align: center; }
    table.bienes td.desc { text-align: left; }
    .motivos { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    .motivos td { padding: 4px 10px; font-size: 9pt; border: 1px solid #ddd; }
    .motivos .check { font-size: 11pt; text-align: center; width: 30px; }
    .firmas { width: 100%; margin-top: 40px; table-layout: fixed; }
    .firmas td { text-align: center; width: 25%; padding: 4px 8px; font-size: 8.5pt; vertical-align: top; }
    .linea { border-top: 1px solid #000; width: 90%; margin: 30px auto 4px auto; }
</style>
</head>
<body>
<div class="header">
    <h1>UNIVERSIDAD TECNOLÓGICA DE LA COSTA</h1>
    <h2>MOVIMIENTOS INTERNOS DE BIENES</h2>
    <p><strong>Fecha de emisión:</strong> <?= date('d/m/Y') ?> &nbsp;&nbsp;|&nbsp;&nbsp; <strong>Revisión:</strong> Rev. 02</p>
</div>

<div style="text-align: right; margin-bottom: 10px; font-size: 10pt;">
    <strong>Fecha del Movimiento:</strong> DÍA: <strong><?= date('d') ?></strong> &nbsp; MES: <strong><?= date('m') ?></strong> &nbsp; AÑO: <strong><?= date('Y') ?></strong>
</div>

<table class="split">
<tr>
<td class="side" style="padding-right: 10px;">
    <h3>Sección 1: RESPONSABLE — BAJA</h3>
    <table class="grid">
        <tr><td class="label">No. Resguardo:</td><td><?= htmlspecialchars($responsableBaja['num_resguardo'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Folio SIIA:</td><td><?= htmlspecialchars($responsableBaja['folio_siia'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Nombre:</td><td><?= htmlspecialchars(strtoupper(($responsableBaja['nombre'] ?? '') . ' ' . ($responsableBaja['apellidos'] ?? ''))) ?></td></tr>
        <tr><td class="label">Dirección:</td><td><?= htmlspecialchars($responsableBaja['adscripcion_nombre'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Departamento o Área:</td><td><?= htmlspecialchars($responsableBaja['adscripcion_nombre'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Puesto:</td><td><?= htmlspecialchars($responsableBaja['puesto'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Adscripción:</td><td><?= htmlspecialchars($responsableBaja['num_adscripcion'] ?? 'N/A') ?></td></tr>
    </table>
</td>
<td class="side" style="padding-left: 10px;">
    <h3>Sección 2: RESPONSABLE — ALTA</h3>
    <table class="grid">
        <tr><td class="label">No. Resguardo:</td><td><?= htmlspecialchars($responsableAlta['num_resguardo'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Folio SIIA:</td><td><?= htmlspecialchars($responsableAlta['folio_siia'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Nombre:</td><td><?= htmlspecialchars(strtoupper(($responsableAlta['nombre'] ?? '') . ' ' . ($responsableAlta['apellidos'] ?? ''))) ?></td></tr>
        <tr><td class="label">Dirección:</td><td><?= htmlspecialchars($responsableAlta['adscripcion_nombre'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Departamento o Área:</td><td><?= htmlspecialchars($responsableAlta['adscripcion_nombre'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Puesto:</td><td><?= htmlspecialchars($responsableAlta['puesto'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Adscripción:</td><td><?= htmlspecialchars($responsableAlta['num_adscripcion'] ?? 'N/A') ?></td></tr>
    </table>
</td>
</tr>
</table>

<h3>Sección 3: Motivo del Movimiento</h3>
<table class="motivos">
<tr>
<?php
$motivos   = ['cambio_usuario' => 'Cambio de usuario', 'prestamo' => 'Préstamo', 'revision' => 'Revisión', 'reparacion' => 'Reparación', 'otros' => 'Otros'];
$motivoKey = $motivo ?? '';
$i = 0;
foreach ($motivos as $key => $label): 
    $tick = ($motivoKey === $key || ($key === 'otros' && $motivoKey === 'otro')) ? '☑' : '☐';
?>
    <td class="check"><?= $tick ?></td><td><?= $label ?></td>
<?php 
    $i++;
    if ($i % 3 == 0) echo "</tr><tr>";
endforeach; 
// Rellenar celdas vacías si es necesario
if ($i % 3 != 0) {
    $remaining = 3 - ($i % 3);
    for ($j = 0; $j < $remaining; $j++) {
        echo "<td colspan='2'></td>";
    }
}
?>
</tr>
</table>
<?php if (!empty($observaciones)): ?>
<div style="font-size: 9pt; padding: 10px; border: 1px solid #ccc; background-color: #f9f9f9;">
    <strong>Observaciones:</strong> <?= htmlspecialchars($observaciones) ?>
</div>
<?php endif; ?>

<h3>Sección 4: Relación de Bienes</h3>
<table class="bienes">
<thead>
<tr>
    <th style="width: 15%;">No. Inventario Asignado</th>
    <th style="width: 25%;">Descripción</th>
    <th style="width: 10%;">Modelo</th>
    <th style="width: 10%;">No. Serie</th>
    <th style="width: 10%;">Marca</th>
    <th style="width: 8%;">Costo</th>
    <th style="width: 8%;">No. Factura</th>
    <th style="width: 14%;">Ubicación</th>
</tr>
</thead>
<tbody>
<?php foreach ($bienes as $b): ?>
<tr>
    <td><?= htmlspecialchars($b['num_inventario'] ?? '') ?></td>
    <td class="desc"><?= htmlspecialchars(strtoupper($b['descripcion'] ?? '')) ?></td>
    <td><?= htmlspecialchars($b['modelo_nombre'] ?? 'N/A') ?></td>
    <td><?= htmlspecialchars($b['num_serie'] ?? 'S/N') ?></td>
    <td><?= htmlspecialchars($b['marca_nombre'] ?? 'N/A') ?></td>
    <td>$<?= number_format((float)($b['costo'] ?? 0), 2) ?></td>
    <td><?= htmlspecialchars($b['num_factura'] ?? 'N/A') ?></td>
    <td class="desc"><?= htmlspecialchars($b['espacio_nombre'] ?? 'N/A') ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<h3>Sección 6: Firmas y Autorizaciones</h3>
<table class="firmas">
<tr>
    <td>
        <div class="linea"></div>
        <br>
        Nombre del Responsable del Área (BAJA)
    </td>
    <td>
        <div class="linea"></div>
        <strong><?= htmlspecialchars(strtoupper(($responsableBaja['nombre'] ?? '') . ' ' . ($responsableBaja['apellidos'] ?? ''))) ?></strong><br>
        Nombre del Usuario Responsable (BAJA)
    </td>
    <td>
        <div class="linea"></div>
        <br>
        Nombre del Responsable del Área (ALTA)
    </td>
    <td>
        <div class="linea"></div>
        <strong><?= htmlspecialchars(strtoupper(($responsableAlta['nombre'] ?? '') . ' ' . ($responsableAlta['apellidos'] ?? ''))) ?></strong><br>
        Nombre del Usuario Responsable (ALTA)
    </td>
</tr>
</table>
</body>
</html>
