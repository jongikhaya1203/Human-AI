<?php
declare(strict_types=1);

namespace HumanAI\Modules\Humanize;

use HumanAI\Core\App;
use HumanAI\Core\Auth;
use HumanAI\Core\Controller;
use HumanAI\Core\Database;
use HumanAI\Core\Request;
use HumanAI\Support\LlmClient;

class HumanizeController extends Controller
{
    public function __construct(private string $mode = 'humanize') {}

    public function index(): string
    {
        $uid = (int) Auth::id();
        $jobs = Database::all(
            'SELECT * FROM humanize_jobs WHERE user_id = ? AND mode = ? ORDER BY created_at DESC LIMIT 50',
            [$uid, $this->mode]
        );
        $docs = Database::all('SELECT id, title FROM documents WHERE user_id = ? ORDER BY title', [$uid]);
        return $this->view('humanize/index', [
            'title' => ucfirst($this->mode),
            'mode'  => $this->mode,
            'jobs'  => $jobs,
            'docs'  => $docs,
        ]);
    }

    public function run(): void
    {
        $uid = (int) Auth::id();
        $text = trim((string) Request::input('source_text', ''));
        $tone = trim((string) Request::input('tone', 'scholarly'));
        $cpp  = max(0, min(5, (int) Request::input('citations_per_paragraph', 0)));
        $docId = (int) Request::input('document_id', 0) ?: null;

        if ($text === '') {
            $this->flash('danger', 'Please paste some text to process.');
            $this->redirect('/' . $this->mode);
        }
        if (mb_strlen($text) > 25000) {
            $this->flash('danger', 'Text too long (25k char limit).');
            $this->redirect('/' . $this->mode);
        }

        $jobId = Database::insert(
            'INSERT INTO humanize_jobs (user_id, document_id, mode, source_text, tone, citations_per_paragraph, status)
             VALUES (?, ?, ?, ?, ?, ?, "running")',
            [$uid, $docId, $this->mode, $text, $tone, $cpp]
        );

        try {
            $system = $this->systemPrompt($this->mode, $tone, $cpp);
            $model  = (string) App::config('llm.model', 'gpt-4o-mini');
            $result = LlmClient::complete($system, $text, ['model' => $model, 'temperature' => $this->mode === 'humanize' ? 0.8 : 0.3]);
            Database::exec(
                'UPDATE humanize_jobs SET result_text = ?, model = ?, status = "done" WHERE id = ?',
                [$result, $model, $jobId]
            );
            $this->flash('success', ucfirst($this->mode) . ' complete.');
        } catch (\Throwable $e) {
            Database::exec(
                'UPDATE humanize_jobs SET status = "failed", error = ? WHERE id = ?',
                [$e->getMessage(), $jobId]
            );
            $this->flash('danger', 'Run failed: ' . $e->getMessage());
        }
        $this->redirect('/' . $this->mode . '/' . $jobId);
    }

    public function show(string $id): string
    {
        $uid = (int) Auth::id();
        $job = Database::one('SELECT * FROM humanize_jobs WHERE id = ? AND user_id = ?', [(int) $id, $uid]);
        if (!$job) {
            $this->flash('danger', 'Job not found.');
            $this->redirect('/' . $this->mode);
        }
        return $this->view('humanize/show', [
            'title' => ucfirst($job['mode']) . ' · #' . $job['id'],
            'job'   => $job,
            'mode'  => $job['mode'],
        ]);
    }

    private function systemPrompt(string $mode, string $tone, int $cpp): string
    {
        if ($mode === 'dehumanize') {
            return <<<PROMPT
You are an academic editor. Rewrite the USER text in a precise, formal, ChatGPT-like academic style
(tone: {$tone}). Use clear topic sentences, passive/active balance typical of academic prose, and
consistent terminology. You MUST preserve the document's structural format exactly:
- Keep every heading on its own line, in the same order.
- Do NOT merge, split, reorder, or remove paragraphs.
- Do NOT add new headings or bullet lists that weren't present.
- If the input uses Markdown-like headings (lines starting with # or all-caps short lines), keep them verbatim.
Return only the rewritten text, without commentary.
PROMPT;
        }

        $citeLine = $cpp > 0
            ? "Add approximately {$cpp} in-text citation placeholder(s) per paragraph using the format "
              . "(Author, Year) — these will be replaced later. Do not invent real authors; use "
              . "(Author1, 2023), (Author2, 2022) style placeholders."
            : "Do not insert any citations.";

        return <<<PROMPT
You are a senior academic editor. Rewrite the USER text so it reads like it was written by a thoughtful
human researcher (tone: {$tone}). Vary sentence length and structure, avoid formulaic "firstly/in conclusion"
scaffolding, and remove mechanical phrases. Preserve the meaning and every factual claim. Do NOT remove or
rename existing headings; keep them on their own lines in the same order.
{$citeLine}
Return only the rewritten text, without commentary.
PROMPT;
    }
}
