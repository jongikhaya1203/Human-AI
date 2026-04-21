<?php
declare(strict_types=1);

namespace HumanAI\Modules\Template;

use HumanAI\Core\App;
use HumanAI\Core\Auth;
use HumanAI\Core\Controller;
use HumanAI\Core\Database;
use HumanAI\Core\Request;
use HumanAI\Support\DocxParser;

final class TemplateController extends Controller
{
    public function index(): string
    {
        $uid = (int) Auth::id();
        $docs = Database::all(
            'SELECT * FROM documents WHERE user_id = ? ORDER BY created_at DESC',
            [$uid]
        );
        return $this->view('template/index', [
            'title' => 'Templates',
            'docs'  => $docs,
        ]);
    }

    public function upload(): void
    {
        $uid = (int) Auth::id();
        $file = Request::file('docx');
        $title = trim((string) Request::input('title', '')) ?: 'Untitled template';

        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->flash('danger', 'Please choose a .docx file to upload.');
            $this->redirect('/templates');
        }
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'docx') {
            $this->flash('danger', 'Only .docx files are accepted.');
            $this->redirect('/templates');
        }
        if (($file['size'] ?? 0) > 10 * 1024 * 1024) {
            $this->flash('danger', 'File too large (10 MB limit).');
            $this->redirect('/templates');
        }

        $dir = App::basePath('storage/uploads/templates');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $safe = bin2hex(random_bytes(8)) . '.docx';
        $dest = $dir . '/' . $safe;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            $this->flash('danger', 'Failed to store uploaded file.');
            $this->redirect('/templates');
        }

        try {
            $structure = DocxParser::parse($dest);
        } catch (\Throwable $e) {
            @unlink($dest);
            $this->flash('danger', 'Parse failed: ' . $e->getMessage());
            $this->redirect('/templates');
        }

        Database::insert(
            'INSERT INTO documents (user_id, title, original_filename, storage_path, mime_type, parsed_structure)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                $uid,
                $title,
                (string) $file['name'],
                'storage/uploads/templates/' . $safe,
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                json_encode($structure, JSON_UNESCAPED_UNICODE),
            ]
        );
        $this->flash('success', 'Template parsed. ' . count(DocxParser::headings($structure)) . ' heading(s) detected.');
        $this->redirect('/templates');
    }

    public function show(string $id): string
    {
        $uid = (int) Auth::id();
        $doc = Database::one('SELECT * FROM documents WHERE id = ? AND user_id = ?', [(int) $id, $uid]);
        if (!$doc) {
            $this->flash('danger', 'Template not found.');
            $this->redirect('/templates');
        }
        $structure = json_decode($doc['parsed_structure'] ?? 'null', true) ?: ['paragraphs' => []];
        return $this->view('template/show', [
            'title'     => 'Template · ' . $doc['title'],
            'doc'       => $doc,
            'structure' => $structure,
            'headings'  => DocxParser::headings($structure),
        ]);
    }

    public function delete(string $id): void
    {
        $uid = (int) Auth::id();
        $doc = Database::one('SELECT * FROM documents WHERE id = ? AND user_id = ?', [(int) $id, $uid]);
        if ($doc) {
            if (!empty($doc['storage_path'])) {
                @unlink(App::basePath($doc['storage_path']));
            }
            Database::exec('DELETE FROM documents WHERE id = ?', [(int) $id]);
        }
        $this->flash('success', 'Template deleted.');
        $this->redirect('/templates');
    }
}
