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
    .header { text-align: center; margin-bottom: 12px; }
    .header h1 { font-size: 13pt; margin: 0 0 2px 0; text-transform: uppercase; }
    .header h2 { font-size: 11pt; margin: 0 0 6px 0; }
    .header p  { font-size: 9pt; margin: 2px 0; }
    hr { border: none; border-top: 1.5px solid #000; margin: 10px 0; }
    h3 { font-size: 10pt; text-transform: uppercase; margin: 8px 0 4px 0; border-bottom: 1px solid #ccc; padding-bottom: 2px; }
    .grid { width: 100%; }
    .grid td { font-size: 9.5pt; padding: 2px 6px; vertical-align: top; }
    .grid .label { font-weight: bold; width: 28%; }
    .col-half { width: 48%; display: inline-block; vertical-align: top; }
    table.split { width: 100%; border-collapse: collapse; }
    table.split td { vertical-align: top; width: 50%; padding: 0 8px 0 0; }
    table.bienes { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 8.5pt; }
    table.bienes th { background: #ccc; border: 1px solid #666; padding: 4px 5px; text-align: center; }
    table.bienes td { border: 1px solid #888; padding: 3px 5px; }
    .motivos td { padding: 2px 10px; font-size: 9pt; }
    .motivos .check { font-size: 12pt; }
    .firmas { width: 100%; margin-top: 24px; }
    .firmas td { text-align: center; width: 25%; padding: 4px 8px; font-size: 9pt; }
    .linea { border-top: 1px solid #000; width: 85%; margin: 28px auto 4px auto; }
</style>
</head>
<body>
<div class="header">
    <h1>Universidad Tecnológica de la Costa</h1>
    <h2>Movimientos Internos de Bienes</h2>
    <p><strong>Fecha de emisión:</strong> 07/08/2025 &nbsp;&nbsp; <strong>Sistema de Gestión de la Calidad:</strong> Rev. 02</p>
</div>
<hr>

<p><strong>Fecha del Movimiento:</strong> <?= htmlspecialchars($fecha ?? date('d/m/Y')) ?></p>
<hr>

<table class="split">
<tr>
<td>
    <h3>Responsable — BAJA</h3>
    <table class="grid">
        <tr><td class="label">No. Resguardo:</td><td><?= htmlspecialchars($responsableBaja['num_resguardo'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Folio SIIA:</td><td><?= htmlspecialchars($responsableBaja['folio_siia'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Nombre:</td><td><?= htmlspecialchars(strtoupper(($responsableBaja['nombre'] ?? '') . ' ' . ($responsableBaja['apellidos'] ?? ''))) ?></td></tr>
        <tr><td class="label">Dirección:</td><td><?= htmlspecialchars($responsableBaja['adscripcion_nombre'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Departamento:</td><td><?= htmlspecialchars($responsableBaja['adscripcion_nombre'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Puesto:</td><td><?= htmlspecialchars($responsableBaja['puesto'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Adscripción:</td><td><?= htmlspecialchars($responsableBaja['num_adscripcion'] ?? 'N/A') ?></td></tr>
    </table>
</td>
<td>
    <h3>Responsable — ALTA</h3>
    <table class="grid">
        <tr><td class="label">No. Resguardo:</td><td><?= htmlspecialchars($responsableAlta['num_resguardo'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Folio SIIA:</td><td><?= htmlspecialchars($responsableAlta['folio_siia'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Nombre:</td><td><?= htmlspecialchars(strtoupper(($responsableAlta['nombre'] ?? '') . ' ' . ($responsableAlta['apellidos'] ?? ''))) ?></td></tr>
        <tr><td class="label">Dirección:</td><td><?= htmlspecialchars($responsableAlta['adscripcion_nombre'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Departamento:</td><td><?= htmlspecialchars($responsableAlta['adscripcion_nombre'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Puesto:</td><td><?= htmlspecialchars($responsableAlta['puesto'] ?? 'N/A') ?></td></tr>
        <tr><td class="label">Adscripción:</td><td><?= htmlspecialchars($responsableAlta['num_adscripcion'] ?? 'N/A') ?></td></tr>
    </table>
</td>
</tr>
</table>
<hr>

<h3>Motivo del Movimiento</h3>
<table class="motivos">
<?php
$motivos   = ['cambio_usuario' => 'Cambio de usuario', 'prestamo' => 'Préstamo', 'revision' => 'Revisión', 'reparacion' => 'Reparación', 'otros' => 'Otros'];
$motivoKey = $motivo ?? '';
foreach ($motivos as $key => $label): 
    $tick = ($motivoKey === $key) ? '☑' : '☐';
?>
<tr><td class="check"><?= $tick ?></td><td><?= $label ?></td></tr>
<?php endforeach; ?>
</table>
<?php if (!empty($observaciones)): ?>
<p><strong>Observaciones:</strong> <?= htmlspecialchars($observaciones) ?></p>
<?php endif; ?>
<hr>

<h3>Relación de Bienes</h3>
<table class="bienes">
<thead>
<tr>
    <th>No. Inventario</th><th>Descripción</th><th>Modelo</th>
    <th>Serie</th><th>Marca</th><th>Costo</th><th>Factura</th><th>Ubicación</th>
</tr>
</thead>
<tbody>
<?php foreach ($bienes as $b): ?>
<tr>
    <td><?= htmlspecialchars($b['num_inventario'] ?? '') ?></td>
    <td><?= htmlspecialchars(strtoupper($b['descripcion'] ?? '')) ?></td>
    <td><?= htmlspecialchars($b['modelo_nombre'] ?? 'N/A') ?></td>
    <td><?= htmlspecialchars($b['num_serie'] ?? 'S/N') ?></td>
    <td><?= htmlspecialchars($b['marca_nombre'] ?? 'N/A') ?></td>
    <td>$<?= number_format((float)($b['costo'] ?? 0), 2) ?></td>
    <td><?= htmlspecialchars($b['num_factura'] ?? 'N/A') ?></td>
    <td><?= htmlspecialchars($b['espacio_nombre'] ?? 'N/A') ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<hr>

<h3>Firmas</h3>
<table class="firmas">
<tr>
    <td><div class="linea"></div><strong>Resp. Área (Baja)</strong></td>
    <td><div class="linea"></div><strong>Usuario (Baja)</strong></td>
    <td><div class="linea"></div><strong>Resp. Área (Alta)</strong></td>
    <td><div class="linea"></div><strong>Usuario (Alta)</strong></td>
</tr>
</table>
</body>
</html>
