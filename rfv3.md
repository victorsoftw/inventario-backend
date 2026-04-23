# Requerimientos Funcionales por Rol — Sistema Web de Gestión de Inventario (Edificio III)

## Contexto del Sistema

El **Sistema Web de Gestión de Inventario del Edificio III** de la UT Costa tiene cuatro roles de usuario: **Administrador**, **Director**, **Secretaria** y **Profesor**. Cada rol accede a módulos distintos con niveles de permiso específicos. Este documento define los requerimientos funcionales organizados por rol y módulo.

---

## Matriz de Permisos por Módulo y Rol

| Módulo | Administrador | Director | Secretaria | Profesor |
|--------|:-------------:|:--------:|:----------:|:--------:|
| Adscripciones | CRUD | — | — | — |
| Series / Familias / Artículos | CRUD | — | CRUD | — |
| Marcas / Modelos / Tipos | CRUD | — | — | — |
| Edificios / Espacios | CRUD | — | — | — |
| Usuarios (admin, dir, sec) | CRUD | — | — | — |
| Usuarios (profesor) | CRUD | — | CRUD | — |
| Bienes | CRUD | Solo lectura | CRUD | Solo lectura (los suyos) |
| Resguardos | CRUD | Solo lectura | CRUD | Solo lectura (los suyos) |
| Préstamos entre profesores | CRUD | Aviso informativo | CRUD | Crear / Ver los suyos |
| Préstamos externos | CRUD | — | CRUD | — |
| Notificaciones | CRUD | Ver las suyas | Ver las suyas | Ver las suyas |
| Reportes | CRUD | Solo generar | Solo generar | — |
| Auditoría | Solo lectura | — | — | — |
| Folios SIIA / Identificadores | CRUD | — | CRUD | — |

### Reglas importantes de la matriz

- **Director en Préstamos entre profesores:** recibe únicamente notificación informativa (`aviso_director`). **No tiene botón de aprobar ni rechazar.**
- **Secretaria en Usuarios:** solo puede gestionar profesores. La gestión de admin, director y secretaria es exclusiva del administrador.

---

## Regla de Gestión de Usuarios por Rol

| Operación | Administrador | Secretaria |
|-----------|:-------------:|:----------:|
| CRUD Administrador | ✓ | ✗ |
| CRUD Director | ✓ | ✗ |
| CRUD Secretaria | ✓ | ✗ |
| CRUD Profesor | ✓ | ✓ |

> La secretaria **NO puede** crear, editar ni desactivar usuarios con rol administrador, director o secretaria. Solo gestiona profesores. Esta restricción aplica tanto en interfaz como en backend.

---

## Rol 1: Administrador

**Acceso completo a todos los módulos del sistema.**

---

### Módulo 1 — Autenticación y Control de Acceso

| ID | Requerimiento | Estado |
|----|---------------|:------:|
| RF-001 | Permitir login con correo institucional (`@utdelacosta.edu.mx`) y contraseña | Pendiente |
| RF-002 | Generar token JWT con expiración de 8 horas | Pendiente |
| RF-003 | Validar que el usuario esté activo antes de permitir acceso | Pendiente |
| RF-004 | Redirigir al dashboard de administrador tras login exitoso | Pendiente |
| RF-005 | Permitir cerrar sesión | Pendiente |

---

### Módulo 2 — Gestión de Usuarios

> v7.0: Solo el administrador puede crear/editar/eliminar usuarios con rol admin, director o secretaria.

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-006 | Listar todos los usuarios con filtros por rol | Pendiente | |
| RF-007 | Crear usuario (admin, director, secretaria, profesor) | Pendiente | Email único |
| RF-008 | Encriptar contraseñas con bcrypt | Pendiente | |
| RF-009 | Registrar identificadores del profesor (`num_profesor`, adscripción, folio SIIA) por contexto (`edificio` / `carrera`) | Pendiente | Tabla `profesor_identificadores` |
| RF-010 | Editar cualquier usuario | Pendiente | |
| RF-011 | Cambiar contraseña de cualquier usuario | Pendiente | |
| RF-012 | Desactivar usuario (soft delete) | Pendiente | |

---

### Módulo 3 — Gestión de Catálogos

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-013 | Listar series, familias y artículos | Pendiente | Jerarquía de 3 niveles |
| RF-014 | CRUD de series | Pendiente | |
| RF-015 | CRUD de familias | Pendiente | |
| RF-016 | CRUD de artículos | Pendiente | Precio y factura opcionales |
| RF-017 | CRUD de marcas, modelos y tipos de bien | Pendiente | |

---

