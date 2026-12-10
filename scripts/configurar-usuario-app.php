<?php
declare(strict_types=1);
/**
 * Crea o actualiza un usuario MySQL dedicado para la aplicación (`preverix_app`)
 * con privilegios mínimos (SELECT, INSERT, UPDATE sobre la base configurada; sin DELETE, DROP ni root).
 * Requisito S4 y sección 7 del Documento 6.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../app/bootstrap.php';

$cfgPath = __DIR__ . '/../app/config.local.php';
$c = require $cfgPath;
$database = (string)$c['database'];
if (!preg_match('/^preverix_[a-z0-9_]+$/D', $database)) {
    exit("Nombre de base no permitido.\n");
}

$appUser = 'preverix_app';
$password = bin2hex(random_bytes(24));

// Conectar como administrador local para crear la cuenta mínima (no se guarda root en despliegue).
$adminPass = $c['username'] === 'root' ? (string)$c['password'] : '';
$admin = new PDO(
    'mysql:host=' . $c['host'] . ';port=' . $c['port'] . ';charset=utf8mb4',
    'root',
    $adminPass,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$account = $admin->quote($appUser) . "@'127.0.0.1'";
$exists = $admin->prepare("SELECT COUNT(*) FROM mysql.user WHERE User=? AND Host='127.0.0.1'");
$exists->execute([$appUser]);
if (!(int)$exists->fetchColumn()) {
    $admin->exec('CREATE USER ' . $account . ' IDENTIFIED BY ' . $admin->quote($password));
} else {
    $admin->exec('ALTER USER ' . $account . ' IDENTIFIED BY ' . $admin->quote($password));
}
$admin->exec('REVOKE ALL PRIVILEGES, GRANT OPTION FROM ' . $account);
$admin->exec('GRANT SELECT, INSERT, UPDATE ON `' . $database . '`.* TO ' . $account);
$admin->exec('FLUSH PRIVILEGES');

$localPhp = "<?php\nreturn [\n"
    . " 'host'=>" . var_export((string)$c['host'], true) . ",\n"
    . " 'port'=>" . (int)$c['port'] . ",\n"
    . " 'database'=>" . var_export($database, true) . ",\n"
    . " 'username'=>" . var_export($appUser, true) . ",\n"
    . " 'password'=>" . var_export($password, true) . ",\n"
    . "];\n";
file_put_contents($cfgPath, $localPhp);

echo "Usuario de aplicación '{$appUser}@127.0.0.1' configurado con privilegios mínimos (SELECT, INSERT, UPDATE; sin DELETE ni DROP).\n";
echo "Actualizado app/config.local.php (ignorado por Git; contraseña nunca impresa).\n";
