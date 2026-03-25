**PARTE 2: ANÁLISIS Y REQUERIMIENTOS**

3\. REQUERIMIENTOS FUNCIONALES

Los requerimientos funcionales se organizan por módulos de desarrollo en
orden de prioridad y clasificados según el rol de usuario que los
ejecuta.

FASE 1: BASE DEL SISTEMA

Módulo 1: Autenticación y Control de Acceso

**Rol: Todos los usuarios**

  ------------ ------------------------------------ ------------ -----------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**

  **RF-001**   El sistema debe permitir login con   Pendiente    
               correo institucional                              
               (@utdelacosta.edu.mx) y contraseña                

  **RF-002**   El sistema debe generar token JWT al Pendiente    Expiración: 8
               autenticar usuario correctamente                  horas

  **RF-003**   El sistema debe validar que el       Pendiente    
               usuario esté activo antes de                      
               permitir login                                    

  **RF-004**   El sistema debe redirigir al usuario Pendiente    Admin→Dashboard
               según su rol después del login                    completo,
                                                                 Profesor→Sus
                                                                 espacios

  **RF-005**   El sistema debe permitir cerrar      Pendiente    
               sesión y eliminar token JWT                       

  **RF-006**   El sistema debe mostrar mensaje de   Pendiente    
               error claro si credenciales                       
               incorrectas                                       
  ------------ ------------------------------------ ------------ -----------------

Módulo 2: Gestión de Usuarios

**Rol: Administrador y Secretaria**

  ------------ ------------------------------------ ------------ --------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**

  **RF-007**   El sistema debe listar todos los     Pendiente    
               usuarios registrados con filtros por              
               rol y estado                                      

  **RF-008**   El sistema debe permitir crear nuevo Pendiente    Email único
               usuario con campos: nombre,                       
               apellidos, email, rol, contraseña                 

  **RF-009**   El sistema debe encriptar            Pendiente    
               contraseñas con bcrypt antes de                   
               guardar en BD                                     

  **RF-010**   El sistema debe generar              Pendiente    Trigger en BD
               automáticamente num_profesor si rol               
               = profesor                                        

  **RF-011**   El sistema debe permitir editar      Pendiente    
               datos de usuario (nombre, email,                  
               rol) excepto contraseña                           

  **RF-012**   El sistema debe permitir cambiar     Pendiente    
               contraseña de usuario mediante                    
               formulario separado                               

  **RF-013**   El sistema debe permitir desactivar  Pendiente    No eliminar
               usuario (soft delete, activo =                    físicamente
               false)                                            

  **RF-014**   El sistema debe validar que email no Pendiente    
               esté duplicado al crear/editar                    
               usuario                                           
  ------------ ------------------------------------ ------------ --------------

FASE 2: DATOS MAESTROS

Módulo 3: Catálogos de Bienes

**Rol: Administrador y Secretaria (escritura), Director y Profesor
(lectura)**

  ------------ ------------------------------------ ------------ ------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota (opcional)**

  **RF-015**   El sistema debe listar todas las     Pendiente    Jerarquía:
               series del catálogo                               Serie→Familia→Artículo

  **RF-016**   El sistema debe listar familias      Pendiente    
               filtradas por serie                               

  **RF-017**   El sistema debe listar artículos     Pendiente    
               filtrados por familia                             

  **RF-018**   El sistema debe permitir crear nueva Pendiente    
               serie (Admin/Secretaria)                          

  **RF-019**   El sistema debe permitir crear nueva Pendiente    
               familia asociada a serie                          
               (Admin/Secretaria)                                

  **RF-020**   El sistema debe permitir crear nuevo Pendiente    
               artículo con precio y num_factura                 
               opcionales                                        

  **RF-021**   El sistema debe listar todos los     Pendiente    
               tipos de bien (físico, electrónico)               

  **RF-022**   El sistema debe listar todas las     Pendiente    
               marcas registradas                                

  **RF-023**   El sistema debe listar modelos       Pendiente    
               filtrados por marca                               
  ------------ ------------------------------------ ------------ ------------------------

Módulo 4: Estructura Física (Edificios y Espacios)

**Rol: Administrador y Secretaria**

  ------------ ------------------------------------ ------------ --------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**

  **RF-024**   El sistema debe listar todas las     Pendiente    4 niveles
               adscripciones en estructura                       
               jerárquica                                        

  **RF-025**   El sistema debe listar todos los     Pendiente    
               edificios con su adscripción                      

  **RF-026**   El sistema debe listar espacios      Pendiente    Aulas, labs,
               filtrados por edificio                            cubículos

  **RF-027**   El sistema debe permitir crear nuevo Pendiente    
               espacio con tipo                                  
               (aula/laboratorio/cubículo)                       

  **RF-028**   El sistema debe asignar profesor     Pendiente    
               responsable a espacio con vigencia                
               (fecha inicio/fin)                                

  **RF-029**   El sistema debe validar que profesor Pendiente    
               no tenga más de 5 espacios asignados              
               simultáneamente                                   
  ------------ ------------------------------------ ------------ --------------

FASE 3: CORE DEL SISTEMA

Módulo 5: Gestión de Bienes (CRÍTICO)