### Módulo 4 — Estructura Física

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-019 | CRUD de adscripciones jerárquicas | Pendiente | 8 dígitos, 4 niveles |
| RF-020 | CRUD de edificios y espacios | Pendiente | |
| RF-021 | Asignar profesor responsable a espacio con vigencia | Pendiente | |

---

### Módulo 5 — Gestión de Bienes

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-023 | Generar `num_inventario` automáticamente (15 dígitos) | Pendiente | |
| RF-024 | Generar `num_resguardo` automáticamente según contexto (`edificio` / `carrera`) | Pendiente | Trigger usa `profesor_identificadores` |
| RF-025 | Generar código QR con URL al bien | Pendiente | |
| RF-025B | Generar Código de Barras (CODE_128) a partir de `num_inventario` | Implementado | Usa BarcodeService |
| RF-026 | Subir QR, Barcode e imagen del bien a Google Drive | Pendiente | |
| RF-027 | Generar etiqueta ZPL/PDF/HTML para impresora (80x40mm) | Implementado | Endpoint `/api/bienes/@id/etiqueta` |
| RF-028 | Registrar UID de etiqueta NFC (opcional) | Pendiente | |
| RF-029 | Listar bienes con filtros | Pendiente | |
| RF-030 | Editar datos del bien | Pendiente | |
| RF-031 | Cambiar estado del bien (`usable` / `obsoleto` / `baja`) | Pendiente | |

---

### Módulo 6 — Gestión de Préstamos entre Profesores

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-032 | Listar préstamos con filtros y motivo de movimiento | Pendiente | Motivos: `préstamo` / `cambio_usuario` / `revisión` / `reparación` / `otro` |
| RF-033A | Cancelar un préstamo activo con observación (estado `cancelado`) | Pendiente | |
| RF-035 | Registrar devolución de préstamo | Pendiente | |
| RF-036 | Generar PDF de Movimiento Interno de Bienes con secciones BAJA / ALTA y firmas | Pendiente | |
| RF-037 | Subir PDF a Google Drive | Pendiente | |

---

### Módulo 7 — Gestión de Préstamos Externos ★ NUEVO v7.0

> Préstamos a destinos externos al edificio.

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-036A | Registrar un préstamo externo (`destino_externo = TRUE`) | Pendiente | ★ NUEVO v7.0 |
| RF-036B | Registrar nombre del responsable externo y descripción del destino (campos `responsable_externo` / `destino_descripcion`) | Pendiente | ★ NUEVO v7.0 |
| RF-036C | Listar y gestionar préstamos externos igual que los internos | Pendiente | ★ NUEVO v7.0 |

---

### Módulo 8 — Notificaciones

| ID | Requerimiento | Estado |
|----|---------------|:------:|
| RF-038 | Mostrar todas las notificaciones del sistema al administrador | Pendiente |
| RF-039 | Marcar notificación como leída | Pendiente |
| RF-040 | Enviar email de notificación | Pendiente |

---

### Módulo 9 — Reportes y PDFs

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-041 | Generar PDF de Resguardo Individual con 3 firmas, folio SIIA y adscripción por contexto | Pendiente | |
| RF-042 | Generar PDF de Movimientos Internos de Bienes (secciones BAJA / ALTA) | Pendiente | |
| RF-043 | Generar reporte de inventario por espacio (PDF y Excel) | Pendiente | |
| RF-044 | Generar reporte de inventario por edificio | Pendiente | |
| RF-045 | Subir PDFs generados a Google Drive | Pendiente | |

---

### Módulo 10 — Auditoría ★ NUEVO v7.0

> Solo el administrador puede consultar la bitácora. Solo lectura — sin modificaciones.

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-045A | Mostrar historial de auditoría (`INSERT` / `UPDATE` / `DELETE`) con filtros por tabla, usuario y fecha | Pendiente | ★ NUEVO v7.0 — tabla `historial_auditoria` |
| RF-045B | No permitir modificar ni eliminar registros de auditoría (solo lectura) | Pendiente | ★ NUEVO v7.0 |

---

### Módulo 11 — Folios SIIA e Identificadores ★ NUEVO v7.0

> El administrador puede crear, editar y consultar folios SIIA e identificadores de cualquier contexto.

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-045C | CRUD de folios SIIA por profesor y contexto | Pendiente | ★ NUEVO v7.0 — tabla `folios_siia` |
| RF-045D | CRUD de identificadores de profesor (`num_profesor`, adscripción, folio SIIA) por contexto | Pendiente | ★ NUEVO v7.0 — tabla `profesor_identificadores` |

---

## Rol 2: Director

**Solo lectura y notificaciones informativas. No aprueba ni rechaza préstamos. Puede generar reportes.**

---

### Módulo 1 — Autenticación

