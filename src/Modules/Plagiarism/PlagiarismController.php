<?php
declare(strict_types=1);

namespace HumanAI\Modules\Plagiarism;

use HumanAI\Core\Auth;
use HumanAI\Core\Controller;
use HumanAI\Core\Database;
use HumanAI\Core\Request;
use HumanAI\Support\Plagiarism\PlagiarismFactory;

final class PlagiarismController extends Controller
{
    public function index(): string
    {
        $uid = (int) Auth::id();
        $reports = Database::all(
            'SELECT p.*, d.title AS doc_title
               FROM plagiarism_reports p
          LEFT JOIN documents d ON d.id = p.document_id
              WHERE p.user_id = ?
           ORDER BY p.created_at DESC',
            [$uid]
        );
        $docs = Database::all('SELECT id, title FROM documents WHERE user_id = ? ORDER BY title', [$uid]);
        return $this->view('plagiarism/index', [
            'title'    => 'Plagiarism',
            'reports'  => $reports,
            'docs'     => $docs,
        ]);
    }

    public function submit(): void
    {
        $uid = (int) Auth::id();
        $docId = (int) Request::input('document_id', 0) ?: null;
        $title = trim((string) Request::input('title', '')) ?: 'Submission';
        $text  = trim((string) Request::input('text', ''));
        $provider = (string) Request::input('provider', '');

        if ($text === '' && $docId === null) {
            $this->flash('danger', 'Paste text or choose a document.');
            $this->redirect('/plagiarism');
        }
        if ($docId !== null && $text === '') {
            $doc = Database::one('SELECT * FROM documents WHERE id = ? AND user_id = ?', [$docId, $uid]);
            if ($doc) {
                $structure = json_decode($doc['parsed_structure'] ?? 'null', true) ?: ['paragraphs' => []];
                $parts = [];
                foreach ($structure['paragraphs'] ?? [] as $p) {
                    $parts[] = $p['text'];
                }
                $text = implode("\n\n", array_filter($parts));
                $title = $title ?: $doc['title'];
            }
        }

        try {
            $adapter = PlagiarismFactory::make($provider !== '' ? $provider : null);
            $result = $adapter->submit($title, $text);
            Database::insert(
                'INSERT INTO plagiarism_reports (document_id, user_id, provider, external_id, similarity_score, report_url, raw_json, status)
                 VALUES (?,?,?,?,?,?,?,?)',
                [
                    $docId, $uid, $adapter->name(),
                    $result['external_id'],
                    $result['similarity_score'],
                    $result['report_url'],
                    json_encode($result['raw'], JSON_UNESCAPED_UNICODE),
                    $result['status'],
                ]
            );
            $this->flash('success', 'Submitted to ' . $adapter->name() . '. Check the provider dashboard for the final report.');
        } catch (\Throwable $e) {
            Database::insert(
                'INSERT INTO plagiarism_reports (document_id, user_id, provider, status, raw_json)
                 VALUES (?,?,?,?,?)',
                [$docId, $uid, $provider ?: 'unknown', 'failed', json_encode(['error' => $e->getMessage()])]
            );
            $this->flash('danger', 'Submission failed: ' . $e->getMessage());
        }
        $this->redirect('/plagiarism');
    }
}
