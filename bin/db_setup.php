<?php
declare(strict_types=1);

/**
 * One-shot DB bootstrap: creates the database (if missing), imports schema.sql,
 * then imports phase5.sql. Idempotent-ish — re-running drops & recreates the
 * tables defined in schema.sql (matches its explicit DROP TABLE IF EXISTS).
 *
 * Usage:
 *   php bin/db_setup.php
 *
 * Reads DB_* from .env via HumanAI\Core\App boot.
 */

use HumanAI\Core\App;
use HumanAI\Core\Autoloader;

if (PHP_SAPI !== 'cli') { fwrite(STDERR, "CLI only\n"); exit(1); }

$base = dirname(__DIR__);
if (is_file($base . '/vendor/autoload.php')) {
    require $base . '/vendor/autoload.php';
} else {
    require $base . '/src/Core/Autoloader.php';
    Autoloader::register($base);
}
App::boot($base);

$cfg = App::config('db');
$dbName = $cfg['database'];

// Connect WITHOUT selecting a database, so we can CREATE DATABASE IF NOT EXISTS first.
$dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $cfg['host'], $cfg['port']);
echo "Connecting to MySQL at {$cfg['host']}:{$cfg['port']} as {$cfg['username']}...\n";
$pdo = new PDO($dsn, $cfg['username'], $cfg['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
echo "OK — server " . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION) . "\n";

$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
echo "Database `{$dbName}` ensured.\n";
$pdo->exec("USE `{$dbName}`");

foreach ([$base . '/sql/schema.sql', $base . '/sql/phase5.sql'] as $path) {
    if (!is_file($path)) {
        echo "  skip (not found): $path\n";
        continue;
    }
    echo "Importing " . basename($path) . " ...\n";
    $sql = (string) file_get_contents($path);
    // Strip "CREATE DATABASE" + "USE" lines — we already handled those.
    $sql = preg_replace('/^\s*CREATE\s+DATABASE[^;]+;/mi', '', $sql) ?? $sql;
    $sql = preg_replace('/^\s*USE\s+[^;]+;/mi', '', $sql) ?? $sql;
    $statements = splitStatements($sql);
    $n = 0;
    foreach ($statements as $stmt) {
        $trim = trim($stmt);
        if ($trim === '' || str_starts_with($trim, '--')) continue;
        $pdo->exec($trim);
        $n++;
    }
    echo "  executed {$n} statement(s).\n";
}

echo "\nTables now present:\n";
foreach ($pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN) as $t) {
    echo "  - {$t}\n";
}

echo "\nDone.\n";

/** Naive statement splitter on ';' at line ends — fine for our schema files (no procedures). */
function splitStatements(string $sql): array {
    $out = [];
    $buf = '';
    foreach (preg_split('/\r?\n/', $sql) ?: [] as $line) {
        if (preg_match('/^\s*--/', $line)) {
            continue;
        }
        $buf .= $line . "\n";
        if (rtrim($line) !== '' && str_ends_with(rtrim($line), ';')) {
            $out[] = $buf;
            $buf = '';
        }
    }
    if (trim($buf) !== '') $out[] = $buf;
    return $out;
}
