<?php

namespace app\controllers;

use flight\Engine;
use app\models\Serie;
use app\models\Familia;
use app\models\Articulo;
use app\models\TipoBien;
use app\services\ImagenService;
use Exception;

class CatalogoController {
    protected Engine $app;

    public function __construct(Engine $app) {
        $this->app = $app;
    }

    // ==========================================
    // SERIES  (tabla: series, campo: descripcion)
    // ==========================================
    public function getSeries() {
        $request = $this->app->request();
        $query = Serie::with('familias');
        if (isset($request->query['activo'])) {
            $query->where('activo', filter_var($request->query['activo'], FILTER_VALIDATE_BOOLEAN));
        }
        return $this->app->json(['data' => $query->get()], 200);
    }

    public function storeSerie() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        // La BD requiere: codigo (NOT NULL) + nombre (NOT NULL). descripcion es opcional.
        // Acepta 'nombre' o 'descripcion' como texto principal para compatibilidad con el frontend.
        $nombre = $data['nombre'] ?? $data['descripcion'] ?? null;
        if (empty($data['codigo']) || empty($nombre)) {
            return $this->app->json(['error' => 'El código y el nombre son obligatorios'], 400);
        }

        try {
            $serie = Serie::create([
                'codigo'      => $data['codigo'],
                'nombre'      => $nombre,
                'descripcion' => $data['descripcion'] ?? null,
                'activo'      => $data['activo'] ?? true,
            ]);
            return $this->app->json(['message' => 'Serie creada', 'data' => $serie], 201);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al crear serie: ' . $e->getMessage()], 500);
        }
    }

    public function updateSerie($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $serie = Serie::find($id);
        if (!$serie) return $this->app->json(['error' => 'Serie no encontrada'], 404);

        try {
            if (isset($data['codigo']))      $serie->codigo      = $data['codigo'];
            // Acepta 'nombre' o 'descripcion' para compatibilidad con el frontend
            if (isset($data['nombre']))      $serie->nombre      = $data['nombre'];
            if (isset($data['descripcion'])) {
                $serie->nombre      = $data['descripcion']; // descripcion mapea a nombre en la BD
                $serie->descripcion = $data['descripcion'];
            }
            if (isset($data['activo']))      $serie->activo      = filter_var($data['activo'], FILTER_VALIDATE_BOOLEAN);
            $serie->save();
            return $this->app->json(['message' => 'Serie actualizada', 'data' => $serie], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar serie: ' . $e->getMessage()], 500);
        }
    }

    public function destroySerie($id) {
        $serie = Serie::find($id);
        if (!$serie) return $this->app->json(['error' => 'Serie no encontrada'], 404);

        try {
            $serie->activo = false;
            $serie->save();
            return $this->app->json(['message' => 'Serie dada de baja lógicamente'], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al dar de baja serie: ' . $e->getMessage()], 500);
        }
    }

    // ==========================================
    // FAMILIAS  (tabla: familias, campo: descripcion)
    // ==========================================
    public function getFamilias() {
        $request = $this->app->request();
        $query = Familia::with('serie');
        if (isset($request->query['serie_id'])) {
            $query->where('serie_id', $request->query['serie_id']);
        }
        if (isset($request->query['activo'])) {
            $query->where('activo', filter_var($request->query['activo'], FILTER_VALIDATE_BOOLEAN));
        }
        return $this->app->json(['data' => $query->get()], 200);
    }

    public function storeFamilia() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        // La BD requiere: serie_id, codigo, nombre (NOT NULL). No existe columna 'descripcion'.
        // Acepta 'nombre' o 'descripcion' del frontend para compatibilidad.
        $nombre = $data['nombre'] ?? $data['descripcion'] ?? null;
        if (empty($data['serie_id']) || empty($data['codigo']) || empty($nombre)) {
            return $this->app->json(['error' => 'El serie_id, código y nombre son obligatorios'], 400);
        }

        try {
            $familia = Familia::create([
                'serie_id' => $data['serie_id'],
                'codigo'   => $data['codigo'],
                'nombre'   => $nombre,
                'activo'   => $data['activo'] ?? true,
            ]);
            $familia->load('serie');
            return $this->app->json(['message' => 'Familia creada', 'data' => $familia], 201);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al crear familia: ' . $e->getMessage()], 500);
        }
    }

    public function updateFamilia($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $familia = Familia::find($id);
        if (!$familia) return $this->app->json(['error' => 'Familia no encontrada'], 404);

        try {
            if (isset($data['serie_id'])) $familia->serie_id = $data['serie_id'];
            if (isset($data['codigo']))   $familia->codigo   = $data['codigo'];
            // Acepta 'nombre' o 'descripcion'
            if (isset($data['nombre']))      $familia->nombre = $data['nombre'];
            if (isset($data['descripcion'])) $familia->nombre = $data['descripcion'];
            if (isset($data['activo']))      $familia->activo = filter_var($data['activo'], FILTER_VALIDATE_BOOLEAN);
            $familia->save();
            $familia->load('serie');
            return $this->app->json(['message' => 'Familia actualizada', 'data' => $familia], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar familia: ' . $e->getMessage()], 500);
        }
    }

    public function destroyFamilia($id) {
        $familia = Familia::find($id);
        if (!$familia) return $this->app->json(['error' => 'Familia no encontrada'], 404);

        try {
            $familia->activo = false;
            $familia->save();
            return $this->app->json(['message' => 'Familia dada de baja lógicamente'], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al dar de baja familia: ' . $e->getMessage()], 500);
        }
    }

    // ==========================================
    // ARTÍCULOS  (tabla: catalogo_articulos, campo: descripcion)
    // ==========================================
    public function getArticulos() {
        $request = $this->app->request();
        $query = Articulo::with(['familia.serie']);
        if (isset($request->query['familia_id'])) {
            $query->where('familia_id', $request->query['familia_id']);
        }
        // catalogo_articulos no tiene columna 'activo' — filtro removido
        return $this->app->json(['data' => $query->get()], 200);
    }

    public function storeArticulo() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        // La BD requiere: familia_id, codigo, nombre (NOT NULL). No existe columna 'descripcion'.
        // Acepta 'nombre' o 'descripcion' del frontend para compatibilidad.
        $nombre = $data['nombre'] ?? $data['descripcion'] ?? null;
        $required = ['familia_id', 'codigo'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return $this->app->json(['error' => "El campo $field es obligatorio"], 400);
            }
        }
        if (empty($nombre)) {
            return $this->app->json(['error' => 'El nombre/descripción del artículo es obligatorio'], 400);
        }

        try {
            $articulo = Articulo::create([
                'familia_id'  => $data['familia_id'],
                'codigo'      => $data['codigo'],
                'nombre'      => $nombre,
                'tipo_bien_id'=> $data['tipo_bien_id'] ?? null,
                'precio'      => $data['precio']       ?? null,
                'num_factura' => $data['num_factura']  ?? null,
                // catalogo_articulos no tiene columna 'activo'
            ]);
            $articulo->load('familia.serie');
            return $this->app->json(['message' => 'Artículo creado', 'data' => $articulo], 201);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al crear artículo: ' . $e->getMessage()], 500);
        }
    }

    public function updateArticulo($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $articulo = Articulo::find($id);
        if (!$articulo) return $this->app->json(['error' => 'Artículo no encontrado'], 404);

        try {
            if (isset($data['familia_id']))   $articulo->familia_id   = $data['familia_id'];
            if (isset($data['codigo']))       $articulo->codigo       = $data['codigo'];
            // Acepta 'nombre' o 'descripcion' (compatibilidad frontend)
            if (isset($data['nombre']))       $articulo->nombre       = $data['nombre'];
            if (isset($data['descripcion']))  $articulo->nombre       = $data['descripcion'];
            if (isset($data['tipo_bien_id'])) $articulo->tipo_bien_id = $data['tipo_bien_id'];
            if (isset($data['precio']))       $articulo->precio       = $data['precio'];
            if (isset($data['num_factura']))  $articulo->num_factura  = $data['num_factura'];
            // catalogo_articulos NO tiene columna 'activo' — se ignora si el frontend la envía
            $articulo->save();
            $articulo->load('familia.serie');
            return $this->app->json(['message' => 'Artículo actualizado', 'data' => $articulo], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar artículo: ' . $e->getMessage()], 500);
        }
    }

    public function destroyArticulo($id) {
        $articulo = Articulo::find($id);
        if (!$articulo) return $this->app->json(['error' => 'Artículo no encontrado'], 404);

        // catalogo_articulos NO tiene columna 'activo'.
        // Se realiza eliminación física solo si no tiene bienes asociados.
        try {
            $articulo->delete();
            return $this->app->json(['message' => 'Artículo eliminado del catálogo'], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'No se puede eliminar el artículo (puede tener bienes asociados): ' . $e->getMessage()], 409);
        }
    }

    // ==========================================
    // TIPOS DE BIEN  (tabla: tipos_bien)
    // Usado en el formulario de registro de bienes como selector.
    // Ejemplos: 'electronico', 'fisico', 'vehiculo', 'inmueble'
    // ==========================================
    public function getTiposBien() {
        $request = $this->app->request();
        $query = TipoBien::query();
        if (isset($request->query['activo'])) {
            $query->where('activo', filter_var($request->query['activo'], FILTER_VALIDATE_BOOLEAN));
        }
        return $this->app->json(['data' => $query->get()], 200);
    }

    public function storeTipoBien() {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        if (empty($data['nombre'])) {
            return $this->app->json(['error' => 'El nombre es obligatorio'], 400);
        }

        try {
            $tipo = TipoBien::create([
                'nombre'      => strtolower(trim($data['nombre'])),
                'descripcion' => $data['descripcion'] ?? null,
                'activo'      => $data['activo'] ?? true,
            ]);
            return $this->app->json(['message' => 'Tipo de bien creado', 'data' => $tipo], 201);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al crear tipo: ' . $e->getMessage()], 500);
        }
    }

    public function updateTipoBien($id) {
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true) ?? $request->data->getData();

        $tipo = TipoBien::find($id);
        if (!$tipo) return $this->app->json(['error' => 'Tipo de bien no encontrado'], 404);

        try {
            if (isset($data['nombre']))      $tipo->nombre      = strtolower(trim($data['nombre']));
            if (isset($data['descripcion'])) $tipo->descripcion = $data['descripcion'];
            if (isset($data['activo']))      $tipo->activo      = filter_var($data['activo'], FILTER_VALIDATE_BOOLEAN);
            $tipo->save();
            return $this->app->json(['message' => 'Tipo de bien actualizado', 'data' => $tipo], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al actualizar tipo: ' . $e->getMessage()], 500);
        }
    }

    public function destroyTipoBien($id) {
        $tipo = TipoBien::find($id);
        if (!$tipo) return $this->app->json(['error' => 'Tipo de bien no encontrado'], 404);

        try {
            $tipo->activo = false;
            $tipo->save();
            return $this->app->json(['message' => 'Tipo de bien desactivado'], 200);
        } catch (Exception $e) {
            return $this->app->json(['error' => 'Error al desactivar tipo: ' . $e->getMessage()], 500);
        }
    }

    // ==========================================
    // IMAGEN DE ARTÍCULO  (tabla: catalogo_articulos.imagen_ruta)
    // POST /catalogos/articulos/{id}/imagen
    // Recibe: multipart/form-data con campo "imagen" (JPEG/PNG/WEBP, máx 5MB)
    // Sube a Google Drive y guarda la URL en imagen_ruta
    // ==========================================
    public function uploadImagenArticulo($id) {
        $articulo = Articulo::find($id);
        if (!$articulo) return $this->app->json(['error' => 'Artículo no encontrado'], 404);

        // ── MODO A: multipart/form-data con campo "imagen" ──────────────────
        if (!empty($_FILES['imagen'])) {
            $file = $_FILES['imagen'];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errores = [
                    UPLOAD_ERR_INI_SIZE   => 'El archivo supera upload_max_filesize en php.ini',
                    UPLOAD_ERR_FORM_SIZE  => 'El archivo supera MAX_FILE_SIZE del formulario',
                    UPLOAD_ERR_PARTIAL    => 'El archivo se subió parcialmente',
                    UPLOAD_ERR_NO_FILE    => 'No se subió ningún archivo',
                    UPLOAD_ERR_NO_TMP_DIR => 'Falta carpeta temporal en el servidor',
                    UPLOAD_ERR_CANT_WRITE => 'Error al escribir en disco',
                ];
                return $this->app->json([
                    'error' => $errores[$file['error']] ?? 'Error de subida código: ' . $file['error']
                ], 400);
            }

            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
            $finfo    = new \finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($file['tmp_name']);
            if (!in_array($mimeType, $allowedMimes)) {
                return $this->app->json(['error' => 'Formato no permitido. Solo JPEG, PNG o WEBP. Recibido: ' . $mimeType], 400);
            }
            if ($file['size'] > 5 * 1024 * 1024) {
                return $this->app->json(['error' => 'La imagen no puede superar los 5 MB.'], 400);
            }

            return $this->_subirArchivoArticulo($articulo, $file['tmp_name'], $mimeType, false);
        }

        // ── MODO B: JSON con imagen en base64 ────────────────────────────────
        // Angular puede enviar: { "imagen_base64": "data:image/jpeg;base64,/9j/..." }
        $request = $this->app->request();
        $data = json_decode($request->getBody(), true);

        if (!empty($data['imagen_base64'])) {
            $b64 = $data['imagen_base64'];

            // Extraer mimeType y datos del data URI
            if (preg_match('/^data:(image\/\w+);base64,(.+)$/', $b64, $matches)) {
                $mimeType  = $matches[1];
                $imageData = base64_decode($matches[2]);
            } else {
                // Sin prefijo data URI — asumir JPEG
                $mimeType  = 'image/jpeg';
                $imageData = base64_decode($b64);
            }

            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!in_array($mimeType, $allowedMimes)) {
                return $this->app->json(['error' => 'Formato no permitido. Solo JPEG, PNG o WEBP.'], 400);
            }
            if (strlen($imageData) > 5 * 1024 * 1024) {
                return $this->app->json(['error' => 'La imagen no puede superar los 5 MB.'], 400);
            }

            // Guardar en /tmp temporalmente
            $ext     = explode('/', $mimeType)[1];
            $tmpPath = sys_get_temp_dir() . '/art_' . $id . '_' . time() . '.' . $ext;
            file_put_contents($tmpPath, $imageData);

            return $this->_subirArchivoArticulo($articulo, $tmpPath, $mimeType, true);
        }

        // ── Ningún modo funcionó ─────────────────────────────────────────────
        return $this->app->json([
            'error'  => 'No se recibió imagen. Usa multipart/form-data con campo "imagen" O JSON con "imagen_base64".',
            'debug'  => [
                '_FILES_keys'       => array_keys($_FILES),
                'content_type'      => $_SERVER['CONTENT_TYPE'] ?? 'no definido',
                'body_json_keys'    => !empty($data) ? array_keys($data) : [],
            ],
        ], 400);
    }

    /** Helper compartido: sube el archivo a Drive/local y guarda la URL */
    private function _subirArchivoArticulo(Articulo $articulo, string $filePath, string $mimeType, bool $deleteTmp): mixed {
        try {
            $ext           = match ($mimeType) {
                'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', default => 'jpg',
            };
            $filename = 'ART_' . $articulo->codigo . '_' . $articulo->id . '_' . time() . '.' . $ext;

            $imagenService = new ImagenService();
            $url           = $imagenService->subir($filePath, $filename, $mimeType, 'imagenes/articulos');

            if ($deleteTmp && file_exists($filePath)) unlink($filePath);

            $articulo->imagen_ruta = $url;
            $articulo->save();

            return $this->app->json([
                'message'     => 'Imagen del artículo subida correctamente',
                'imagen_url'  => $url,
                'articulo_id' => $articulo->id,
                'codigo'      => $articulo->codigo,
            ], 200);
        } catch (Exception $e) {
            if ($deleteTmp && file_exists($filePath)) unlink($filePath);
            return $this->app->json(['error' => 'Error al subir imagen: ' . $e->getMessage()], 500);
        }
    }
}
