<?php
declare(strict_types=1);

namespace HumanAI\Modules\Admin;

use HumanAI\Core\Controller;
use HumanAI\Core\Database;
use HumanAI\Core\Request;

final class LicensesController extends Controller
{
    public function index(): string
    {
        $licenses = Database::all(
            "SELECT l.*, m.code AS module_code, m.name AS module_name,
                    u.email AS user_email, t.name AS tenant_name
               FROM licenses l
               JOIN modules m ON m.id = l.module_id
          LEFT JOIN users   u ON u.id = l.user_id
          LEFT JOIN tenants t ON t.id = l.tenant_id
           ORDER BY l.created_at DESC"
        );
        $modules = Database::all('SELECT id, code, name FROM modules WHERE is_active = 1 ORDER BY name');
        $users   = Database::all('SELECT id, email FROM users ORDER BY email');
        $tenants = Database::all('SELECT id, name FROM tenants ORDER BY name');

        return $this->view('admin/licenses', [
            'title'    => 'Admin · Licenses',
            'licenses' => $licenses,
            'modules'  => $modules,
            'users'    => $users,
            'tenants'  => $tenants,
        ]);
    }

    public function store(): void
    {
        $moduleId = (int) Request::input('module_id', 0);
        $userId   = (int) Request::input('user_id', 0);
        $tenantId = (int) Request::input('tenant_id', 0);
        $status   = (string) Request::input('status', 'active');
        $expires  = (string) Request::input('expires_at', '');

        if ($moduleId <= 0 || ($userId <= 0 && $tenantId <= 0)) {
            $this->flash('danger', 'Choose a module and a user OR a tenant.');
            $this->redirect('/admin/licenses');
        }
        if (!in_array($status, ['active', 'suspended', 'expired'], true)) {
            $status = 'active';
        }
        Database::insert(
            'INSERT INTO licenses (user_id, tenant_id, module_id, status, expires_at)
             VALUES (?, ?, ?, ?, ?)',
            [
                $userId   ?: null,
                $tenantId ?: null,
                $moduleId,
                $status,
                $expires !== '' ? $expires : null,
            ]
        );
        $this->flash('success', 'License created.');
        $this->redirect('/admin/licenses');
    }

    public function update(string $id): void
    {
        $status  = (string) Request::input('status', 'active');
        $expires = (string) Request::input('expires_at', '');
        if (!in_array($status, ['active', 'suspended', 'expired'], true)) {
            $status = 'active';
        }
        Database::exec(
            'UPDATE licenses SET status = ?, expires_at = ? WHERE id = ?',
            [$status, $expires !== '' ? $expires : null, (int) $id]
        );
        $this->flash('success', 'License updated.');
        $this->redirect('/admin/licenses');
    }

    public function delete(string $id): void
    {
        Database::exec('DELETE FROM licenses WHERE id = ?', [(int) $id]);
        $this->flash('success', 'License removed.');
        $this->redirect('/admin/licenses');
    }
}
