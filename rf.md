# **ANÁLISIS Y REQUERIMIENTOS**

## REQUERIMIENTOS FUNCIONALES

Los requerimientos funcionales están organizados por rol de usuario.
Cada rol tiene sus módulos específicos con los permisos
correspondientes.

## Rol 1: Administrador

El administrador tiene acceso completo a todos los módulos del sistema
con permisos de lectura y escritura.

### Módulo 1: Autenticación y Control de Acceso

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-001**   El sistema debe permitir login con   Pendiente    
               correo                                            
               institucional(@utdelacosta.edu.mx) y              
               contraseña                                        

  **RF-002**   El sistema debe generar token JWT    Pendiente    
               con expiración de 8 horas                         

  **RF-003**   El sistema debe validar que usuario  Pendiente    
               esté activo                                       

  **RF-004**   El sistema debe redirigir a          Pendiente    
               dashboard de administrador                        

  **RF-005**   El sistema debe permitir cerrar      Pendiente    
               sesión                                            
  -----------------------------------------------------------------------------

### Módulo 2: Gestión de Usuarios

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-006**   El sistema debe listar todos los     Pendiente    
               usuarios con filtros                              

  **RF-007**   El sistema debe permitir crear nuevo Pendiente    Email único
               usuario                                           

  **RF-008**   El sistema debe encriptar            Pendiente    
               contraseñas con bcrypt                            

  **RF-009**   El sistema debe generar num_profesor Pendiente    Trigger BD
               automáticamente                                   

  **RF-010**   El sistema debe permitir editar      Pendiente    
               usuario                                           

  **RF-011**   El sistema debe permitir cambiar     Pendiente    
               contraseña                                        

  **RF-012**   El sistema debe permitir desactivar  Pendiente    Soft delete
               usuario                                           
  -----------------------------------------------------------------------------

### Módulo 3: Gestión de Catálogos

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-013**   El sistema debe listar series,       Pendiente    Jerarquía 3
               familias y artículos                              niveles

  **RF-014**   El sistema debe permitir crear nueva Pendiente    
               serie                                             

  **RF-015**   El sistema debe permitir crear nueva Pendiente    
               familia                                           

  **RF-016**   El sistema debe permitir crear nuevo Pendiente    Precio y
               artículo                                          factura
                                                                 opcional

  **RF-017**   El sistema debe listar marcas y      Pendiente    
               modelos                                           

  **RF-018**   El sistema debe permitir crear marca Pendiente    
               y modelo                                          
  -----------------------------------------------------------------------------

### Módulo 4: Estructura Física

  ----------------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota (opcional)**
  ------------ ------------------------------------ ------------ -------------------
  **RF-019**   El sistema debe listar adscripciones Pendiente    8 dígitos, 4
               jerárquicas                                       niveles

  **RF-020**   El sistema debe listar edificios y   Pendiente    
               espacios                                          

  **RF-021**   El sistema debe permitir crear       Pendiente    Aula/Lab/Cubículo
               espacio                                           

  **RF-022**   El sistema debe asignar profesor     Pendiente    Con vigencia
               responsable a espacio                             
  ----------------------------------------------------------------------------------

### Módulo 5: Gestión de Bienes

  -----------------------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota (opcional)**
  ------------ ------------------------------------ ------------ --------------------------
  **RF-023**   El sistema debe generar              Pendiente    15 dígitos
               num_inventario automáticamente                    

  **RF-024**   El sistema debe generar              Pendiente    adscripción-num_profesor
               num_resguardo automáticamente                     

  **RF-025**   El sistema debe generar código QR    Pendiente    
               con URL al bien                                   

  **RF-026**   El sistema debe subir QR a Google    Pendiente    
               Drive                                             

  **RF-027**   El sistema debe subir imagen del     Pendiente    
               bien a Google Drive                               

  **RF-028**   El sistema debe registrar UID de     Pendiente    Opcional
               etiqueta NFC                                      

  **RF-029**   El sistema debe listar bienes con    Pendiente    
               filtros                                           

  **RF-030**   El sistema debe permitir editar      Pendiente    
               datos del bien                                    

  **RF-031**   El sistema debe cambiar estado de    Pendiente    Usable/Obsoleto/Baja
               bien                                              
  -----------------------------------------------------------------------------------------

### Módulo 6: Gestión de Préstamos

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-032**   El sistema debe listar préstamos con Pendiente    
               filtros                                           

  **RF-033**   El sistema debe aprobar préstamo     Pendiente    
               entre profesores                                  

  **RF-034**   El sistema debe rechazar préstamo    Pendiente    
               con motivo                                        

  **RF-035**   El sistema debe registrar devolución Pendiente    
               de préstamo                                       

  **RF-036**   El sistema debe generar PDF de       Pendiente    Con firmas
               préstamo al devolver                              

  **RF-037**   El sistema debe subir PDF a Google   Pendiente    
               Drive                                             
  -----------------------------------------------------------------------------

### Módulo 7: Notificaciones

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-038**   El sistema debe mostrar              Pendiente    
               notificaciones de préstamos                       

  **RF-039**   El sistema debe marcar notificación  Pendiente    
               como leída                                        

  **RF-040**   El sistema debe enviar email de      Pendiente    
               notificación                                      
  -----------------------------------------------------------------------------