| ID | Requerimiento | Estado |
|----|---------------|:------:|
| RF-046 | Permitir login de director | Pendiente |
| RF-047 | Redirigir a dashboard de consulta (solo lectura) | Pendiente |

---

### Módulo 2 — Consulta de Inventario y Resguardos

> v7.0: El director solo puede ver bienes y resguardos, sin crear ni editar.

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-049 | Listar bienes con filtros (solo lectura) | Pendiente | |
| RF-050 | Mostrar detalle de bien | Pendiente | |
| RF-050A | Listar resguardos vigentes (solo lectura) | Pendiente | |

---

### Módulo 3 — Notificaciones Informativas ★ NUEVO v7.0

> El director recibe aviso informativo cuando se registra un préstamo entre profesores. Sin botones de acción.

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-051A | Mostrar al director notificaciones de tipo `aviso_director` (solo informativa) | Pendiente | ★ NUEVO v7.0 |
| RF-051B | Permitir al director marcar la notificación como leída | Pendiente | ★ NUEVO v7.0 |
| RF-051C | **No** mostrar opciones de aprobar, rechazar ni gestionar préstamos al director (restricción de interfaz) | Pendiente | ★ NUEVO v7.0 |

---

### Módulo 4 — Reportes

> v7.0: El director puede generar reportes pero no administrar su configuración.

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-051D | Permitir al director generar reportes de inventario, préstamos y resguardos (solo generar — sin CRUD de configuración) | Pendiente | |

---

## Rol 3: Secretaria

**Gestión operativa completa. En usuarios, SOLO puede administrar profesores.**

---

### Módulo 1 — Autenticación

| ID | Requerimiento | Estado |
|----|---------------|:------:|
| RF-052 | Permitir login de secretaria | Pendiente |
| RF-053 | Redirigir a dashboard operativo | Pendiente |

---

### Módulo 2 — Gestión de Usuarios (solo profesores)

> v7.0: La secretaria ÚNICAMENTE puede crear, editar y desactivar usuarios con rol `profesor`. Sin acceso a admin, director ni secretaria.

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-054 | CRUD de usuarios con rol `profesor` únicamente | Pendiente | ★ ACTUALIZADO v7.0 |
| RF-054A | Registrar identificadores del profesor (`num_profesor`, adscripción, folio SIIA) por contexto al dar de alta | Pendiente | Tablas `profesor_identificadores` y `folios_siia` |
| RF-054B | Impedir a la secretaria crear o editar usuarios con rol admin, director o secretaria (restricción de interfaz y backend) | Pendiente | ★ NUEVO v7.0 |

---

### Módulo 3 — Gestión de Catálogos (series, familias, artículos)

| ID | Requerimiento | Estado |
|----|---------------|:------:|
| RF-055 | CRUD de series, familias y artículos | Pendiente |

---

### Módulo 4 — Gestión de Bienes

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-058 | Registrar bienes eligiendo el contexto (`edificio` / `carrera`) — campo `contexto_resguardo` obligatorio | Pendiente | |
| RF-059 | Subir archivos a Google Drive | Pendiente | |
| RF-060 | Editar y gestionar bienes | Pendiente | |

---

### Módulo 5 — Gestión de Resguardos ★ NUEVO v7.0

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-060A | Crear, editar y consultar resguardos | Pendiente | ★ NUEVO v7.0 |

---

### Módulo 6 — Gestión de Préstamos entre Profesores

> v7.0: La secretaria es la única responsable del flujo completo.  
> Estados del préstamo: `pendiente` → `activo` → `devuelto` / `vencido` / `cancelado`  
> **No existen estados `aprobado` ni `rechazado`.**

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-061 | Gestionar el flujo completo: registrar, activar, devolver o cancelar préstamos | Pendiente | |
| RF-061A | Registrar el motivo del movimiento (`prestamo` / `cambio_usuario` / `revision` / `reparacion` / `otro`) | Pendiente | |
| RF-062 | Generar PDF de Movimiento Interno de Bienes y marcarlo como `para_secretaria = TRUE` en `documentos_generados` | Pendiente | |

---

### Módulo 7 — Gestión de Préstamos Externos ★ NUEVO v7.0

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-062A | Registrar y gestionar préstamos externos (`destino_externo = TRUE`) | Pendiente | ★ NUEVO v7.0 |

---

### Módulo 8 — Notificaciones

> v7.0: La secretaria recibe notificaciones de tipo `formato_secretaria` con acceso directo al PDF para imprimir.

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-063 | Mostrar notificaciones de préstamos a la secretaria | Pendiente | |
| RF-063A | Mostrar notificaciones de tipo `formato_secretaria` con acceso directo al PDF | Pendiente | ★ NUEVO v7.0 |
| RF-063B | Marcar la notificación como leída al acceder al formato | Pendiente | ★ NUEVO v7.0 |

