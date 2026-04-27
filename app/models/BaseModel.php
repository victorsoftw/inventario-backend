<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class BaseModel extends Model {
    
    public function save(array $options = []) {
        $isNew = !$this->exists;
        $original = $this->getOriginal();
        
        $saved = parent::save($options);
        
        if ($saved) {
            $this->registrarAuditoria($isNew ? 'INSERT' : 'UPDATE', $original, $this->getAttributes());
        }
        
        return $saved;
    }

    public function delete() {
        $original = $this->getAttributes();
        $deleted = parent::delete();
        
        if ($deleted) {
            $this->registrarAuditoria('DELETE', $original, []);
        }
        
        return $deleted;
    }

    protected function registrarAuditoria($accion, $anteriores, $nuevos) {
        // Ignorar si es la propia tabla de auditoría
        if ($this->table === 'historial_auditoria') {
            return;
        }

        $usuario_id = null;
        if (class_exists('\Flight') && \Flight::request() && isset(\Flight::request()->data->user->user_id)) {
            $usuario_id = \Flight::request()->data->user->user_id;
        }

        Auditoria::create([
            'tabla_afectada' => $this->table,
            'registro_id' => $this->getKey(),
            'accion' => $accion,
            'usuario_id' => $usuario_id,
            'datos_anteriores' => empty($anteriores) ? null : $anteriores,
            'datos_nuevos' => empty($nuevos) ? null : $nuevos,
            'ip_origen' => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null,
        ]);
    }
}
