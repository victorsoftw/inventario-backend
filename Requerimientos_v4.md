**Universidad Tecnológica de la Costa**

Dirección de Tecnologías de la Información

**ANÁLISIS Y REQUERIMIENTOS**

Sistema Web de Gestión de Inventario --- Edificio III

Versión 4.0 \| Santiago Ixcuintla, Nayarit --- 2026

> 📌 v4.0: Requerimientos actualizados para reflejar el modelo dual de resguardo (edificio / carrera), nueva tabla profesor_identificadores, campo contexto_resguardo en bienes y lógica de trigger actualizada.

**REQUERIMIENTOS FUNCIONALES**

Los requerimientos funcionales están organizados por rol de usuario. Cada rol tiene sus módulos específicos con los permisos correspondientes.

**Rol 1: Administrador**

El administrador tiene acceso completo a todos los módulos del sistema con permisos de lectura y escritura.

**Módulo 1: Autenticación y Control de Acceso**

  ------------------------------------------------------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                                                                            **Estado**   **Nota**
  ------------ -------------------------------------------------------------------------------------------- ------------ -------------
  **RF-001**   El sistema debe permitir login con correo institucional (@utdelacosta.edu.mx) y contraseña   Pendiente    

  **RF-002**   El sistema debe generar token JWT con expiración de 8 horas                                  Pendiente    

  **RF-003**   El sistema debe validar que el usuario esté activo                                           Pendiente    

  **RF-004**   El sistema debe redirigir al dashboard de administrador                                      Pendiente    

  **RF-005**   El sistema debe permitir cerrar sesión                                                       Pendiente    
  ------------------------------------------------------------------------------------------------------------------------------------

**Módulo 2: Gestión de Usuarios**

  ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                                                                                                                                                                                                       **Estado**    **Nota**
  ------------ ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- ------------- ------------------------------------------------------
  **RF-006**   El sistema debe listar todos los usuarios con filtros                                                                                                                                                                   Pendiente     

  **RF-007**   El sistema debe permitir crear nuevo usuario                                                                                                                                                                            Pendiente     Email único

  **RF-008**   El sistema debe encriptar contraseñas con bcrypt                                                                                                                                                                        Pendiente     

  **RF-009**   El sistema debe registrar los identificadores del profesor al crear el usuario (num_profesor por contexto, adscripción y folio SIIA de edificio y carrera) mediante las tablas folios_siia y profesor_identificadores   Actualizado   v4.0: num_profesor movido a profesor_identificadores

  **RF-010**   El sistema debe permitir editar usuario                                                                                                                                                                                 Pendiente     

  **RF-011**   El sistema debe permitir cambiar contraseña                                                                                                                                                                             Pendiente     

  **RF-012**   El sistema debe permitir desactivar usuario                                                                                                                                                                             Pendiente     Soft delete
  ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------

**Módulo 3: Gestión de Catálogos**

  -----------------------------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                                     **Estado**   **Nota**
  ------------ ----------------------------------------------------- ------------ ---------------------------
  **RF-013**   El sistema debe listar series, familias y artículos   Pendiente    Jerarquía 3 niveles

  **RF-014**   El sistema debe permitir crear nueva serie            Pendiente    

  **RF-015**   El sistema debe permitir crear nueva familia          Pendiente    

  **RF-016**   El sistema debe permitir crear nuevo artículo         Pendiente    Precio y factura opcional

  **RF-017**   El sistema debe listar marcas y modelos               Pendiente    

  **RF-018**   El sistema debe permitir crear marca y modelo         Pendiente    
  -----------------------------------------------------------------------------------------------------------

**Módulo 4: Estructura Física**

  ---------------------------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                                        **Estado**   **Nota**
  ------------ -------------------------------------------------------- ------------ ----------------------
  **RF-019**   El sistema debe listar adscripciones jerárquicas         Pendiente    8 dígitos, 4 niveles

  **RF-020**   El sistema debe listar edificios y espacios              Pendiente    

  **RF-021**   El sistema debe permitir crear espacio                   Pendiente    Aula/Lab/Cubículo

  **RF-022**   El sistema debe asignar profesor responsable a espacio   Pendiente    Con vigencia
  ---------------------------------------------------------------------------------------------------------

