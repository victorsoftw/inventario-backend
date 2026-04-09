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
    .header { text-align: center; margin-bottom: 12px; }
    .header h1 { font-size: 13pt; margin: 0 0 2px 0; text-transform: uppercase; }
    .header h2 { font-size: 11pt; margin: 0 0 6px 0; }
    .header p  { font-size: 9pt; margin: 2px 0; }
    hr { border: none; border-top: 1.5px solid #000; margin: 10px 0; }
    h3 { font-size: 10pt; text-transform: uppercase; margin: 8px 0 4px 0; border-bottom: 1px solid #ccc; padding-bottom: 2px; }
    .grid { width: 100%; }
    .grid td { font-size: 9.5pt; padding: 2px 6px; vertical-align: top; }
    .grid .label { font-weight: bold; width: 35%; }
    table.bienes { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 8.5pt; }
    table.bienes th { background: #ccc; border: 1px solid #666; padding: 4px 5px; text-align: center; }
    table.bienes td { border: 1px solid #888; padding: 3px 5px; }
    .firmas { width: 100%; margin-top: 30px; }
    .firmas td { text-align: center; padding: 6px 10px; font-size: 9pt; }
    .firmas .linea { border-top: 1px solid #000; width: 85%; margin: 30px auto 4px auto; }
    .footer-note { font-size: 8pt; margin-top: 14px; color: #444; }
    .estado-B { color: #27ae60; font-weight: bold; }
    .estado-R { color: #e67e22; font-weight: bold; }
    .estado-M { color: #e74c3c; font-weight: bold; }
</style>
</head>
<body>
<div class="header">
    <h1>Universidad Tecnológica de la Costa</h1>
    <h2>Resguardo Individual de Bienes</h2>
    <p><strong>Fecha de emisión:</strong> <?= date('d/m/Y') ?> &nbsp;&nbsp; <strong>Sistema de Gestión de la Calidad:</strong> Rev. 02</p>
</div>
<hr>

<h3>Datos del Resguardante</h3>
<table class="grid">
<tr>
    <td class="label">Nombre:</td>
    <td><?= htmlspecialchars(strtoupper(($usuario['nombre'] ?? '') . ' ' . ($usuario['apellidos'] ?? ''))) ?></td>
    <td class="label">Fecha de elaboración:</td>
    <td><?= date('d/m/Y') ?></td>
</tr>
<tr>
    <td class="label">Dirección:</td>
    <td><?= htmlspecialchars($usuario['adscripcion_nombre'] ?? 'N/A') ?></td>
    <td class="label">Departamento o Área:</td>
    <td><?= htmlspecialchars($usuario['adscripcion_nombre'] ?? 'N/A') ?></td>
</tr>
<tr>
    <td class="label">Puesto:</td>
    <td><?= htmlspecialchars($usuario['puesto'] ?? 'PROFESOR DE ASIGNATURA') ?></td>
    <td class="label">No. Adscripción:</td>
    <td><?= htmlspecialchars($usuario['num_adscripcion'] ?? $usuario['num_adscripcion'] ?? 'N/A') ?></td>
</tr>
<tr>
    <td class="label">No. Resguardo:</td>
    <td><?= htmlspecialchars($usuario['num_resguardo'] ?? 'N/A') ?></td>
    <td class="label">Folio SIIA:</td>
    <td><?= htmlspecialchars($usuario['folio_siia'] ?? 'N/A') ?></td>
</tr>
</table>
<hr>

<h3>Relación de Bienes</h3>
<table class="bienes">
<thead>
<tr>
    <th>No. Inventario</th>
    <th>Descripción</th>
    <th>Modelo</th>
    <th>No. Serie</th>
    <th>Costo</th>
    <th>Estado</th>
    <th>Ubicación</th>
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
        <td><?= htmlspecialchars(strtoupper($b['descripcion'] ?? '')) ?></td>
        <td><?= htmlspecialchars($b['modelo_nombre'] ?? 'N/A') ?></td>
        <td><?= htmlspecialchars($b['num_serie'] ?? 'S/N') ?></td>
        <td>$<?= number_format((float)($b['costo'] ?? 0), 2) ?></td>
        <td class="<?= $estadoClass ?>"><?= $estadoStr ?></td>
        <td><?= htmlspecialchars($b['ubicacion'] ?? $b['espacio_nombre'] ?? 'N/A') ?></td>
    </tr>
<?php endforeach; ?>
</tbody>
</table>
<hr>

<h3>Responsables</h3>
<table class="firmas">
<tr>
    <td>
        <div class="linea"></div>
        <strong><?= htmlspecialchars(strtoupper($responsableArea ?? 'Responsable del Área')) ?></strong><br>
        Responsable del Área
    </td>
    <td>
        <div class="linea"></div>
        <strong><?= htmlspecialchars(strtoupper(($usuario['nombre'] ?? '') . ' ' . ($usuario['apellidos'] ?? ''))) ?></strong><br>
        Usuario Responsable
    </td>
    <td>
        <div class="linea"></div>
        <strong><?= htmlspecialchars(strtoupper($director ?? 'Director General')) ?></strong><br>
        Director
    </td>
</tr>
</table>

<p class="footer-note">La presente relación queda bajo responsabilidad del resguardante. Los bienes deben permanecer dentro de la institución salvo autorización.</p>
</body>
</html>
