<?php
declare(strict_types=1);

namespace HumanAI\Modules\Admin;

use HumanAI\Core\Controller;
use HumanAI\Core\Database;
use HumanAI\Core\Request;

final class ModulesController extends Controller
{
    public function index(): string
    {
        $modules = Database::all('SELECT * FROM modules ORDER BY name');
        return $this->view('admin/modules', [
            'title'   => 'Admin · Modules',
            'modules' => $modules,
        ]);
    }

    public function store(): void
    {
        $code = $this->slug((string) Request::input('code', ''));
        $name = trim((string) Request::input('name', ''));
        $desc = trim((string) Request::input('description', ''));

        if ($code === '' || $name === '') {
            $this->flash('danger', 'Code and name are required.');
            $this->redirect('/admin/modules');
        }
        $dup = Database::one('SELECT id FROM modules WHERE code = ?', [$code]);
        if ($dup) {
            $this->flash('danger', 'Module code already exists.');
            $this->redirect('/admin/modules');
        }
        Database::insert(
            'INSERT INTO modules (code, name, description) VALUES (?,?,?)',
            [$code, $name, $desc]
        );
        $this->flash('success', 'Module created.');
        $this->redirect('/admin/modules');
    }

    public function toggle(string $id): void
    {
        Database::exec('UPDATE modules SET is_active = 1 - is_active WHERE id = ?', [(int) $id]);
        $this->flash('success', 'Module state toggled.');
        $this->redirect('/admin/modules');
    }

    public function update(string $id): void
    {
        $name = trim((string) Request::input('name', ''));
        $desc = trim((string) Request::input('description', ''));
        if ($name === '') {
            $this->flash('danger', 'Name is required.');
            $this->redirect('/admin/modules');
        }
        Database::exec('UPDATE modules SET name = ?, description = ? WHERE id = ?', [$name, $desc, (int) $id]);
        $this->flash('success', 'Module updated.');
        $this->redirect('/admin/modules');
    }

    public function delete(string $id): void
    {
        Database::exec('DELETE FROM modules WHERE id = ?', [(int) $id]);
        $this->flash('success', 'Module deleted (licenses cascade).');
        $this->redirect('/admin/modules');
    }

    private function slug(string $s): string
    {
        $s = strtolower(trim($s));
        $s = preg_replace('/[^a-z0-9]+/', '_', $s) ?? '';
        return trim($s, '_');
    }
}
