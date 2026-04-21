<?php
declare(strict_types=1);

namespace HumanAI\Modules\Proposal;

use HumanAI\Core\Auth;
use HumanAI\Core\Controller;
use HumanAI\Core\Database;
use HumanAI\Core\Request;

final class ProposalController extends Controller
{
    public function index(): string
    {
        $uid = (int) Auth::id();
        $proposals = Database::all(
            'SELECT * FROM proposals WHERE user_id = ? ORDER BY created_at DESC',
            [$uid]
        );
        return $this->view('proposal/index', [
            'title'     => 'Proposals',
            'proposals' => $proposals,
        ]);
    }

    public function create(): string
    {
        return $this->view('proposal/edit', [
            'title'    => 'New proposal',
            'proposal' => null,
        ]);
    }

    public function edit(string $id): string
    {
        $uid = (int) Auth::id();
        $proposal = Database::one('SELECT * FROM proposals WHERE id = ? AND user_id = ?', [(int) $id, $uid]);
        if (!$proposal) {
            $this->flash('danger', 'Proposal not found.');
            $this->redirect('/proposals');
        }
        return $this->view('proposal/edit', [
            'title'    => 'Edit proposal',
            'proposal' => $proposal,
        ]);
    }

    public function store(): void
    {
        $uid = (int) Auth::id();
        $fields = $this->collect();
        if ($fields['title'] === '') {
            $this->flash('danger', 'Title is required.');
            $this->redirect('/proposals/create');
        }
        $id = Database::insert(
            'INSERT INTO proposals (user_id, title, problem_statement, objectives, methodology, scope, timeline, budget, content_md)
             VALUES (?,?,?,?,?,?,?,?,?)',
            array_merge([$uid], array_values($fields))
        );
        $this->flash('success', 'Proposal created.');
        $this->redirect('/proposals/' . $id);
    }

    public function update(string $id): void
    {
        $uid = (int) Auth::id();
        $fields = $this->collect();
        Database::exec(
            'UPDATE proposals SET title=?, problem_statement=?, objectives=?, methodology=?, scope=?, timeline=?, budget=?, content_md=?
              WHERE id = ? AND user_id = ?',
            array_merge(array_values($fields), [(int) $id, $uid])
        );
        $this->flash('success', 'Proposal updated.');
        $this->redirect('/proposals/' . (int) $id);
    }

    public function show(string $id): string
    {
        $uid = (int) Auth::id();
        $proposal = Database::one('SELECT * FROM proposals WHERE id = ? AND user_id = ?', [(int) $id, $uid]);
        if (!$proposal) {
            $this->flash('danger', 'Proposal not found.');
            $this->redirect('/proposals');
        }
        return $this->view('proposal/show', [
            'title'    => 'Proposal · ' . $proposal['title'],
            'proposal' => $proposal,
        ]);
    }

    public function delete(string $id): void
    {
        $uid = (int) Auth::id();
        Database::exec('DELETE FROM proposals WHERE id = ? AND user_id = ?', [(int) $id, $uid]);
        $this->flash('success', 'Proposal deleted.');
        $this->redirect('/proposals');
    }

    private function collect(): array
    {
        return [
            'title'              => trim((string) Request::input('title', '')),
            'problem_statement'  => trim((string) Request::input('problem_statement', '')),
            'objectives'         => trim((string) Request::input('objectives', '')),
            'methodology'        => trim((string) Request::input('methodology', '')),
            'scope'              => trim((string) Request::input('scope', '')),
            'timeline'           => trim((string) Request::input('timeline', '')),
            'budget'             => ((string) Request::input('budget', '')) === '' ? null : (float) Request::input('budget', 0),
            'content_md'         => trim((string) Request::input('content_md', '')),
        ];
    }
}
