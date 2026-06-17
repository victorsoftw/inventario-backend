<?php

use app\controllers\AuthController;
use app\controllers\UsuarioController;
use app\controllers\CatalogoController;
use app\controllers\MarcaModeloController;
use app\controllers\AdscripcionController;
use app\controllers\DireccionDepartamentoController;
use app\controllers\CarreraController;
use app\controllers\EdificioController;
use app\controllers\EspacioController;
use app\controllers\BienController;
use app\controllers\PrestamoController;
use app\controllers\NotificacionController;
use app\controllers\ReporteController;
use app\controllers\ResguardoController;
use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\JwtMiddleware;
use app\middlewares\AdminOrSecretariaMiddleware;
use app\middlewares\AdminMiddleware;
use app\middlewares\DirectorReadOnlyMiddleware;
use app\middlewares\CorsMiddleware;
use app\controllers\AuditoriaController;
use app\controllers\FolioSiiaController;
use app\controllers\ProfesorIdentificadorController;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// Grupo principal de la API (/api). 
// Se aplican los middlewares de CORS (para el frontend) y Seguridad a todo lo que esté dentro.
$router->group('/api', function(Router $router) use ($app) {

    // El manejador de OPTIONS ahora está en public/index.php globalmente

    // ========================================================================
    // MÓDULO 1: AUTENTICACIÓN Y CONTROL DE ACCESO
    // ========================================================================
    $router->group('/auth', function() use ($router, $app) {
        $router->post('/login', [ new AuthController($app), 'login' ]);
        $router->post('/logout', [ new AuthController($app), 'logout' ]);
    });

    // ========================================================================
    // ÁREA: ADMINISTRADOR Y SECRETARIA (Operaciones Centrales)
    // ========================================================================
    // Nota Postman: Todas estas rutas comparten el AdminOrSecretariaMiddleware.
    // La separación real ocurre vía RBAC (JSONB) dentro de cada controlador.
    // MÓDULO ADMINISTRADOR EXTRA (Roles, etc.)
    $router->group('/administrador', function() use ($router, $app) {
        $router->get('/roles', function() use ($app) {
            $roles = \app\models\Rol::all();
            return $app->json(['data' => $roles], 200);
        });
    }, [ JwtMiddleware::class, AdminMiddleware::class ]);

    // MÓDULO 2: GESTIÓN DE USUARIOS
    // Lectura de usuarios (abierta con JWT para que profesores puedan ver lista de receptores)
    $router->group('/usuarios', function() use ($router, $app) {
        $router->get('/obtener', [ new UsuarioController($app), 'index' ]);
        // Obtener edificios asignados a un usuario
        $router->get('/@id:[0-9]+/edificios', [ new UsuarioController($app), 'obtenerEdificios' ]);
    }, [ JwtMiddleware::class ]);

    // Operaciones de escritura de usuarios (solo admin/secretaria)
    $router->group('/usuarios', function() use ($router, $app) {
        $router->post('/crear', [ new UsuarioController($app), 'store' ]);
        $router->put('/actualizar/@id:[0-9]+', [ new UsuarioController($app), 'update' ]);
        $router->put('/actualizar-password/@id:[0-9]+', [ new UsuarioController($app), 'changePassword' ]);
        $router->delete('/desactivar/@id:[0-9]+', [ new UsuarioController($app), 'destroy' ]);
        $router->delete('/eliminar/@id:[0-9]+', [ new UsuarioController($app), 'delete' ]);
        // Asignar edificios a usuarios administrativos (director/secretaria)
        $router->post('/@id:[0-9]+/edificios', [ new UsuarioController($app), 'asignarEdificios' ]);
    }, [ JwtMiddleware::class, AdminOrSecretariaMiddleware::class ]);    

    // MÓDULO 2.5: GESTIÓN DE FOLIOS SÍIA
    $router->group('/folios-siia', function() use ($router, $app) {
        $router->get('/usuario/@id:[0-9]+', [ new FolioSiiaController($app), 'getByUsuario' ]);
        $router->post('', [ new FolioSiiaController($app), 'store' ]);
        $router->put('/@id:[0-9]+', [ new FolioSiiaController($app), 'update' ]);
        $router->delete('/@id:[0-9]+', [ new FolioSiiaController($app), 'destroy' ]);
    }, [ JwtMiddleware::class, AdminOrSecretariaMiddleware::class ]);

    // MÓDULO 2.6: GESTIÓN DE IDENTIFICADORES
    $router->group('/identificadores', function() use ($router, $app) {
        $router->get('/usuario/@id:[0-9]+', [ new ProfesorIdentificadorController($app), 'getByUsuario' ]);
        $router->post('', [ new ProfesorIdentificadorController($app), 'store' ]);
        $router->put('/@id:[0-9]+', [ new ProfesorIdentificadorController($app), 'update' ]);
        $router->delete('/@id:[0-9]+', [ new ProfesorIdentificadorController($app), 'destroy' ]);
    }, [ JwtMiddleware::class, AdminOrSecretariaMiddleware::class ]);

    // MÓDULO 3: GESTIÓN DE CATÁLOGOS
    // - Admin: Punto de inicio del sistema (Pasos 2 al 7 del Setup).
    // - Secretaria: Consulta los catálogos para llenar selects y podría añadir marcas/modelos nuevos dinámicamente si falta.
    $router->group('/catalogos', function() use ($router, $app) {
        $router->get('/series', [ new CatalogoController($app), 'getSeries' ]);
        $router->post('/series', [ new CatalogoController($app), 'storeSerie' ]);
        $router->put('/series/@id:[0-9]+', [ new CatalogoController($app), 'updateSerie' ]);
        $router->delete('/series/@id:[0-9]+', [ new CatalogoController($app), 'destroySerie' ]);
        
        $router->get('/familias', [ new CatalogoController($app), 'getFamilias' ]);
        $router->post('/familias', [ new CatalogoController($app), 'storeFamilia' ]);
        $router->put('/familias/@id:[0-9]+', [ new CatalogoController($app), 'updateFamilia' ]);
        $router->delete('/familias/@id:[0-9]+', [ new CatalogoController($app), 'destroyFamilia' ]);
        
        $router->get('/articulos', [ new CatalogoController($app), 'getArticulos' ]);
        $router->post('/articulos', [ new CatalogoController($app), 'storeArticulo' ]);
        $router->put('/articulos/@id:[0-9]+', [ new CatalogoController($app), 'updateArticulo' ]);
        $router->delete('/articulos/@id:[0-9]+', [ new CatalogoController($app), 'destroyArticulo' ]);
        // Subir imagen del artículo → Drive → guarda URL en catalogo_articulos.imagen_ruta
        // multipart/form-data con campo "imagen" (JPEG/PNG/WEBP, máx 5MB)
        $router->post('/articulos/@id:[0-9]+/imagen', [ new CatalogoController($app), 'uploadImagenArticulo' ]);

        $router->get('/marcas', [ new MarcaModeloController($app), 'getMarcas' ]);
        $router->post('/marcas', [ new MarcaModeloController($app), 'storeMarca' ]);
        $router->put('/marcas/@id:[0-9]+', [ new MarcaModeloController($app), 'updateMarca' ]);
        $router->delete('/marcas/@id:[0-9]+', [ new MarcaModeloController($app), 'destroyMarca' ]);
        
        $router->get('/modelos', [ new MarcaModeloController($app), 'getModelos' ]);
        $router->post('/modelos', [ new MarcaModeloController($app), 'storeModelo' ]);
        $router->put('/modelos/@id:[0-9]+', [ new MarcaModeloController($app), 'updateModelo' ]);
        $router->delete('/modelos/@id:[0-9]+', [ new MarcaModeloController($app), 'destroyModelo' ]);

        // Tipos de Bien — selector en el formulario de registro de bienes
        // Valores base: 'electronico', 'fisico', 'vehiculo', 'inmueble'
        $router->get('/tipos-bien', [ new CatalogoController($app), 'getTiposBien' ]);
        $router->post('/tipos-bien', [ new CatalogoController($app), 'storeTipoBien' ]);
        $router->put('/tipos-bien/@id:[0-9]+', [ new CatalogoController($app), 'updateTipoBien' ]);
        $router->delete('/tipos-bien/@id:[0-9]+', [ new CatalogoController($app), 'destroyTipoBien' ]);
    }, [ JwtMiddleware::class, AdminOrSecretariaMiddleware::class ]); 

    // MÓDULO 4: ESTRUCTURA FÍSICA
    // - Admin: Configura el árbol de adscripciones (Paso 1 del Setup). Crea Edificios (Paso 8) y Espacios (Paso 9).
    $router->group('/estructura', function() use ($router, $app) {
        $router->post('/adscripciones', [ new AdscripcionController($app), 'store' ]);
        $router->put('/adscripciones/@id:[0-9]+', [ new AdscripcionController($app), 'update' ]);
        $router->delete('/adscripciones/@id:[0-9]+', [ new AdscripcionController($app), 'destroy' ]);

        $router->post('/direcciones-departamentos', [ new DireccionDepartamentoController($app), 'store' ]);
        $router->put('/direcciones-departamentos/@id:[0-9]+', [ new DireccionDepartamentoController($app), 'update' ]);
        $router->delete('/direcciones-departamentos/@id:[0-9]+', [ new DireccionDepartamentoController($app), 'destroy' ]);

        $router->post('/carreras', [ new CarreraController($app), 'store' ]);
        $router->put('/carreras/@id:[0-9]+', [ new CarreraController($app), 'update' ]);
        $router->delete('/carreras/@id:[0-9]+', [ new CarreraController($app), 'destroy' ]);

        $router->post('/edificios', [ new EdificioController($app), 'store' ]);
        $router->put('/edificios/@id:[0-9]+', [ new EdificioController($app), 'update' ]);
        $router->delete('/edificios/@id:[0-9]+', [ new EdificioController($app), 'destroy' ]);

        $router->post('/espacios', [ new EspacioController($app), 'store' ]);
        $router->put('/espacios/@id:[0-9]+', [ new EspacioController($app), 'update' ]);
        $router->delete('/espacios/@id:[0-9]+', [ new EspacioController($app), 'destroy' ]);
    }, [ JwtMiddleware::class, AdminMiddleware::class ]); 

    // - Lectura de Estructura (Abierta a todos para formularios de préstamos/resguardos)
    $router->group('/estructura', function() use ($router, $app) {
        $router->get('/adscripciones', [ new AdscripcionController($app), 'index' ]);
        $router->get('/direcciones-departamentos', [ new DireccionDepartamentoController($app), 'index' ]);
        $router->get('/carreras', [ new CarreraController($app), 'index' ]);
        $router->get('/edificios', [ new EdificioController($app), 'index' ]);
        $router->get('/espacios', [ new EspacioController($app), 'index' ]);
    }, [ JwtMiddleware::class ]);

    // - Modificación de Estructura (Solo Admin/Secretaria)
    $router->group('/estructura', function() use ($router, $app) {
        // Bloque 5 de Secretaria: Asignar responsables de espacio
        $router->post('/espacios/@id:[0-9]+/responsable', [ new EspacioController($app), 'asignarResponsable' ]);
        
        // Obtener todos los responsables de los espacios
        $router->get('/responsables', [ new EspacioController($app), 'getTodosLosResponsables' ]);
    }, [ JwtMiddleware::class, AdminOrSecretariaMiddleware::class ]); 

    // MÓDULO 5: GESTIÓN DE BIENES
    // - Secretaria: Su Bloque 2 (Registro del Día a Día). Etiqueta NFC, códigos QR.
    $router->group('/bienes', function() use ($router, $app) {
        $router->get('/qr/@num_inventario', [ new BienController($app), 'buscarPorQr' ]); // escáner de QR
        $router->get('', [ new BienController($app), 'index' ]);
        $router->post('', [ new BienController($app), 'store' ]); // crear bien
        $router->put('/@id:[0-9]+', [ new BienController($app), 'update' ]); // actualizar bien
        $router->delete('/@id:[0-9]+', [ new BienController($app), 'destroy' ]); // eliminar (soft-delete)
        $router->patch('/@id:[0-9]+/estado', [ new BienController($app), 'cambiarEstado' ]); // cambiar estado

        // --- ETIQUETAS (PDF 59×29mm para impresora de etiquetas) ---
        // Barras (CODE-128): devuelve PDF listo para imprimir
        $router->get('/@id:[0-9]+/etiqueta',        [ new BienController($app), 'etiqueta' ]);       // alias → barras
        $router->get('/@id:[0-9]+/etiqueta/barras', [ new BienController($app), 'etiqueta' ]);       // PDF código de barras
        // QR: devuelve PDF con QR que codifica la URL del bien
        $router->get('/@id:[0-9]+/etiqueta/qr',     [ new BienController($app), 'etiquetaQr' ]);     // PDF código QR
        // NFC: devuelve JSON con los datos para programar el tag en el frontend
        $router->get('/@id:[0-9]+/etiqueta/nfc',    [ new BienController($app), 'etiquetaNfc' ]);    // datos para tag NFC

        // --- IMAGEN DEL BIEN ---
        // multipart/form-data con campo "imagen" (JPEG/PNG/WEBP, máx 5MB)
        // Sube a Drive y guarda la URL en bienes.imagen_ruta
        $router->post('/@id:[0-9]+/imagen',         [ new BienController($app), 'uploadImagen' ]);   // subir foto del bien

        // --- PÉRDIDA Y REEMPLAZO ---
        // PATCH /bienes/{id}/perdido → profesor reporta bien perdido (notifica a secretaria)
        //                            → secretaria/admin marca directamente como perdido
        $router->patch('/@id:[0-9]+/perdido',        [ new BienController($app), 'reportarPerdido' ]); // reportar pérdida

        // POST /bienes/{id}/reemplazar → da de baja el bien y activa uno de bodega en su lugar
        // Solo secretaria/admin (la validación de rol se hace vía AdminOrSecretariaMiddleware en grupo anidado)
        $router->post('/@id:[0-9]+/reemplazar',      [ new BienController($app), 'reemplazar' ]);      // reemplazo por baja
    }, [ JwtMiddleware::class ]);

    // ========================================================================
    // MÓDULO 6: GESTIÓN DE PRÉSTAMOS
    // ========================================================================
    $router->group('/prestamos', function() use ($router, $app) {
        // RF-032: Listar préstamos con filtros (estado, tipo, solicitante)
        $router->get('', [ new PrestamoController($app), 'index' ]);
        $router->post('', [ new PrestamoController($app), 'store' ]); // Peticion Profesor
        $router->patch('/@id:[0-9]+/imprimir', [ new PrestamoController($app), 'imprimir' ]); // Secretaria imprime=aprueba
        $router->patch('/@id:[0-9]+/activar', [ new PrestamoController($app), 'activar' ]); // Secretaria activa tras firmas
        $router->patch('/@id:[0-9]+/cancelar', [ new PrestamoController($app), 'cancelar' ]);
        $router->patch('/@id:[0-9]+/devolver', [ new PrestamoController($app), 'devolver' ]);
    }, [ JwtMiddleware::class ]);

    // MÓDULO 7: GESTIÓN DE PRÉSTAMOS EXTERNOS
    // - Secretaria: Su Bloque 4. Préstamos a ajenos sin autorización de director, operados directo por Secretaria.
    $router->group('/prestamos/externos', function() use ($router, $app) {
        // Para enviar destino_externo=true dentro de PrestamoController unificado
        $router->get('', [ new PrestamoController($app), 'index' ]); 
        $router->post('', [ new PrestamoController($app), 'store' ]); // Secretaria crea directo
        $router->patch('/@id:[0-9]+/cancelar', [ new PrestamoController($app), 'cancelar' ]);
        $router->patch('/@id:[0-9]+/devolver', [ new PrestamoController($app), 'devolver' ]);
    }, [ JwtMiddleware::class, AdminOrSecretariaMiddleware::class ]); // Solo Secretaria y admin

    // MÓDULO 8: REPORTES Y PDFs
    // - Secretaria / Admin: Impresiones de todo tipo y concentrado final de reportes de resguardo.
    $router->group('/reportes', function() use ($router, $app) {
        $router->get('/resguardo/@id:[0-9]+', [ new ReporteController($app), 'resguardoIndividual' ]); //generar pdf de resguardos
        $router->post('/movimientos', [ new ReporteController($app), 'movimientosInternos' ]); //generar pdf de movimientos internos
        $router->get('/inventario', [ new ReporteController($app), 'inventarioPorUbicacion' ]); //generar pdf de inventario
        $router->get('/prestamo/@id:[0-9]+', [ new ReporteController($app), 'comprobantePrestamo' ]); //generar pdf de prestamo
        
        // Reportes en Excel para Director
        $router->get('/director/prestamos-excel', [ new ReporteController($app), 'historialPrestamosExcel' ]);
        $router->get('/director/inventario-excel', [ new ReporteController($app), 'inventarioGeneralExcel' ]);
    }, [ JwtMiddleware::class ]);

    // MÓDULO 8.5: GESTIÓN DE RESGUARDOS (RF-060A)
    // Panel: GET lista+stats, POST crear, PUT editar, PATCH dar-de-baja, GET detalle
    $router->group('/resguardos', function() use ($router, $app) {
        $router->get('',                        [ new ResguardoController($app), 'index' ]);       // lista + stats del panel
        $router->post('',                       [ new ResguardoController($app), 'store' ]);       // + Nuevo Resguardo
        $router->get('/@id:[0-9]+',             [ new ResguardoController($app), 'show' ]);        // detalle
        $router->put('/@id:[0-9]+',             [ new ResguardoController($app), 'update' ]);      // editar
        $router->patch('/@id:[0-9]+/baja',      [ new ResguardoController($app), 'darDeBaja' ]);   // dar de baja (desactivar)
    }, [ JwtMiddleware::class ]);

    // MÓDULO 9: NOTIFICACIONES
    $router->group('/notificaciones', function() use ($router, $app) {
        $router->get('', [ new NotificacionController($app), 'index' ]);
        $router->patch('/@id:[0-9]+/leer', [ new NotificacionController($app), 'marcarLeida' ]);
        $router->patch('/leer-todas', [ new NotificacionController($app), 'marcarTodasLeidas' ]);
        $router->post('/enviar-email', [ new NotificacionController($app), 'enviarEmail' ]);
    }, [ JwtMiddleware::class ]);

    // FOLIOS SIIA Y ESTRUCTURA IDENTIFICADORES (RF-009)
    // Agrupamos por prefijo para evitar conflictos de middleware y asegurar orden de ejecución
    $router->group('/folios-siia', function() use ($router, $app) {
        // 1. Ruta de lectura para Profesores (Seguridad dentro del controlador)
        $router->get('/usuario/@usuario_id:[0-9]+', [ new FolioSiiaController($app), 'getByUsuario' ]);

        // 2. Rutas administrativas (Solo Secretaria/Admin)
        $router->group('', function() use ($router, $app) {
            $router->get('', [ new FolioSiiaController($app), 'index' ]);
            $router->post('', [ new FolioSiiaController($app), 'store' ]);
            $router->put('/@id:[0-9]+', [ new FolioSiiaController($app), 'update' ]);
            $router->delete('/@id:[0-9]+', [ new FolioSiiaController($app), 'destroy' ]);
        }, [ AdminOrSecretariaMiddleware::class ]);
    }, [ JwtMiddleware::class ]);

    $router->group('/identificadores', function() use ($router, $app) {
        // 1. Ruta de lectura para Profesores (Seguridad dentro del controlador)
        $router->get('/usuario/@usuario_id:[0-9]+', [ new ProfesorIdentificadorController($app), 'getByUsuario' ]);

        // 2. Rutas administrativas (Solo Secretaria/Admin)
        $router->group('', function() use ($router, $app) {
            $router->get('', [ new ProfesorIdentificadorController($app), 'index' ]);
            $router->post('', [ new ProfesorIdentificadorController($app), 'store' ]);
            $router->put('/@id:[0-9]+', [ new ProfesorIdentificadorController($app), 'update' ]);
            $router->delete('/@id:[0-9]+', [ new ProfesorIdentificadorController($app), 'destroy' ]);
        }, [ AdminOrSecretariaMiddleware::class ]);
    }, [ JwtMiddleware::class ]);

    // MÓDULO 10: AUDITORÍA (RF-045A)
    // - Admin: Puede mirar el historial completo (solo lectura).
    $router->group('/auditoria', function() use ($router, $app) {
        $router->get('', [ new AuditoriaController($app), 'index' ]);
    }, [ JwtMiddleware::class, AdminMiddleware::class ]);

    // ========================================================================
    // ÁREA: PROFESOR (Restringido - Solo vista y uso de sus resguardos)
    // ========================================================================
    // Estas rutas mapean las características de operacion del Profesor 
    // y apuntan a los módulos base pero envueltos en su propio prefijo para testear más fácil.
    $router->group('/profesor', function() use ($router, $app) {
        // Mi Perfil Completo: Datos del profesor logueado para autocompletar formularios
        $router->get('/mi-perfil', [ new UsuarioController($app), 'miPerfil' ]);

        // Módulo 4: Consulta Responsables Espacio (Ve sus laboratorios asignados)
        $router->get('/mis-espacios', [ new EspacioController($app), 'misEspacios' ]);
        
        // Módulo 5: Ver sus Bienes a Resguardo ?contexto_resguardo=edificio/carrera
        $router->get('/mis-bienes', [ new BienController($app), 'misBienes' ]);
        
        // Módulo 6: Préstamos Entre Profesores
        $router->post('/prestamos/solicitar', [ new PrestamoController($app), 'store' ]);
        $router->get('/prestamos/historial', [ new PrestamoController($app), 'index' ]);
    }, [ JwtMiddleware::class ]);

    // ========================================================================
    // ÁREA: SECRETARIA (Vista Personal)
    // ========================================================================
    $router->group('/secretaria', function() use ($router, $app) {
        $router->get('/mi-perfil', [ new UsuarioController($app), 'miPerfil' ]);
        $router->get('/mis-espacios', [ new EspacioController($app), 'misEspacios' ]);
        $router->get('/mis-bienes', [ new BienController($app), 'misBienes' ]);
    }, [ JwtMiddleware::class, AdminOrSecretariaMiddleware::class ]);

    // ========================================================================
    // ÁREA: DIRECTOR (Restringido - Solo Lectura General) 
    // ========================================================================
    // Interceptado por DirectorReadOnlyMiddleware para proteger cualquier PUT/POST/DELETE 
    // si alguna ruta se llegara a mapear incorrectamente. 
    $router->group('/director', function() use ($router, $app) {
        
        // FASE 2: Consultas Operativas (Módulos de Catálogos y Estructura)
        $router->get('/catalogos/series', [ new CatalogoController($app), 'getSeries' ]);
        $router->get('/catalogos/familias', [ new CatalogoController($app), 'getFamilias' ]);
        $router->get('/catalogos/articulos', [ new CatalogoController($app), 'getArticulos' ]);
        $router->get('/catalogos/marcas', [ new MarcaModeloController($app), 'getMarcas' ]);
        $router->get('/catalogos/modelos', [ new MarcaModeloController($app), 'getModelos' ]);
        $router->get('/estructura/adscripciones', [ new AdscripcionController($app), 'index' ]);
        $router->get('/estructura/edificios', [ new EdificioController($app), 'index' ]);
        $router->get('/estructura/espacios', [ new EspacioController($app), 'index' ]);

        // FASE 2: Visión Universal del Inventario (Módulo de Bienes en modo God-Mode read)
        $router->get('/bienes/global', [ new BienController($app), 'index' ]);
        $router->get('/bienes/detalle/@id:[0-9]+', [ new BienController($app), 'show' ]);
        
        // FASE 3: Fiscalización y Descarga de Reportes y Documentos Firmados
        $router->get('/reportes/inventario/descargar', [ new ReporteController($app), 'inventarioPorUbicacion' ]);
        $router->get('/reportes/resguardo/@id:[0-9]+', [ new ReporteController($app), 'resguardoIndividual' ]);
        $router->get('/reportes/prestamo/@id:[0-9]+', [ new ReporteController($app), 'comprobantePrestamo' ]);

    }, [ JwtMiddleware::class, DirectorReadOnlyMiddleware::class ]);

}, [ CorsMiddleware::class, SecurityHeadersMiddleware::class ]);