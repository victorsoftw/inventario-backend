# Organización del Desarrollo Backend: Rol 2 (Director)

Al analizar los requerimientos para el **Rol 2: Director** dentro de la versión 4.0 (`requerimientos_v4.md`) y el esquema de base de datos (`inventario_edificio3_v4.md`), el reto principal no radica en construir consultas complejas o cruces de seguridad (como lo fue con el Profesor), sino en **garantizar una política estricta de CERO modificaciones (Solo Lectura)**.

El Director funge como un "Dios observador": tiene el mismo alcance visual que un Administrador, pero sin la capacidad de alterar registros, transferir bienes, ni dar de baja a usuarios.

---

## 1. Arquitectura de Bloqueo (Principio *Read-Only*)

Siguiendo el principio de *DRY* (Don't Repeat Yourself), **no crearemos un `DirectorController`**. Aprovecharemos la lógica robusta que ya tienen los controladores centrales (`BienController`, `CatalogoController`, `EspacioController`), pero con un acercamiento distinto en las rutas:

1.  **Middleware de Solo Lectura (`ReadOnlyMiddleware` o similar):**
    Una política de intercepción que verifique dos cosas: Si el rol es "director", automáticamente rechaza peticiones cuyo verbo HTTP sea distinto a `GET` (bloqueando de tajo cualquier `POST`, `PUT`, `PATCH`, `DELETE`).
2.  **Rutas Agrupadas o Híbridas:** 
    Añadiremos un segmento agrupado `// Rol 2: Director` en `routes.php` para apuntar a las vistas. Alternativamente (y más limpio), podemos aflojar el `AdminOrSecretariaMiddleware` para permitirle el paso al Director en módulos específicos, pero exigiendo su candado de *read-only*.

---

## 2. Mapa de Trabajo por Módulos y Fases (Rol Director)

Si se asigna este rol a un desarrollador, las fases de construcción en el backend deben seguir este orden cronológico para cumplir todos los Requerimientos Funcionales (RF):

### FASE 1: Autenticación y Redirección (Módulo 1)
*   **RF-046 y RF-047:** Permitir el login.
*   **Lógica Frontend/Backend:** En `AuthController@login`, se debe identificar que si `$rolNombre === 'director'`, la respuesta JWT incluya un `redirect: /director/dashboard` (o el panel consulta principal), asegurando que su sesión inicie donde debe.

### FASE 2: Consultas Globales / Vista Helicóptero (Módulos 2 y 3)
A diferencia del Profesor, el Director **NO** filtra por su `user_id`. Él ve todo el modelo V4.0.

*   **Módulo 2 (Consulta de Catálogos - RF-048):**
    *   Endpoints: `GET /api/catalogos/series`, `/api/catalogos/marcas`, etc.
    *   Regla: El Director debe recuperar permisos `GET` a las mismas áreas de catálogo que consulta la Secretaria, pero con el freno de mano puesto para los métodos de guardado.
*   **Módulo 3 (Visión del Inventario Total - RF-049 y RF-050):**
    *   Endpoints: `GET /api/bienes` y su detalle.
    *   Regla: Su token pasará derecho por las validaciones (verá todos los contextos: Carrera y Edificio) y podrá aplicar los filtros genéricos de `estado`, `edificio`, etc. La meta es no restringirlo a un `responsable_id`.

### FASE 3: Fiscalización y Auditoría (Módulo 4: Reportes)
*   **RF-051 (Visualizar Reportes Generados):**
    *   Endpoints: `GET /api/reportes/inventario`, `/api/reportes/resguardo/{id}`, etc.
    *   **Peculiaridad de Negocio:** El documento dice *"sin generar nuevos"*. Generalmente, los endpoints actuales de `ReporteController` **crean** el PDF al vuelo y lo suben a Drive. 
    *   **Estrategia:** Deberemos decidir si al Director se le bloquean las rutas de generación profunda, o si simplemente sus botones de Frontend apuntan a los historiales en *Google Drive*. A nivel Backend, se le puede conceder permiso a los métodos `GET` en el bloque de `/reportes` para obtener vistas visuales.

---

## 3. Resumen Técnico a Implementar

Para darle vida al Director, ejecutaremos los siguientes pasos en código:
1.  **Middleware Específico:** Crear un `DirectorReadOnlyMiddleware` que blinde las transacciones (o adecuar el de Admin apuntando al verbo GET).
2.  **Ajuste del Router:** Liberar las compuertas de lectura en `routes.php` para su Rol.
3.  **Ajuste Mínimo en Controladores:** Garantizar que las validaciones estrictas que le pusimos al Profesor en la Fase 1, no colisionen con los grandes permisos de lectura que ostenta el Director.
