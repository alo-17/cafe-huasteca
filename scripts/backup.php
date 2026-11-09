<?php
/**
 * Respaldo de la base de datos con mysqldump (usa las credenciales de config/).
 * Uso: php scripts/backup.php [carpeta-destino]      → respaldos/cafe_huasteca-AAAA-MM-DD-HHMM.sql.gz
 * Conserva los 14 respaldos más recientes. En XAMPP usa C:\xampp\mysql\bin\mysqldump.exe.
 */
if (PHP_SAPI !== 'cli') exit;
$c = require __DIR__ . '/../config/config.php';
$dir = rtrim($argv[1] ?? __DIR__ . '/../respaldos', '/\\');
@mkdir($dir, 0700, true);
$bin = PHP_OS_FAMILY === 'Windows' && is_file('C:/xampp/mysql/bin/mysqldump.exe') ? 'C:/xampp/mysql/bin/mysqldump.exe' : 'mysqldump';
$file = sprintf('%s/%s-%s.sql.gz', $dir, $c['DB_NAME'], date('Y-m-d-Hi'));
putenv('MYSQL_PWD=' . $c['DB_PASS']);   // evita exponer la contraseña en la lista de procesos
$cmd = sprintf('%s --single-transaction --routines --default-character-set=utf8mb4 -h%s -P%s -u%s %s',
    escapeshellarg($bin), escapeshellarg($c['DB_HOST']), escapeshellarg($c['DB_PORT']), escapeshellarg($c['DB_USER']), escapeshellarg($c['DB_NAME']));
$sql = shell_exec($cmd);
if (!$sql || !str_contains($sql, 'CREATE TABLE')) { fwrite(STDERR, "Error: mysqldump no generó el respaldo\n"); exit(1); }
file_put_contents($file, gzencode($sql, 9));
printf("Respaldo creado: %s (%d KB)\n", realpath($file), filesize($file) / 1024);
$all = glob("$dir/{$c['DB_NAME']}-*.sql.gz"); rsort($all);
foreach (array_slice($all, 14) as $old) unlink($old);