### Módulo 8: Reportes y PDFs

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-041**   El sistema debe generar PDF          Pendiente    3 firmas
               Resguardo Individual                              

  **RF-042**   El sistema debe generar PDF          Pendiente    BAJA/ALTA
               Movimientos Internos                              

  **RF-043**   El sistema debe generar reporte      Pendiente    PDF y Excel
               inventario por espacio                            

  **RF-044**   El sistema debe generar reporte      Pendiente    
               inventario por edificio                           

  **RF-045**   El sistema debe subir PDFs a Google  Pendiente    
               Drive                                             
  -----------------------------------------------------------------------------

## Rol 2: Director

El director tiene acceso de solo lectura para consulta de información y
visualización de reportes.

### Módulo 1: Autenticación

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-046**   El sistema debe permitir login de    Pendiente    
               director                                          

  **RF-047**   El sistema debe redirigir a          Pendiente    Solo lectura
               dashboard de consulta                             
  -----------------------------------------------------------------------------

### Módulo 2: Consulta de Catálogos

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-048**   El sistema debe permitir visualizar  Pendiente    Solo lectura
               catálogos                                         

  -----------------------------------------------------------------------------

### Módulo 3: Consulta de Inventario

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-049**   El sistema debe listar bienes con    Pendiente    Solo lectura
               filtros                                           

  **RF-050**   El sistema debe mostrar detalle de   Pendiente    
               bien                                              
  -----------------------------------------------------------------------------

### Módulo 4: Visualización de Reportes

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-051**   El sistema debe visualizar reportes  Pendiente    Sin generar
               generados                                         nuevos

  -----------------------------------------------------------------------------

## Rol 3: Secretaria

La secretaria tiene los mismos permisos que el administrador en todos
los módulos operativos.

### Módulo 1: Autenticación

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-052**   El sistema debe permitir login de    Pendiente    
               secretaria                                        

  **RF-053**   El sistema debe redirigir a          Pendiente    
               dashboard operativo                               
  -----------------------------------------------------------------------------

### Módulo 2: Gestión de Usuarios

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-054**   El sistema debe permitir CRUD de     Pendiente    Igual que
               usuarios                                          admin

  -----------------------------------------------------------------------------

### Módulo 3: Gestión de Catálogos

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-055**   El sistema debe permitir CRUD de     Pendiente    Series,
               catálogos                                         familias,
                                                                 artículos

  -----------------------------------------------------------------------------

### Módulo 4: Estructura Física

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-056**   El sistema debe permitir gestionar   Pendiente    
               espacios                                          

  **RF-057**   El sistema debe asignar responsables Pendiente    
               a espacios                                        
  -----------------------------------------------------------------------------

### Módulo 5: Gestión de Bienes

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-058**   El sistema debe permitir registrar   Pendiente    Con QR y NFC
               bienes                                            

  **RF-059**   El sistema debe subir archivos a     Pendiente    
               Google Drive                                      

  **RF-060**   El sistema debe permitir editar y    Pendiente    
               gestionar bienes                                  
  -----------------------------------------------------------------------------

### Módulo 6: Gestión de Préstamos

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-061**   El sistema debe aprobar/rechazar     Pendiente    
               préstamos                                         

  **RF-062**   El sistema debe generar PDFs de      Pendiente    
               préstamos                                         
  -----------------------------------------------------------------------------

### Módulo 7: Notificaciones

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-063**   El sistema debe recibir              Pendiente    
               notificaciones de préstamos                       

  -----------------------------------------------------------------------------

### Módulo 8: Generación de Reportes

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-064**   El sistema debe generar resguardos y Pendiente    PDFs oficiales
               reportes                                          

  -----------------------------------------------------------------------------

## Rol 4: Profesor

El profesor tiene acceso limitado solo a sus espacios asignados y puede
solicitar préstamos entre profesores.

### Módulo 1: Autenticación

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-065**   El sistema debe permitir login de    Pendiente    
               profesor                                          

  **RF-066**   El sistema debe redirigir a vista de Pendiente    
               espacios asignados                                
  -----------------------------------------------------------------------------

### Módulo 2: Consulta de Espacios Asignados

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-067**   El sistema debe listar espacios      Pendiente    Aulas y labs
               asignados al profesor                             

  -----------------------------------------------------------------------------

### Módulo 3: Consulta de Bienes de sus Espacios

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-068**   El sistema debe listar bienes de     Pendiente    Solo lectura
               espacios asignados                                

  **RF-069**   El sistema debe mostrar detalle de   Pendiente    
               bien con QR                                       
  -----------------------------------------------------------------------------

### Módulo 4: Solicitud de Préstamos entre Profesores

  -----------------------------------------------------------------------------
  **ID**       **Requerimiento**                    **Estado**   **Nota
                                                                 (opcional)**
  ------------ ------------------------------------ ------------ --------------
  **RF-070**   El sistema debe permitir crear       Pendiente    Entre
               solicitud de préstamo                             profesores

  **RF-071**   El sistema debe seleccionar bienes   Pendiente    
               de sus espacios                                   

  **RF-072**   El sistema debe seleccionar profesor Pendiente    
               receptor                                          

  **RF-073**   El sistema debe notificar a          Pendiente    Trigger
               admin/secretaria automáticamente                  

  **RF-074**   El sistema debe listar sus préstamos Pendiente    
               activos e históricos                              
  -----------------------------------------------------------------------------