<?php
declare(strict_types=1);

namespace HumanAI\Modules\Admin;

use HumanAI\Core\Controller;
use HumanAI\Core\Database;
use HumanAI\Core\Request;

final class UsersController extends Controller
{
    public function index(): string
    {
        $users = Database::all(
            'SELECT u.*, t.name AS tenant_name,
                    (SELECT COUNT(*) FROM licenses l WHERE l.user_id = u.id AND l.status = "active") AS active_licenses
               FROM users u
          LEFT JOIN tenants t ON t.id = u.tenant_id
           ORDER BY u.created_at DESC'
        );
        return $this->view('admin/users', [
            'title' => 'Admin · Users',
            'users' => $users,
        ]);
    }

    public function show(string $id): string
    {
        $user = Database::one('SELECT * FROM users WHERE id = ?', [(int) $id]);
        if (!$user) {
            $this->flash('danger', 'User not found.');
            $this->redirect('/admin/users');
        }

        // Build a per-module matrix: one row per module with current user-scoped license (if any).
        $rows = Database::all(
            'SELECT m.id AS module_id, m.code, m.name, m.is_active,
                    l.id AS license_id, l.status, l.expires_at
               FROM modules m
          LEFT JOIN licenses l ON l.module_id = m.id AND l.user_id = ?
              ORDER BY m.name',
            [(int) $id]
        );

        return $this->view('admin/user_show', [
            'title' => 'Admin · User ' . $user['email'],
            'user'  => $user,
            'rows'  => $rows,
        ]);
    }

    public function toggleActive(string $id): void
    {
        Database::exec('UPDATE users SET is_active = 1 - is_active WHERE id = ?', [(int) $id]);
        $this->flash('success', 'User state toggled.');
        $this->redirect('/admin/users/' . (int) $id);
    }

    public function setLicenses(string $id): void
    {
        $userId = (int) $id;
        $enabled = (array) Request::input('modules', []);
        $enabled = array_map('intval', $enabled);

        // Fetch existing user-scoped licenses
        $existing = Database::all('SELECT id, module_id FROM licenses WHERE user_id = ?', [$userId]);
        $existingByModule = [];
        foreach ($existing as $row) {
            $existingByModule[(int) $row['module_id']] = (int) $row['id'];
        }

        $allModules = Database::all('SELECT id FROM modules');
        foreach ($allModules as $m) {
            $mid = (int) $m['id'];
            $want = in_array($mid, $enabled, true);
            $have = isset($existingByModule[$mid]);

            if ($want && !$have) {
                Database::insert(
                    'INSERT INTO licenses (user_id, module_id, status) VALUES (?, ?, "active")',
                    [$userId, $mid]
                );
            } elseif (!$want && $have) {
                Database::exec('DELETE FROM licenses WHERE id = ?', [$existingByModule[$mid]]);
            } elseif ($want && $have) {
                Database::exec(
                    'UPDATE licenses SET status = "active" WHERE id = ?',
                    [$existingByModule[$mid]]
                );
            }
        }

        $this->flash('success', 'Module licenses updated for user.');
        $this->redirect('/admin/users/' . $userId);
    }
}