**Módulo 5: Gestión de Bienes**

  -----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------
  **ID**        **Requerimiento**                                                                                                                                                                                                                        **Estado**    **Nota**
  ------------- ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- ------------- --------------------------------------------------------------------------
  **RF-023**    El sistema debe generar num_inventario automáticamente (15 dígitos)                                                                                                                                                                      Pendiente     

  **RF-024**    El sistema debe generar num_resguardo automáticamente a través de trigger, leyendo el campo contexto_resguardo del bien y consultando profesor_identificadores para obtener la adscripción y num_profesor del contexto correspondiente   Actualizado   v4.0: {adscripcion.clave}-{num_profesor}, trigger usa contexto_resguardo

  **RF-025**    El sistema debe generar código QR con URL al bien                                                                                                                                                                                        Pendiente     

  **RF-026**    El sistema debe subir QR a Google Drive                                                                                                                                                                                                  Pendiente     

  **RF-027**    El sistema debe subir imagen del bien a Google Drive                                                                                                                                                                                     Pendiente     

  **RF-028**    El sistema debe registrar UID de etiqueta NFC                                                                                                                                                                                            Pendiente     Opcional

  **RF-029**    El sistema debe listar bienes con filtros                                                                                                                                                                                                Pendiente     

  **RF-030**    El sistema debe permitir editar datos del bien                                                                                                                                                                                           Pendiente     

  **RF-031**    El sistema debe cambiar estado del bien                                                                                                                                                                                                  Pendiente     Usable/Obsoleto/Baja

  **RF-031b**   El sistema debe permitir seleccionar el contexto de resguardo (\'edificio\' o \'carrera\') al registrar un bien; este campo determina qué adscripción y num_profesor se usan para generar el num_resguardo                               Nuevo         v4.0: campo contexto_resguardo en bienes
  -----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------

**Módulo 6: Gestión de Préstamos**

  ---------------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                                     **Estado**   **Nota**
  ------------ ----------------------------------------------------- ------------ -------------
  **RF-032**   El sistema debe listar préstamos con filtros          Pendiente    

  **RF-033**   El sistema debe aprobar préstamo entre profesores     Pendiente    

  **RF-034**   El sistema debe rechazar préstamo con motivo          Pendiente    

  **RF-035**   El sistema debe registrar devolución de préstamo      Pendiente    

  **RF-036**   El sistema debe generar PDF de préstamo al devolver   Pendiente    Con firmas

  **RF-037**   El sistema debe subir PDF a Google Drive              Pendiente    
  ---------------------------------------------------------------------------------------------

**Módulo 7: Notificaciones**

  ---------------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                                     **Estado**   **Nota**
  ------------ ----------------------------------------------------- ------------ -------------
  **RF-038**   El sistema debe mostrar notificaciones de préstamos   Pendiente    

  **RF-039**   El sistema debe marcar notificación como leída        Pendiente    

  **RF-040**   El sistema debe enviar email de notificación          Pendiente    
  ---------------------------------------------------------------------------------------------

**Módulo 8: Reportes y PDFs**

  ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------
  **ID**        **Requerimiento**                                                                                                                                                                                                                                               **Estado**   **Nota**
  ------------- --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- ------------ --------------------------------------
  **RF-041**    El sistema debe generar PDF de Resguardo Individual                                                                                                                                                                                                             Pendiente    3 firmas

  **RF-041b**   El sistema debe generar documentos de resguardo separados por contexto: uno con los bienes de edificio (adscripción, num_resguardo y folio SIIA de edificio) y otro con los bienes de carrera, obteniendo datos de profesor_identificadores según el contexto   Nuevo        v4.0: resguardos duales por contexto

  **RF-042**    El sistema debe generar PDF de Movimientos Internos                                                                                                                                                                                                             Pendiente    BAJA/ALTA

  **RF-043**    El sistema debe generar reporte de inventario por espacio                                                                                                                                                                                                       Pendiente    PDF y Excel

  **RF-044**    El sistema debe generar reporte de inventario por edificio                                                                                                                                                                                                      Pendiente    

  **RF-045**    El sistema debe subir PDFs a Google Drive                                                                                                                                                                                                                       Pendiente    
  ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------

**Rol 2: Director**

El director tiene acceso de solo lectura para consulta de información y visualización de reportes.

**Módulo 1: Autenticación**

  ---------------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                                    **Estado**   **Nota**
  ------------ ---------------------------------------------------- ------------ --------------
  **RF-046**   El sistema debe permitir login de director           Pendiente    

  **RF-047**   El sistema debe redirigir al dashboard de consulta   Pendiente    Solo lectura
  ---------------------------------------------------------------------------------------------

**Módulo 2: Consulta de Catálogos**

  ----------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                               **Estado**   **Nota**
  ------------ ----------------------------------------------- ------------ --------------
  **RF-048**   El sistema debe permitir visualizar catálogos   Pendiente    Solo lectura

  ----------------------------------------------------------------------------------------

**Módulo 3: Consulta de Inventario**

  ------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                           **Estado**   **Nota**
  ------------ ------------------------------------------- ------------ --------------
  **RF-049**   El sistema debe listar bienes con filtros   Pendiente    Solo lectura

  **RF-050**   El sistema debe mostrar detalle del bien    Pendiente    
  ------------------------------------------------------------------------------------

**Módulo 4: Visualización de Reportes**

  -------------------------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                                        **Estado**   **Nota**
  ------------ -------------------------------------------------------- ------------ --------------------
  **RF-051**   El sistema debe permitir visualizar reportes generados   Pendiente    Sin generar nuevos

  -------------------------------------------------------------------------------------------------------

**Rol 3: Secretaria**

La secretaria tiene los mismos permisos que el administrador en todos los módulos operativos.

**Módulo 1: Autenticación**

  ------------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                                  **Estado**   **Nota**
  ------------ -------------------------------------------------- ------------ -------------
  **RF-052**   El sistema debe permitir login de secretaria       Pendiente    

  **RF-053**   El sistema debe redirigir al dashboard operativo   Pendiente    
  ------------------------------------------------------------------------------------------

**Módulo 2: Gestión de Usuarios**

  -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                                                                                                                                                                 **Estado**    **Nota**
  ------------ --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- ------------- ------------------------------------------------------------------------------------
  **RF-054**   El sistema debe permitir CRUD de usuarios incluyendo el registro de los identificadores del profesor en folios_siia y profesor_identificadores al dar de alta un nuevo profesor   Actualizado   v4.0: alta de profesor incluye num_profesor, adscripción y folio SIIA por contexto

  -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------

**Módulo 3: Gestión de Catálogos**

  ------------------------------------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                                                          **Estado**   **Nota**
  ------------ -------------------------------------------------------------------------- ------------ -------------
  **RF-055**   El sistema debe permitir CRUD de catálogos (series, familias, artículos)   Pendiente    

  ------------------------------------------------------------------------------------------------------------------

**Módulo 4: Estructura Física**

  -----------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                                 **Estado**   **Nota**
  ------------ ------------------------------------------------- ------------ -------------
  **RF-056**   El sistema debe permitir gestionar espacios       Pendiente    

  **RF-057**   El sistema debe asignar responsables a espacios   Pendiente    
  -----------------------------------------------------------------------------------------

**Módulo 5: Gestión de Bienes**

  --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                                                                                                                                                                    **Estado**    **Nota**
  ------------ ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ ------------- ----------------------------------------------------------------
  **RF-058**   El sistema debe permitir registrar bienes seleccionando el contexto de resguardo (\'edificio\' o \'carrera\') para que el trigger genere automáticamente el num_resguardo correcto   Actualizado   v4.0: selección de contexto_resguardo obligatoria al registrar

  **RF-059**   El sistema debe subir archivos (imágenes, QR) a Google Drive                                                                                                                         Pendiente     

  **RF-060**   El sistema debe permitir editar y gestionar bienes                                                                                                                                   Pendiente     
  --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------

**Módulo 6: Gestión de Préstamos**

  ------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                            **Estado**   **Nota**
  ------------ -------------------------------------------- ------------ -------------
  **RF-061**   El sistema debe aprobar/rechazar préstamos   Pendiente    

  **RF-062**   El sistema debe generar PDFs de préstamos    Pendiente    
  ------------------------------------------------------------------------------------

**Módulo 7: Notificaciones**

  ---------------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                                     **Estado**   **Nota**
  ------------ ----------------------------------------------------- ------------ -------------
  **RF-063**   El sistema debe recibir notificaciones de préstamos   Pendiente    

  ---------------------------------------------------------------------------------------------

**Módulo 8: Generación de Reportes**

  --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                                                                                                                                                                **Estado**    **Nota**
  ------------ -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- ------------- --------------------------------------
  **RF-064**   El sistema debe generar resguardos y reportes PDF oficiales, incluyendo documentos separados por contexto (edificio / carrera) con datos obtenidos de profesor_identificadores   Actualizado   v4.0: resguardos duales por contexto

  --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------

**Rol 4: Profesor**

El profesor tiene acceso limitado solo a sus espacios asignados y puede solicitar préstamos entre profesores.

**Módulo 1: Autenticación**

  ----------------------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                                            **Estado**   **Nota**
  ------------ ------------------------------------------------------------ ------------ -------------
  **RF-065**   El sistema debe permitir login de profesor                   Pendiente    

  **RF-066**   El sistema debe redirigir a la vista de espacios asignados   Pendiente    
  ----------------------------------------------------------------------------------------------------

**Módulo 2: Consulta de Espacios Asignados**

  ------------------------------------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                                                          **Estado**   **Nota**
  ------------ -------------------------------------------------------------------------- ------------ -------------
  **RF-067**   El sistema debe listar los espacios asignados al profesor (aulas y labs)   Pendiente    

  ------------------------------------------------------------------------------------------------------------------

**Módulo 3: Vista de Bienes por Contexto**

  ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------
  **ID**        **Requerimiento**                                                                                                                                                                                       **Estado**    **Nota**
  ------------- ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- ------------- ----------------------------------------------------
  **RF-068**    El sistema debe mostrar el módulo \'Mis espacios\' con los bienes de edificio (contexto_resguardo = \'edificio\') bajo la responsabilidad del profesor, usando el num_resguardo del contexto edificio   Actualizado   v4.0: filtro por contexto_resguardo = \'edificio\'

  **RF-068b**   El sistema debe mostrar el módulo \'Mi cubículo\' con los bienes de carrera (contexto_resguardo = \'carrera\') asignados al profesor, usando el num_resguardo del contexto carrera                      Nuevo         v4.0: módulo separado para bienes de carrera

  **RF-069**    El sistema debe mostrar el detalle del bien incluyendo código QR                                                                                                                                        Pendiente     
  ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------

**Módulo 4: Solicitud de Préstamos entre Profesores**

  ----------------------------------------------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                                                                 **Estado**   **Nota**
  ------------ --------------------------------------------------------------------------------- ------------ ----------------
  **RF-070**   El sistema debe permitir crear solicitud de préstamo entre profesores             Pendiente    

  **RF-071**   El sistema debe permitir seleccionar bienes de sus espacios asignados             Pendiente    

  **RF-072**   El sistema debe permitir seleccionar el profesor receptor                         Pendiente    

  **RF-073**   El sistema debe notificar a admin/secretaria automáticamente al crear solicitud   Pendiente    Trigger/evento

  **RF-074**   El sistema debe listar los préstamos activos e históricos del profesor            Pendiente    
  ----------------------------------------------------------------------------------------------------------------------------

**REQUERIMIENTOS NO FUNCIONALES**

  -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------
  **ID**        **Requerimiento**                                                                                                                                            **Categoría**
  ------------- ------------------------------------------------------------------------------------------------------------------------------------------------------------ ----------------
  **RNF-001**   El sistema debe responder a cualquier solicitud HTTP en menos de 2 segundos bajo carga normal                                                                Rendimiento

  **RNF-002**   El sistema debe soportar al menos 50 usuarios concurrentes sin degradación notable                                                                           Rendimiento

  **RNF-003**   Las contraseñas deben almacenarse cifradas con bcrypt (mínimo 10 rondas)                                                                                     Seguridad

  **RNF-004**   Toda comunicación debe realizarse sobre HTTPS/TLS                                                                                                            Seguridad

  **RNF-005**   Los tokens JWT deben expirar en 8 horas y ser invalidados al cerrar sesión                                                                                   Seguridad

  **RNF-006**   El sistema debe validar roles y permisos en cada endpoint del API                                                                                            Seguridad

  **RNF-007**   La base de datos debe contar con respaldo diario automático                                                                                                  Disponibilidad

  **RNF-008**   El sistema debe alcanzar una disponibilidad mínima del 99% en horario laboral                                                                                Disponibilidad

  **RNF-009**   La interfaz debe ser responsiva y funcionar en dispositivos móviles y tabletas                                                                               Usabilidad

  **RNF-010**   La aplicación debe ser compatible con los navegadores Chrome, Firefox y Edge en sus versiones actuales                                                       Compatibilidad

  **RNF-011**   Los archivos (imágenes, QR, PDFs) deben almacenarse en Google Drive con estructura de carpetas organizada                                                    Almacenamiento

  **RNF-012**   La base de datos PostgreSQL debe usar TIMESTAMPTZ para todos los campos de fecha y hora                                                                      Datos

  **RNF-013**   El trigger trg_generar_num_resguardo debe ejecutarse en menos de 100ms por registro insertado                                                                Rendimiento

  **RNF-014**   El sistema debe registrar un log de auditoría para operaciones críticas: alta/baja de usuarios, registro y baja de bienes, aprobación/rechazo de préstamos   Auditabilidad

  **RNF-015**   La generación de PDFs de resguardo (individual y por contexto) debe completarse en menos de 5 segundos                                                       Rendimiento
  -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------

**Resumen de Cambios --- Versión 4.0**

Los siguientes requerimientos fueron modificados o agregados en esta versión para reflejar el modelo dual de resguardo:

  -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------
  **ID**        **Cambio**                                                                                                                                                           **Tipo**      **Impacto**
  ------------- -------------------------------------------------------------------------------------------------------------------------------------------------------------------- ------------- ------------------------------------------------------------------------------------
  **RF-009**    Se reemplaza la generación automática de num_profesor único por el registro de identificadores duales (edificio/carrera) en folios_siia y profesor_identificadores   Actualizado   Alta de profesor ahora registra 2 contextos independientes

  **RF-024**    El trigger de num_resguardo ahora lee contexto_resguardo del bien para seleccionar la adscripción y num_profesor correctos de profesor_identificadores               Actualizado   num_resguardo correcto según contexto del bien

  **RF-031b**   Nuevo campo contexto_resguardo (edificio/carrera) que la secretaria elige al registrar el bien                                                                       Nuevo         Campo obligatorio en el formulario de registro de bienes

  **RF-041b**   Generación de PDFs de resguardo separados por contexto, cada uno con su adscripción, num_resguardo y folio SIIA propio                                               Nuevo         Reproduce el formato oficial de resguardos de la universidad

  **RF-054**    El flujo de alta de profesor en el sistema incluye captura de identificadores por contexto                                                                           Actualizado   Secretaria registra num_profesor, adscripción y folio SIIA para edificio y carrera

  **RF-058**    Registro de bienes incluye selección obligatoria de contexto_resguardo                                                                                               Actualizado   Sin contexto definido el trigger rechaza el bien

  **RF-064**    Generación de resguardos duales (edificio y carrera) para el profesor                                                                                                Actualizado   

  **RF-068**    Módulo \'Mis espacios\' filtra bienes por contexto_resguardo = \'edificio\'                                                                                          Actualizado   Vista separada de bienes de salones/labs

  **RF-068b**   Nuevo módulo \'Mi cubículo\' muestra bienes con contexto_resguardo = \'carrera\'                                                                                     Nuevo         Vista de bienes de uso personal del profesor
  -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------

Fin del Documento --- Análisis y Requerimientos v4.0
