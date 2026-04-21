<?php
declare(strict_types=1);

namespace HumanAI\Modules\Admin;

use HumanAI\Core\Controller;
use HumanAI\Core\Database;

final class DashboardController extends Controller
{
    public function index(): string
    {
        $stats = [
            'users'    => (int) (Database::one('SELECT COUNT(*) c FROM users')['c']  ?? 0),
            'modules'  => (int) (Database::one('SELECT COUNT(*) c FROM modules WHERE is_active = 1')['c'] ?? 0),
            'licenses' => (int) (Database::one("SELECT COUNT(*) c FROM licenses WHERE status = 'active'")['c'] ?? 0),
            'tenants'  => (int) (Database::one('SELECT COUNT(*) c FROM tenants')['c'] ?? 0),
        ];
        $recent = Database::all(
            'SELECT u.name, u.email, u.role, u.created_at
               FROM users u ORDER BY u.created_at DESC LIMIT 8'
        );
        return $this->view('admin/dashboard', [
            'title'  => 'Admin · Dashboard',
            'stats'  => $stats,
            'recent' => $recent,
        ]);
    }
}
