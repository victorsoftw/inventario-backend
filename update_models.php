<?php

$dir = __DIR__ . '/app/models';
$files = glob($dir . '/*.php');

foreach ($files as $f) {
    if (basename($f) == 'BaseModel.php') continue;
    $c = file_get_contents($f);
    
    // Si ya usa BaseModel, lo saltamos
    if (strpos($c, 'extends BaseModel') !== false) {
        continue;
    }
    
    $c = str_replace('extends Model', 'extends BaseModel', $c);
    $c = str_replace('use Illuminate\Database\Eloquent\Model;', "use Illuminate\Database\Eloquent\Model;\nuse app\models\BaseModel;", $c);
    file_put_contents($f, $c);
    echo "Updated " . basename($f) . "\n";
}
