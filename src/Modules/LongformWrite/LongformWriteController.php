<?php
declare(strict_types=1);

namespace HumanAI\Modules\LongformWrite;

use HumanAI\Core\App;
use HumanAI\Core\Auth;
use HumanAI\Core\Controller;
use HumanAI\Core\Database;
use HumanAI\Core\Request;
use HumanAI\Support\LlmClient;

/**
 * Long-form writing is done section-by-section. Each heading in the outline becomes a
 * row in manuscript_sections. Generation can be incremental (one section per request)
 * so the total length is limited only by storage, not by LLM context windows.
 */
final class LongformWriteController extends Controller
{
    private const MAX_WORDS_HARD_CEILING = 300_000;

    public function index(): string
    {
        $uid = (int) Auth::id();
        $mss = Database::all(
            'SELECT m.*,
                    (SELECT COUNT(*) FROM manuscript_sections s WHERE s.manuscript_id = m.id) AS total_sections,
                    (SELECT COUNT(*) FROM manuscript_sections s WHERE s.manuscript_id = m.id AND s.status = "done") AS done_sections,
                    (SELECT COALESCE(SUM(word_count),0) FROM manuscript_sections s WHERE s.manuscript_id = m.id) AS words
               FROM manuscripts m
              WHERE m.user_id = ?
              ORDER BY m.created_at DESC',
            [$uid]
        );
        return $this->view('longform_write/index', [
            'title' => 'Long-form Writer',
            'mss'   => $mss,
            'max'   => self::MAX_WORDS_HARD_CEILING,
        ]);
    }

    public function create(): string
    {
        return $this->view('longform_write/edit', [
            'title'      => 'New manuscript',
            'manuscript' => null,
            'max'        => self::MAX_WORDS_HARD_CEILING,
        ]);
    }

    public function store(): void
    {
        $uid = (int) Auth::id();
        $title  = trim((string) Request::input('title', ''));
        $target = (int) Request::input('target_word_count', 5000);
        $tone   = trim((string) Request::input('tone', 'scholarly'));
        $cpp    = max(0, min(5, (int) Request::input('citations_per_paragraph', 0)));
        $outlineRaw = trim((string) Request::input('outline', ''));

        if ($title === '' || $outlineRaw === '') {
            $this->flash('danger', 'Title and outline are required.');
            $this->redirect('/manuscripts/create');
        }
        $target = max(500, min(self::MAX_WORDS_HARD_CEILING, $target));

        $outline = $this->parseOutline($outlineRaw);
        if (!$outline) {
            $this->flash('danger', 'Could not parse outline. Use lines like "# Intro", "## Background", etc.');
            $this->redirect('/manuscripts/create');
        }

        $msId = Database::insert(
            'INSERT INTO manuscripts (user_id, title, target_word_count, tone, citations_per_paragraph, outline_json, status)
             VALUES (?,?,?,?,?,?, "draft")',
            [$uid, $title, $target, $tone, $cpp, json_encode($outline, JSON_UNESCAPED_UNICODE)]
        );
        foreach ($outline as $i => $row) {
            Database::insert(
                'INSERT INTO manuscript_sections (manuscript_id, position, heading, level, note, status)
                 VALUES (?,?,?,?,?, "pending")',
                [$msId, $i + 1, $row['heading'], $row['level'], $row['note'] ?? null]
            );
        }

        $this->flash('success', 'Manuscript created with ' . count($outline) . ' sections. Generate them below.');
        $this->redirect('/manuscripts/' . $msId);
    }

    public function show(string $id): string
    {
        $uid = (int) Auth::id();
        $m = Database::one('SELECT * FROM manuscripts WHERE id = ? AND user_id = ?', [(int) $id, $uid]);
        if (!$m) {
            $this->flash('danger', 'Manuscript not found.');
            $this->redirect('/manuscripts');
        }
        $sections = Database::all(
            'SELECT * FROM manuscript_sections WHERE manuscript_id = ? ORDER BY position ASC',
            [(int) $id]
        );
        $words = array_sum(array_map(fn ($s) => (int) $s['word_count'], $sections));
        return $this->view('longform_write/show', [
            'title'      => 'Manuscript · ' . $m['title'],
            'manuscript' => $m,
            'sections'   => $sections,
            'words'      => $words,
            'max'        => self::MAX_WORDS_HARD_CEILING,
        ]);
    }

