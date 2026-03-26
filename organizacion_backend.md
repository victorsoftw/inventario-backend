# Organización del Desarrollo Backend (API REST)

Al analizar los requerimientos (`rf.md`) y el diseño de la base de datos (`codigobd.md`, `disenobd.md`), es evidente que muchos roles comparten funcionalidades (por ejemplo, el Administrador y la Secretaria hacen casi lo mismo en operaciones, y el Director solo lee). 

Para organizar el trabajo adecuadamente entre dos desarrolladores (Dev A y Dev B) y no pisarse los talones ni duplicar código, propongo la siguiente estrategia y división de tareas.

---

## 1. Arquitectura Centralizada (Evitar duplicar código por rol)

El problema de pensar en "Módulos por Rol" es que terminas haciendo un `AdminUsuariosController` y un `SecretariaUsuariosController`. Esto viola el principio DRY (Don't Repeat Yourself).

**La solución:**
1. **Rutas y Controladores Únicos:** Crea un solo `BienController`. Las rutas deben ser genéricas, ej: `GET /api/bienes` o `POST /api/bienes`.
2. **Middlewares de Autorización:** La magia la hace un Middleware. Por ejemplo:
   - `POST /api/bienes` (Crear un bien) -> Middleware permite pasar solo si `rol IN ('administrador', 'secretaria')`.
   - `GET /api/bienes` (Listar bienes) -> Middleware permite pasar a `('administrador', 'secretaria', 'director')`.
3. **Lógica condicional para el Profesor:** El profesor solo ve sus cosas. En tu `BienController`, al hacer el listado, agregas una condición SQL dinámica: 
   ```php
   if ($usuario->rol == 'profesor') {
       $sql .= " WHERE responsable_id = :user_id ";
   }
   ```
   De esta manera, con el **mismo endpoint**, el admin ve todo y el profesor ve solo lo suyo.

---

## 2. División de Tareas Sugerida (Roadmap)

La división ideal es por **Dominios de Datos**. Mientras uno trabaja con el personal y lugares físicos, el otro trabaja con el catálogo y los objetos.

### FASE 1: La Base (Hacerlo juntos o asignar a 1 persona)
Esta fase es crítica porque todo lo demás depende de ella. Es mejor que lo haga 1 sola persona rápidamente para no bloquear.
*   **Desarrollador A:** Módulo 1 (Autenticación). Login, generación/validación del token JWT, y el Middleware de Roles.
*   **Desarrollador B:** Preparar la arquitectura del framework, conexión a BD, clases de respuesta estándar JSON.

### FASE 2: Desarrollo Paralelo - Entidades Independientes
Ambos pueden trabajar al mismo tiempo porque estas entidades no interfieren entre sí.

*   **Desarrollador A (Gestión Humana y Espacios):**
    *   Módulo 2: API de Usuarios (CRUD, encriptación, edición).
    *   Módulo 4: API de Estructura Física (Adscripciones, Edificios, Espacios). Asignar un responsable a un espacio.
*   **Desarrollador B (Catálogos Base):**
    *   Módulo 3: Gestión de Catálogos (Endpoints para Series, Familias, Artículos, Tipos de bien, Marcas y Modelos). Es puro CRUD pero es necesario para la Fase 3.

### FASE 3: El Núcleo del Sistema (Bienes y Préstamos)
Aquí se concentra la lógica más compleja del negocio.

*   **Desarrollador B (Vida del Bien):**
    *   Módulo 5: Gestión de Bienes. (Hacer el insert complejo del bien referenciando catálogos y espacios).
    *   Integración con almacenamiento: Clase utilitaria para subir imágenes a Google Drive.
    *   Generación del Código QR en el backend y registro en BD.
*   **Desarrollador A (Movimientos y Operaciones):**
    *   Módulo 6: Préstamos. Lógica de transacciones (aprobar/rechazar) y validación de que un profesor no preste algo que no es suyo.
    *   Módulo 7: Notificaciones. Enviar correo/alerta cuando un préstamo cambie de estado.

### FASE 4: Cierre, Reportes y Ajustes de Roles
*   **Desarrollador A (Documentos):**
    *   Módulo 8: Generación de PDFs. Implementar la librería (TCPDF/DomPDF) y generar los Resguardos e Inventarios. Subir esos PDFs a Google Drive llamando a la clase utilitaria que hizo el Dev B.
*   **Desarrollador B (Vistas y Filtros por Rol):**
    *   Asegurar las vistas del Director: Probar los endpoints de consulta de bienes, espacios y catálogos usando un token de Director para confirmar el acceso read-only.
    *   Ajustes de Profesor: Confirmar que el filtro `WHERE responsable_id` funcione correctamente en módulos de bienes y espacios.

---

## 3. Consejos Técnicos Clave para ambos
1.  **Aprovechen la Base de Datos:** Los triggers como `asignar_num_profesor` o `generar_num_resguardo` ya están configurados en su BD (`codigobd.md`). ¡No intenten calcular estos valores en PHP! Solo hagan el `INSERT`, obtengan el último ID, hagan un `SELECT` de ese ID y retornen al frontend los valores generados automáticamente.
2.  **Servicios Compartidos:** Si van a usar Google Drive, creen un archivo `app/services/GoogleDriveService.php`. Así, tanto el Dev B (al subir fotos de bienes) como el Dev A (al subir PDFs de préstamos) usarán el mismo canal.
3.  **Transacciones SQL (`BEGIN`, `COMMIT`, `ROLLBACK`):** El Desarrollador A debe ser muy cuidadoso en el módulo de préstamos. Cuando se aprueba un préstamo, se inserta en `prestamos`, luego en `prestamo_bienes` y se actualiza el estado en `bienes`. Todo debe ir en una transacción, para que si un paso falla, no queden datos corruptos.
