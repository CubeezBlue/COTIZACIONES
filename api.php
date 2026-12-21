<?php
/**
 * API de Seguimiento de cotizaciones (PHP + MySQL, pensada para Hostinger).
 *
 * Cada subdominio es una empresa: config.php dice a qué base y carpeta de archivos
 * va cada uno. Los datos de una cotización se guardan como JSON en una fila.
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function out($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// La configuración vive FUERA de public_html para que ningún despliegue de Git la borre.
// Con la app en public_html/cotizaciones, el archivo va en la carpeta del dominio:
//   domains/np-websolutions.com/cotizaciones-config.php
$candidatos = [__DIR__ . '/../../cotizaciones-config.php', __DIR__ . '/config.php'];
$cfgFile = null;
foreach ($candidatos as $f) { if (is_file($f)) { $cfgFile = $f; break; } }
if (!$cfgFile) {
    out(['error' => 'Falta cotizaciones-config.php en el servidor (copiá config.example.php).'], 500);
}
$CFG  = require $cfgFile;
$host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
$EMP  = $CFG['empresas'][$host] ?? null;
if (!$EMP) {
    out(['error' => 'Este subdominio no está configurado.'], 404);
}

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
      || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('cotiz');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
session_start();

function db(): PDO {
    global $EMP;
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = new PDO(
        'mysql:host=' . ($EMP['db_host'] ?? 'localhost') . ';dbname=' . $EMP['db_name'] . ';charset=utf8mb4',
        $EMP['db_user'], $EMP['db_pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    return $pdo;
}

function crear_tablas(): void {
    $o = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    db()->exec("CREATE TABLE IF NOT EXISTS cotizaciones (
        numero VARCHAR(100) NOT NULL PRIMARY KEY,
        data LONGTEXT NOT NULL,
        actualizado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) $o");
    db()->exec("CREATE TABLE IF NOT EXISTS ajustes (k VARCHAR(50) NOT NULL PRIMARY KEY, v TEXT NOT NULL) $o");
    db()->exec("CREATE TABLE IF NOT EXISTS login_intentos (ip VARCHAR(45) NOT NULL PRIMARY KEY, n INT NOT NULL, desde INT NOT NULL) $o");
}

function ajuste(string $k): ?string {
    $s = db()->prepare('SELECT v FROM ajustes WHERE k = ?');
    $s->execute([$k]);
    $v = $s->fetchColumn();
    return $v === false ? null : (string)$v;
}

function set_ajuste(string $k, string $v): void {
    db()->prepare('INSERT INTO ajustes (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)')->execute([$k, $v]);
}

function body(): array {
    $j = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($j)) out(['error' => 'Datos inválidos.'], 400);
    return $j;
}

function numero_valido($n): string {
    $n = trim((string)$n);
    if ($n === '' || mb_strlen($n) > 100) out(['error' => 'Número de cotización inválido.'], 400);
    return $n;
}

function carpeta(): string {
    global $EMP;
    $d = rtrim((string)$EMP['archivos'], '/\\');
    if (!is_dir($d) && !mkdir($d, 0750, true)) out(['error' => 'No se pudo crear la carpeta de archivos.'], 500);
    return $d;
}

function ruta(string $numero): string {
    return carpeta() . '/' . hash('sha256', $numero) . '.bin';
}

function requiere_login(): void {
    global $host;
    if (empty($_SESSION['ok'][$host])) out(['error' => 'Sesión vencida.'], 401);
}

function requiere_post(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(['error' => 'Método no permitido.'], 405);
}

$action = $_GET['action'] ?? '';

try {
    switch ($action) {

    case 'ping':
        crear_tablas();
        $cf = json_decode(ajuste('cfg') ?? 'null', true);
        $resp = ['ok' => true, 'auth' => !empty($_SESSION['ok'][$host]), 'empresa' => (is_array($cf) && !empty($cf['empresa'])) ? $cf['empresa'] : ($EMP['nombre'] ?? '')];
        if (!empty($EMP['demo'])) { $resp['demo'] = true; $resp['clave_demo'] = (string)($EMP['clave_inicial'] ?? ''); }
        out($resp);

    case 'login':
        requiere_post();
        crear_tablas();
        $ip  = substr($_SERVER['REMOTE_ADDR'] ?? '?', 0, 45);
        $now = time();
        $s = db()->prepare('SELECT n, desde FROM login_intentos WHERE ip = ?');
        $s->execute([$ip]);
        $r = $s->fetch();
        if ($r && $now - (int)$r['desde'] < 900 && (int)$r['n'] >= 10) {
            out(['error' => 'Demasiados intentos. Probá de nuevo en 15 minutos.'], 429);
        }
        $clave = (string)(body()['clave'] ?? '');
        $hash  = ajuste('clave');
        if ($hash === null) {
            $ini = (string)($EMP['clave_inicial'] ?? '');
            $ok  = $ini !== '' && hash_equals($ini, $clave);
            if ($ok) set_ajuste('clave', password_hash($clave, PASSWORD_DEFAULT));
        } else {
            $ok = password_verify($clave, $hash);
        }
        if (!$ok) {
            if ($r && $now - (int)$r['desde'] < 900) {
                db()->prepare('UPDATE login_intentos SET n = n + 1 WHERE ip = ?')->execute([$ip]);
            } else {
                db()->prepare('REPLACE INTO login_intentos (ip, n, desde) VALUES (?, 1, ?)')->execute([$ip, $now]);
            }
            sleep(1);
            out(['error' => 'Clave incorrecta.'], 403);
        }
        db()->prepare('DELETE FROM login_intentos WHERE ip = ?')->execute([$ip]);
        session_regenerate_id(true);
        $_SESSION['ok'][$host] = true;
        out(['ok' => true]);

    case 'logout':
        unset($_SESSION['ok'][$host]);
        out(['ok' => true]);

    case 'list':
        requiere_login();
        $cots = [];
        foreach (db()->query('SELECT data FROM cotizaciones') as $row) {
            $c = json_decode($row['data'], true);
            if (is_array($c)) $cots[] = $c;
        }
        $cfg = json_decode(ajuste('cfg') ?? 'null', true);
        if (is_array($cfg) && empty($cfg['empresa'])) $cfg['empresa'] = $EMP['nombre'] ?? '';
        if (!is_array($cfg)) $cfg = ['empresa' => $EMP['nombre'] ?? ''];
        out(['cots' => $cots, 'cfg' => $cfg]);

    case 'save':
        requiere_login(); requiere_post();
        $c = body();
        $n = numero_valido($c['numero'] ?? '');
        unset($c['ejemplo']);
        $json = json_encode($c, JSON_UNESCAPED_UNICODE);
        if (strlen($json) > 1000000) out(['error' => 'La cotización tiene demasiados datos.'], 413);
        db()->prepare('INSERT INTO cotizaciones (numero, data) VALUES (?, ?) ON DUPLICATE KEY UPDATE data = VALUES(data)')->execute([$n, $json]);
        out(['ok' => true]);

    case 'delete':
        requiere_login(); requiere_post();
        $n = numero_valido(body()['numero'] ?? '');
        db()->prepare('DELETE FROM cotizaciones WHERE numero = ?')->execute([$n]);
        foreach ([ruta($n), ruta($n) . '.type'] as $f) if (is_file($f)) unlink($f);
        out(['ok' => true]);

    case 'rename':
        requiere_login(); requiere_post();
        $b = body();
        $viejo = numero_valido($b['viejo'] ?? '');
        $nuevo = numero_valido($b['nuevo'] ?? '');
        $pdo = db();
        $pdo->beginTransaction();
        $s = $pdo->prepare('SELECT 1 FROM cotizaciones WHERE numero = ?');
        $s->execute([$nuevo]);
        if ($s->fetchColumn()) { $pdo->rollBack(); out(['error' => 'Ya existe una cotización con ese número.'], 409); }
        $s = $pdo->prepare('SELECT data FROM cotizaciones WHERE numero = ? FOR UPDATE');
        $s->execute([$viejo]);
        $data = $s->fetchColumn();
        if ($data !== false) {
            $c = json_decode((string)$data, true) ?: [];
            $c['numero'] = $nuevo;
            $pdo->prepare('UPDATE cotizaciones SET numero = ?, data = ? WHERE numero = ?')
                ->execute([$nuevo, json_encode($c, JSON_UNESCAPED_UNICODE), $viejo]);
        }
        $pdo->commit();
        foreach (['', '.type'] as $ext) {
            if (is_file(ruta($viejo) . $ext)) rename(ruta($viejo) . $ext, ruta($nuevo) . $ext);
        }
        out(['ok' => true]);

    case 'upload':
        requiere_login(); requiere_post();
        $n = numero_valido($_POST['numero'] ?? '');
        $f = $_FILES['archivo'] ?? null;
        if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK) out(['error' => 'No llegó el archivo.'], 400);
        if ($f['size'] > 15 * 1024 * 1024) out(['error' => 'El archivo supera los 15 MB.'], 413);
        $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
        $permitidos = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($tipo, $permitidos, true)) out(['error' => 'Solo se aceptan PDF o fotos (JPG, PNG, WEBP).'], 415);
        $dest = ruta($n);
        if (!move_uploaded_file($f['tmp_name'], $dest)) out(['error' => 'No se pudo guardar el archivo.'], 500);
        file_put_contents($dest . '.type', $tipo);
        out(['ok' => true]);

    case 'file':
        requiere_login();
        $n = numero_valido($_GET['numero'] ?? '');
        $p = ruta($n);
        if (!is_file($p)) out(['error' => 'Sin archivo.'], 404);
        $tipo = is_file($p . '.type') ? trim((string)file_get_contents($p . '.type')) : 'application/pdf';
        header('Content-Type: ' . $tipo);
        header('Content-Length: ' . filesize($p));
        header('Content-Disposition: inline');
        readfile($p);
        exit;

    case 'config':
        requiere_login(); requiere_post();
        $c = body();
        $names = array_values(array_filter(array_map(fn($x) => mb_substr(trim((string)$x), 0, 40), (array)($c['names'] ?? [])), 'strlen'));
        $limpio = [
            'names' => array_slice($names, 0, 20) ?: ['Nico', 'Nati', 'Carla'],
            'days'  => max(1, min(60, (int)($c['days'] ?? 2))),
            'msg'   => mb_substr((string)($c['msg'] ?? ''), 0, 1000),
            'empresa' => mb_substr(trim((string)($c['empresa'] ?? '')), 0, 80),
        ];
        set_ajuste('cfg', json_encode($limpio, JSON_UNESCAPED_UNICODE));
        out(['ok' => true]);

    case 'reset':
        requiere_login(); requiere_post();
        if (empty($EMP['demo'])) out(['error' => 'Solo disponible en la versión de prueba.'], 403);
        db()->exec('DELETE FROM cotizaciones');
        db()->prepare('DELETE FROM ajustes WHERE k = ?')->execute(['cfg']);
        foreach (glob(carpeta() . '/*') ?: [] as $f) if (is_file($f)) unlink($f);
        out(['ok' => true]);

    case 'password':
        requiere_login(); requiere_post();
        if (!empty($EMP['demo'])) out(['error' => 'En la versión de prueba la clave no se cambia.'], 403);
        $b = body();
        $hash = ajuste('clave');
        if ($hash === null || !password_verify((string)($b['actual'] ?? ''), $hash)) out(['error' => 'La clave actual no es correcta.'], 403);
        $nueva = (string)($b['nueva'] ?? '');
        if (mb_strlen($nueva) < 8) out(['error' => 'La clave nueva tiene que tener 8 caracteres o más.'], 400);
        set_ajuste('clave', password_hash($nueva, PASSWORD_DEFAULT));
        out(['ok' => true]);

    default:
        out(['error' => 'Acción desconocida.'], 400);
    }
} catch (Throwable $e) {
    error_log('cotizaciones: ' . $e->getMessage());
    out(['error' => 'Error del servidor. Revisá config.php y la base de datos.'], 500);
}