**Rol: Administrador y Secretaria (escritura), Profesor (lectura de sus
espacios)**

  ------------ ------------------------------------ ------------ ------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota (opcional)**

  **RF-030**   El sistema debe generar              Pendiente    Formato:
               automáticamente num_inventario al                 serie-familia-articulo-consecutivo
               registrar bien                                    

  **RF-031**   El sistema debe generar              Pendiente    Formato: adscripción-num_profesor
               automáticamente num_resguardo al                  
               registrar bien                                    

  **RF-032**   El sistema debe generar código QR    Pendiente    Librería endroid/qr-code
               automáticamente con URL al bien                   

  **RF-033**   El sistema debe subir código QR      Pendiente    Carpeta: qr_codes
               generado a Google Drive                           

  **RF-034**   El sistema debe permitir subir       Pendiente    Carpeta: bienes_imagenes
               imagen del bien y almacenarla en                  
               Google Drive                                      

  **RF-035**   El sistema debe permitir registrar   Pendiente    Campo opcional
               UID de etiqueta NFC escaneada                     

  **RF-036**   El sistema debe listar bienes con    Pendiente    
               filtros por edificio, espacio,                    
               responsable, estado                               

  **RF-037**   El sistema debe mostrar detalle      Pendiente    
               completo de bien con QR descargable               

  **RF-038**   El sistema debe permitir editar      Pendiente    
               datos de bien (descripción, marca,                
               modelo, serie)                                    

  **RF-039**   El sistema debe permitir cambiar     Pendiente    
               estado de bien (usable/obsoleto/dado              
               de baja)                                          

  **RF-040**   El sistema debe permitir eliminar    Pendiente    
               bien (soft delete, activo = false)                

  **RF-041**   El sistema debe validar que artículo Pendiente    
               seleccionado exista en catálogo                   
  ------------ ------------------------------------ ------------ ------------------------------------

FASE 4: FUNCIONALIDADES AVANZADAS

Módulo 6: Gestión de Préstamos

**Rol: Profesor (solicitar), Administrador/Secretaria
(aprobar/rechazar)**

  ------------ ------------------------------------ ------------ ---------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota (opcional)**

  **RF-042**   El sistema debe permitir a profesor  Pendiente    Tipo:
               crear préstamo entre profesores                   entre_profesores

  **RF-043**   El sistema debe permitir seleccionar Pendiente    
               bienes de espacios del profesor                   
               solicitante                                       

  **RF-044**   El sistema debe permitir seleccionar Pendiente    
               profesor receptor del préstamo                    

  **RF-045**   El sistema debe registrar préstamo   Pendiente    
               con estado inicial \'pendiente\'                  

  **RF-046**   El sistema debe notificar            Pendiente    Trigger o lógica
               automáticamente a admin/secretaria                backend
               al crear préstamo                                 

  **RF-047**   El sistema debe permitir a           Pendiente    Estado:
               admin/secretaria aprobar préstamo                 pendiente→aprobado

  **RF-048**   El sistema debe permitir a           Pendiente    Estado:
               admin/secretaria rechazar préstamo                pendiente→rechazado
               con motivo                                        

  **RF-049**   El sistema debe registrar devolución Pendiente    Estado:
               de préstamo                                       aprobado→devuelto

  **RF-050**   El sistema debe generar PDF de       Pendiente    Con espacios para
               préstamo al marcar como devuelto                  firmas

  **RF-051**   El sistema debe subir PDF generado a Pendiente    Carpeta:
               Google Drive                                      prestamos_pdfs

  **RF-052**   El sistema debe listar préstamos     Pendiente    
               activos y préstamos históricos                    
  ------------ ------------------------------------ ------------ ---------------------

Módulo 7: Sistema de Notificaciones

**Rol: Administrador y Secretaria (recibir), Sistema (generar)**

  ------------ ------------------------------------ ------------ --------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**

  **RF-053**   El sistema debe crear notificación   Pendiente    Para admin y
               automática cuando profesor solicita               secretaria
               préstamo                                          

  **RF-054**   El sistema debe mostrar panel de     Pendiente    
               notificaciones al login                           

  **RF-055**   El sistema debe permitir marcar      Pendiente    
               notificación como leída                           

  **RF-056**   El sistema debe enviar notificación  Pendiente    Canal: email
               por correo electrónico                            

  **RF-057**   El sistema debe mostrar contador de  Pendiente    
               notificaciones no leídas                          
  ------------ ------------------------------------ ------------ --------------

Módulo 8: Reportes y Generación de PDFs

**Rol: Administrador (todos), Director (lectura), Secretaria
(generación)**

  ------------ ------------------------------------ ------------ --------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**

  **RF-058**   El sistema debe generar PDF de       Pendiente    3 espacios
               Resguardo Individual de Bienes con                para firmas
               formato oficial                                   

  **RF-059**   El sistema debe incluir en PDF       Pendiente    
               resguardo: tabla de bienes,                       
               responsable, director                             

  **RF-060**   El sistema debe generar PDF de       Pendiente    
               Movimientos Internos con secciones                
               BAJA y ALTA                                       

  **RF-061**   El sistema debe permitir generar     Pendiente    PDF y Excel
               reporte de inventario por espacio                 

  **RF-062**   El sistema debe permitir generar     Pendiente    
               reporte de inventario por edificio                

  **RF-063**   El sistema debe permitir generar     Pendiente    
               reporte de préstamos activos                      

  **RF-064**   El sistema debe permitir generar     Pendiente    
               reporte de bienes dados de baja                   

  **RF-065**   El sistema debe subir todos los PDFs Pendiente    Carpeta:
               generados a Google Drive                          reportes
  ------------ ------------------------------------ ------------ --------------

RESUMEN DE REQUERIMIENTOS FUNCIONALES

  ----------------------------------- -----------------------------------
  **Módulo**                          **Total Requerimientos**

  Módulo 1: Autenticación             6

  Módulo 2: Gestión de Usuarios       8

  Módulo 3: Catálogos                 9

  Módulo 4: Estructura Física         6

  Módulo 5: Gestión de Bienes         12
  (CRÍTICO)                           

  Módulo 6: Préstamos                 11

  Módulo 7: Notificaciones            5

  Módulo 8: Reportes y PDFs           8

  **TOTAL**                           **65 requerimientos funcionales**
  ----------------------------------- -----------------------------------
