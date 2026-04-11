# Organización del Desarrollo Backend: Rol 4 (Profesor)

Al analizar los requerimientos para el **Rol 4: Profesor** dentro de la versión 4.0 (`requerimientos_v4.md`) y el modelo de datos de la base (`inventario_edificio3_v4.md`), es vital seguir la misma filosofía que con el resto del sistema, pero aplicando el esquema estricto del **Modelo Dual de Resguardo (Edificio / Carrera)**.

A diferencia del administrador, el profesor opera con grandes restricciones de consulta y cuenta con múltiples identificadores paralelos, por lo que el esquema de desarrollo será el siguiente:

---

## 1. Arquitectura Centralizada vs Rutas Diferenciadas

Por el principio *DRY* (Don't Repeat Yourself), **no** duplicaremos los controladores del Administrador en copias idénticas para Profesores (ej. no existirá un `ProfesorBienController`). 

Para lograr la segmentación visual por módulos que indica el requerimiento, la estrategia será:

1.  **Scope de Pertenencia Sensible:** Modificar internamente los controladores actuales (`BienController`, `EspacioController`, `PrestamoController`) para que, cuando la sesión sea de un profesor, **autofiltren** el listado asegurándose de que `responsable_id` empate con la sesión actual. 
2.  **Rutas Alias/Exclusivas:** En `routes.php` abriremos un identificador explícito `// Rol 4: Profesor` y agruparemos las rutas allí bajo el prefijo `/api/profesor/...`. Estas apuntarán a los controladores ya centralizados, pero mantendrán un mapa claro para el consumo del frontend.

---

## 2. Mapa de Trabajo por Módulos (Rol Profesor)

Si el trabajo se divide, este es el *"roadmap"* exacto a desarrollar para cumplir con todos los requerimientos funcionales del profesor:

### FASE 1: Autenticación, Acceso y Seguridad (Módulo 1)
*   **RF-065 & RF-066:** Garantizar que en el frontend el login lo mande a su propio Dashboard. Por el lado del Backend, bastará con el payload del endpoint de Login general y proteger las rutas del profesor a través del JWT.
*   **Validación Crítica (Seguridad):** Evitar recibir `$request->query['mi_usuario_id']` del frontend. Por seguridad, todos los cruces y listados donde diga `responsable_id = X`, esa X debe extraerse **solo y a partir del TOKEN JWT** (`$request->user->id`). 

### FASE 2: Consultas por Contexto de Resguardo (Módulos 2 y 3)
La base fundamental de la versión 4.0. El profesor entra a ver qué tiene a su cargo, jugando los "dos roles" (carrera y edificio) dentro de su perfil.

*   **Módulo 2 (Consulta de Espacios Asignados - RF-067):**
    *   Endpoint: `GET /api/profesor/mis-espacios`
    *   Técnica técnica: `EspacioController@index` deberá unir (JOIN) `responsables_espacio` validando que pertenezcan al profesor actual y retornando sólo dichas entidades.
*   **Módulo 3 (Bienes por Contexto - RF-068 y 068b):**
    *   Endpoint 'Mis Espacios' (Adscrito a salones): `GET /api/profesor/bienes?contexto_resguardo=edificio`
    *   Endpoint 'Mi Cubículo' (Adscrito a la carrera): `GET /api/profesor/bienes?contexto_resguardo=carrera`
    *   Lógica: `BienController` responderá aplicando siempre el *WHERE* a ambas variables.

### FASE 3: Transacciones de Préstamo (Módulo 4)
*   **Módulo 4 (Solicitud entre Maestros - RF-070 a RF-074):**
    *   Endpoints: `POST /api/profesor/prestamos` y `GET /api/profesor/prestamos`.
    *   **Peligro / Validación Backend:** Es imperativo validar que, al crear un préstamo (`PrestamoController@store`), los `bien_id` recibidos pasen por un `SELECT responsable_id FROM bienes`. Si no pertenece a su ID, el sistema debe disparar error. (Evita fraude por IDOR).
    *   Al guardar en BD la petición, el sistema ejecutará o dejará fluir el Trigger/Notificación hacia los Administradores de manera transaccional.

### FASE 4: Refactorización de Cierres y Plantillas PDF (Módulo 8)
Para que el reporte concuerde con el estándar de Calidad (`2. Resguardo Individual 2025.md` y `11 GEOVANNI 2025.md`):

*   **RF-041b (Bienes separados por contexto):**
    *   Endpoint: `GET /api/reportes/resguardo/{id}?contexto=carrera` (o `edificio`).
    *   Cambio fundamental: El `ReporteController` dejará de usar el dato estático del usuario local, y **pasará a buscar la información fresca del contexto a la tabla `profesor_identificadores`**. Con ella, armará el `Puesto`, `Formato del SIIA`, y el **Nomenclátor de Resguardo** combinando  `adscripcion.clave` + `num_profesor`.

---

## 3. Resumen de Flujo Óptimo a Ejecutar

Para proceder con tu código, daremos los siguientes pasos (sin duplicar controladores, solo expandiremos su alcance):
1.  Inyectar en `routes.php` la estructura separada y bien comentada del Profesor.
2.  Adecuar `ReporteController` para nutrir la vista `pdf_resguardo.php` con los identificadores correctos en dualidad de contexto.
3.  Revisar en los controladores (`BienController` y `EspacioController`) que entiendan correctamente el parametro cruzado de los profesores a su sesión JWT o parámetros actuales.