    public function generateSection(string $id, string $sectionId): void
    {
        $uid = (int) Auth::id();
        $m = Database::one('SELECT * FROM manuscripts WHERE id = ? AND user_id = ?', [(int) $id, $uid]);
        if (!$m) {
            $this->flash('danger', 'Manuscript not found.');
            $this->redirect('/manuscripts');
        }
        $sec = Database::one('SELECT * FROM manuscript_sections WHERE id = ? AND manuscript_id = ?', [(int) $sectionId, (int) $id]);
        if (!$sec) {
            $this->flash('danger', 'Section not found.');
            $this->redirect('/manuscripts/' . $id);
        }

        // Gather prior section summaries as continuity context (title only to stay small).
        $priors = Database::all(
            'SELECT heading FROM manuscript_sections WHERE manuscript_id = ? AND position < ? ORDER BY position',
            [(int) $id, (int) $sec['position']]
        );
        $priorHeadings = array_map(fn ($r) => $r['heading'], $priors);

        $targetSectionWords = $this->targetWordsFor($m, $sec);

        Database::exec('UPDATE manuscript_sections SET status = "running", error = NULL WHERE id = ?', [(int) $sec['id']]);

        try {
            $cpp = (int) $m['citations_per_paragraph'];
            $citeLine = $cpp > 0
                ? "Add roughly {$cpp} placeholder inline citations per paragraph in the form (Author, Year). Do not invent real author names; use (Author1, 2023)-style placeholders that will be replaced later."
                : "Do not add inline citations.";

            $system = <<<PROMPT
You are writing one section of a longer manuscript titled "{$m['title']}" in a {$m['tone']} tone.
You MUST:
- Only write the requested section; do not include other sections.
- Start the output with the heading formatted for its level (e.g. level 1 = "# Heading", level 2 = "## Heading").
- Produce approximately {$targetSectionWords} words for this section.
- Write as a thoughtful human researcher: vary sentence length, avoid formulaic scaffolding.
{$citeLine}
Return only Markdown for this section. No preamble, no wrapping commentary.
PROMPT;

            $priorList = $priorHeadings ? "Previously written sections (for continuity, do not rewrite them):\n- " . implode("\n- ", $priorHeadings) : "This is the first section.";
            $user = <<<USER
{$priorList}

Now write section #{$sec['position']} — Level {$sec['level']} heading: "{$sec['heading']}".
Section note: {$sec['note']}
USER;

            $model = (string) App::config('llm.model', 'gpt-4o-mini');
            $content = LlmClient::complete($system, $user, ['model' => $model, 'temperature' => 0.7]);
            $wc = str_word_count(strip_tags($content));
            Database::exec(
                'UPDATE manuscript_sections SET content_md = ?, word_count = ?, status = "done" WHERE id = ?',
                [$content, $wc, (int) $sec['id']]
            );
            Database::exec('UPDATE manuscripts SET model = ?, status = "generating" WHERE id = ?', [$model, (int) $id]);

            // Mark manuscript as done if all sections done
            $pending = (int) (Database::one(
                'SELECT COUNT(*) c FROM manuscript_sections WHERE manuscript_id = ? AND status != "done"',
                [(int) $id]
            )['c'] ?? 0);
            if ($pending === 0) {
                Database::exec('UPDATE manuscripts SET status = "done" WHERE id = ?', [(int) $id]);
            }
            $this->flash('success', "Section #{$sec['position']} written ({$wc} words).");
        } catch (\Throwable $e) {
            Database::exec(
                'UPDATE manuscript_sections SET status = "failed", error = ? WHERE id = ?',
                [$e->getMessage(), (int) $sec['id']]
            );
            $this->flash('danger', 'Section failed: ' . $e->getMessage());
        }
        $this->redirect('/manuscripts/' . $id);
    }

    public function delete(string $id): void
    {
        $uid = (int) Auth::id();
        Database::exec('DELETE FROM manuscripts WHERE id = ? AND user_id = ?', [(int) $id, $uid]);
        $this->flash('success', 'Manuscript deleted.');
        $this->redirect('/manuscripts');
    }

    /**
     * Parse a markdown-style outline:
     *   # Heading 1 -- optional note
     *   ## Heading 2
     *   ### Heading 3
     */
    private function parseOutline(string $text): array
    {
        $out = [];
        foreach (preg_split('/\r?\n/', $text) ?: [] as $line) {
            $line = rtrim($line);
            if ($line === '') continue;
            if (!preg_match('/^(#{1,6})\s+(.+)$/', $line, $m)) {
                continue;
            }
            $level = strlen($m[1]);
            $rest  = trim($m[2]);
            $note  = null;
            if (str_contains($rest, ' -- ')) {
                [$rest, $note] = array_map('trim', explode(' -- ', $rest, 2));
            }
            $out[] = ['level' => $level, 'heading' => $rest, 'note' => $note];
        }
        return $out;
    }

    private function targetWordsFor(array $m, array $sec): int
    {
        $totalTarget = (int) $m['target_word_count'];
        $totalSections = (int) (Database::one(
            'SELECT COUNT(*) c FROM manuscript_sections WHERE manuscript_id = ?',
            [(int) $m['id']]
        )['c'] ?? 1);
        $totalSections = max(1, $totalSections);
        $avg = (int) round($totalTarget / $totalSections);
        // Deeper headings get slightly fewer words than top-level ones.
        $levelScale = [0 => 1.3, 1 => 1.0, 2 => 0.9, 3 => 0.75, 4 => 0.6, 5 => 0.5, 6 => 0.4];
        $scale = $levelScale[(int) $sec['level']] ?? 0.8;
        return max(150, (int) round($avg * $scale));
    }
}