---

### Módulo 9 — Reportes

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-064 | Generar resguardos y reportes (PDFs oficiales con folio SIIA y adscripción por contexto) | Pendiente | |

---

### Módulo 10 — Folios SIIA e Identificadores ★ NUEVO v7.0

> La secretaria puede crear y editar folios SIIA e identificadores de profesor igual que el administrador.

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-064A | CRUD de folios SIIA e identificadores de profesor | Pendiente | ★ NUEVO v7.0 |

---

## Rol 4: Profesor

**Acceso a sus propios bienes por contexto (`edificio` / `carrera`), consulta de resguardos y solicitud de préstamos entre profesores.**

---

### Módulo 1 — Autenticación

| ID | Requerimiento | Estado |
|----|---------------|:------:|
| RF-065 | Permitir login de profesor | Pendiente |
| RF-066 | Redirigir a vista de espacios asignados | Pendiente |

---

### Módulo 2 — Mis Espacios (contexto `edificio`) ★ NUEVO v7.0

> El profesor ve los bienes de sus espacios filtrados por `bienes.contexto_resguardo = 'edificio'`.

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-067 | Listar espacios asignados al profesor (aulas y laboratorios) | Pendiente | |
| RF-067A | Mostrar módulo "Mis espacios" con bienes de contexto `edificio` | Pendiente | ★ NUEVO v7.0 |

---

### Módulo 3 — Mi Cubículo (contexto `carrera`) ★ NUEVO v7.0

> El profesor ve los bienes de uso personal filtrados por `bienes.contexto_resguardo = 'carrera'`.

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-067B | Mostrar módulo "Mi cubículo" con bienes de contexto `carrera` | Pendiente | ★ NUEVO v7.0 |

---

### Módulo 4 — Consulta de Bienes y Resguardos

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-068 | Listar bienes de sus espacios asignados (solo lectura), filtrado por `contexto_resguardo` | Pendiente | |
| RF-069 | Mostrar detalle del bien con código QR | Pendiente | |
| RF-069A | Mostrar al profesor sus resguardos vigentes (solo lectura) | Pendiente | ★ NUEVO v7.0 |

---

### Módulo 5 — Solicitud de Préstamos entre Profesores

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-070 | Crear solicitud de préstamo con motivo de movimiento (`motivo_movimiento`) | Pendiente | |
| RF-071 | Seleccionar bienes de sus espacios para el préstamo | Pendiente | |
| RF-072 | Seleccionar al profesor receptor | Pendiente | |
| RF-073 | Notificar automáticamente: `aviso_director` al director y `formato_secretaria` a la secretaria (trigger diferencia por rol) | Pendiente | |
| RF-074 | Listar sus préstamos activos e históricos | Pendiente | |

---

### Módulo 6 — Notificaciones ★ NUEVO v7.0

| ID | Requerimiento | Estado | Nota |
|----|---------------|:------:|------|
| RF-074A | Mostrar al profesor sus notificaciones propias (estado de sus préstamos) | Pendiente | ★ NUEVO v7.0 |

---

## Resumen de Cambios en v7.0

| ID afectado | Cambio | Tipo |
|-------------|--------|------|
| RF-054, RF-054B | Secretaria restringida: solo gestiona profesores, no admin/dir/sec | ACTUALIZADO |
| RF-045A, RF-045B | Módulo de Auditoría: solo el admin puede ver, solo lectura | NUEVO |
| RF-045C, RF-045D | CRUD de Folios SIIA e Identificadores para admin | NUEVO |
| RF-036A, RF-036B, RF-036C | Módulo de Préstamos Externos para admin y secretaria | NUEVO |
| RF-051A, RF-051B, RF-051C | Director: notificaciones informativas sin botones de acción | NUEVO |
| RF-051D | Director puede generar reportes | NUEVO |
| RF-060A | Secretaria puede crear y editar resguardos | NUEVO |
| RF-062A | Secretaria gestiona préstamos externos | NUEVO |
| RF-063A, RF-063B | Notificación tipo `formato_secretaria` con acceso directo a PDF | NUEVO |
| RF-064A | Secretaria: CRUD de folios SIIA e identificadores | NUEVO |
| RF-067A | Profesor: módulo "Mis espacios" (contexto `edificio`) | NUEVO |
| RF-067B | Profesor: módulo "Mi cubículo" (contexto `carrera`) | NUEVO |
| RF-069A | Profesor: ver sus resguardos vigentes | NUEVO |
| RF-074A | Profesor: ver sus notificaciones propias | NUEVO |