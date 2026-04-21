<?php
declare(strict_types=1);

/**
 * CLI installer: creates/updates the admin user and grants all module licenses.
 *
 * Usage:   php bin/install.php [email] [password] [name]
 * Default: php bin/install.php admin@example.com Admin@123 "Administrator"
 */

use HumanAI\Core\App;
use HumanAI\Core\Autoloader;
use HumanAI\Core\Database;

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Run this from the command line.\n");
    exit(1);
}

$base = dirname(__DIR__);
if (is_file($base . '/vendor/autoload.php')) {
    require $base . '/vendor/autoload.php';
} else {
    require $base . '/src/Core/Autoloader.php';
    Autoloader::register($base);
}
App::boot($base);

$email = $argv[1] ?? 'admin@example.com';
$pass  = $argv[2] ?? 'Admin@123';
$name  = $argv[3] ?? 'Administrator';

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Invalid email: {$email}\n");
    exit(1);
}
if (strlen($pass) < 8) {
    fwrite(STDERR, "Password must be at least 8 characters.\n");
    exit(1);
}

$hash = password_hash($pass, PASSWORD_BCRYPT);

// Ensure default tenant exists (id=1 from schema.sql)
$t = Database::one('SELECT id FROM tenants ORDER BY id LIMIT 1');
if (!$t) {
    $tenantId = Database::insert('INSERT INTO tenants (name) VALUES (?)', ['Default']);
} else {
    $tenantId = (int) $t['id'];
}

$existing = Database::one('SELECT id FROM users WHERE email = ?', [$email]);
if ($existing) {
    $userId = (int) $existing['id'];
    Database::exec(
        'UPDATE users SET name = ?, password_hash = ?, role = "admin", is_active = 1, tenant_id = ? WHERE id = ?',
        [$name, $hash, $tenantId, $userId]
    );
    echo "Updated existing user #{$userId} ({$email}) and set role=admin.\n";
} else {
    $userId = Database::insert(
        'INSERT INTO users (tenant_id, name, email, password_hash, role) VALUES (?, ?, ?, ?, "admin")',
        [$tenantId, $name, $email, $hash]
    );
    echo "Created admin user #{$userId} ({$email}).\n";
}

// Grant all active modules as licenses for this user (idempotent)
$modules = Database::all('SELECT id FROM modules WHERE is_active = 1');
$granted = 0;
foreach ($modules as $m) {
    $mid = (int) $m['id'];
    $exists = Database::one('SELECT id FROM licenses WHERE user_id = ? AND module_id = ?', [$userId, $mid]);
    if ($exists) {
        Database::exec('UPDATE licenses SET status = "active", expires_at = NULL WHERE id = ?', [(int) $exists['id']]);
    } else {
        Database::insert(
            'INSERT INTO licenses (user_id, module_id, status) VALUES (?, ?, "active")',
            [$userId, $mid]
        );
        $granted++;
    }
}
echo "Granted {$granted} new licenses (existing active licenses refreshed).\n";
echo "\nDone. Sign in with:\n  email:    {$email}\n  password: {$pass}\nChange the password after first login.\n";
