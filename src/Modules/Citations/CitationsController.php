<?php
declare(strict_types=1);

namespace HumanAI\Modules\Citations;

use HumanAI\Core\Auth;
use HumanAI\Core\Controller;
use HumanAI\Core\Database;
use HumanAI\Core\Request;
use HumanAI\Support\Citations\CrossRef;
use HumanAI\Support\Citations\OpenAlex;
use HumanAI\Support\Citations\SemanticScholar;

final class CitationsController extends Controller
{
    public function index(): string
    {
        $uid = (int) Auth::id();
        $saved = Database::all(
            'SELECT c.* FROM citations c
              LEFT JOIN documents d ON d.id = c.document_id
              WHERE d.user_id = ? OR c.document_id IS NULL
              ORDER BY c.created_at DESC LIMIT 100',
            [$uid]
        );
        $docs = Database::all('SELECT id, title FROM documents WHERE user_id = ? ORDER BY title', [$uid]);

        return $this->view('citations/index', [
            'title'   => 'Citations',
            'saved'   => $saved,
            'docs'    => $docs,
            'query'   => '',
            'source'  => 'crossref',
            'results' => [],
        ]);
    }

    public function search(): string
    {
        $uid   = (int) Auth::id();
        $query = trim((string) Request::input('q', ''));
        $src   = (string) Request::input('source', 'crossref');
        $results = [];
        $error = null;

        if ($query !== '') {
            try {
                $results = match ($src) {
                    'openalex'         => OpenAlex::search($query, 15),
                    'semantic_scholar' => SemanticScholar::search($query, 15),
                    default            => CrossRef::search($query, 15),
                };
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }

        $saved = Database::all(
            'SELECT c.* FROM citations c
              LEFT JOIN documents d ON d.id = c.document_id
              WHERE d.user_id = ? OR c.document_id IS NULL
              ORDER BY c.created_at DESC LIMIT 100',
            [$uid]
        );
        $docs = Database::all('SELECT id, title FROM documents WHERE user_id = ? ORDER BY title', [$uid]);

        return $this->view('citations/index', [
            'title'   => 'Citations · ' . $query,
            'query'   => $query,
            'source'  => $src,
            'results' => $results,
            'saved'   => $saved,
            'docs'    => $docs,
            'error'   => $error,
        ]);
    }

    public function save(): void
    {
        $data = json_decode((string) Request::input('payload', ''), true);
        $docId = (int) Request::input('document_id', 0) ?: null;
        if (!is_array($data) || empty($data['title'])) {
            $this->flash('danger', 'Nothing to save.');
            $this->redirect('/citations');
        }
        Database::insert(
            'INSERT INTO citations (document_id, doi, title, authors, year, venue, source_api, raw_json)
             VALUES (?,?,?,?,?,?,?,?)',
            [
                $docId,
                $data['doi']        ?? null,
                (string) $data['title'],
                $data['authors']    ?? null,
                $data['year']       ?? null,
                $data['venue']      ?? null,
                $data['source_api'] ?? 'crossref',
                is_string($data['raw_json'] ?? null) ? $data['raw_json'] : json_encode($data, JSON_UNESCAPED_UNICODE),
            ]
        );
        $this->flash('success', 'Citation saved.');
        $this->redirect('/citations');
    }

    public function delete(string $id): void
    {
        Database::exec('DELETE FROM citations WHERE id = ?', [(int) $id]);
        $this->flash('success', 'Citation removed.');
        $this->redirect('/citations');
    }
}
