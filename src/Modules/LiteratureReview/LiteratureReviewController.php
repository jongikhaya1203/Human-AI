<?php
declare(strict_types=1);

namespace HumanAI\Modules\LiteratureReview;

use HumanAI\Core\App;
use HumanAI\Core\Auth;
use HumanAI\Core\Controller;
use HumanAI\Core\Database;
use HumanAI\Core\Request;
use HumanAI\Support\Citations\CrossRef;
use HumanAI\Support\Citations\OpenAlex;
use HumanAI\Support\Citations\SemanticScholar;
use HumanAI\Support\LlmClient;

final class LiteratureReviewController extends Controller
{
    public function index(): string
    {
        $uid = (int) Auth::id();
        $reviews = Database::all(
            'SELECT id, topic, target_citation_count, status, created_at
               FROM literature_reviews WHERE user_id = ?
              ORDER BY created_at DESC LIMIT 50',
            [$uid]
        );
        return $this->view('literature_review/index', [
            'title'   => 'Literature Review',
            'reviews' => $reviews,
        ]);
    }

    public function generate(): void
    {
        $uid   = (int) Auth::id();
        $topic = trim((string) Request::input('topic', ''));
        $scope = trim((string) Request::input('scope', ''));
        $count = max(1, min(30, (int) Request::input('count', 15)));

        if ($topic === '') {
            $this->flash('danger', 'Please enter a topic.');
            $this->redirect('/literature-reviews');
        }

        $lrId = Database::insert(
            'INSERT INTO literature_reviews (user_id, topic, scope, target_citation_count, status)
             VALUES (?,?,?,?,"running")',
            [$uid, $topic, $scope, $count]
        );

        try {
            // 1) Fan out to the three citation APIs.
            $pool = [];
            try { foreach (CrossRef::search($topic, $count) as $c)        $pool[] = $c; } catch (\Throwable $e) {}
            try { foreach (OpenAlex::search($topic, $count) as $c)        $pool[] = $c; } catch (\Throwable $e) {}
            try { foreach (SemanticScholar::search($topic, $count) as $c) $pool[] = $c; } catch (\Throwable $e) {}

            if (!$pool) {
                throw new \RuntimeException('No citation sources responded. Check network/API keys.');
            }

            // 2) Deduplicate by DOI, then by normalised title.
            $unique = [];
            foreach ($pool as $c) {
                $key = $c->doi ? strtolower(trim($c->doi)) : self::normTitle($c->title);
                if ($key === '' || isset($unique[$key])) continue;
                $unique[$key] = $c;
            }
            $picked = array_slice(array_values($unique), 0, $count);

            // 3) Build a compact JSON context for the LLM.
            $ctx = [];
            foreach ($picked as $i => $c) {
                $ctx[] = [
                    'ref'     => '[' . ($i + 1) . ']',
                    'title'   => $c->title,
                    'authors' => $c->authors,
                    'year'    => $c->year,
                    'venue'   => $c->venue,
                    'doi'     => $c->doi,
                    'inline'  => $c->inline(),
                ];
            }

            $system = <<<PROMPT
You are an academic research assistant. Write a coherent literature review on the given TOPIC
using ONLY the sources provided in JSON. Rules:
- Cite sources inline using the provided "inline" value, e.g. (Smith, 2021). Do not invent sources.
- Organise by themes, not by listing sources one after another.
- Include a short introduction and a concluding synthesis identifying gaps.
- Target ~{$count} distinct in-text citations across the review; each source should be cited at least once.
- Respect any user scope notes.
- Return Markdown with sections (## Introduction, ## Theme 1, ..., ## Gaps, ## Conclusion).
PROMPT;

            $user = "TOPIC: {$topic}\nSCOPE: " . ($scope !== '' ? $scope : '(none)')
                  . "\n\nSOURCES (JSON):\n"
                  . json_encode($ctx, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

            $model = (string) App::config('llm.model', 'gpt-4o-mini');
            $content = LlmClient::complete($system, $user, ['model' => $model, 'temperature' => 0.5]);

            $citationsJson = json_encode(array_map(fn ($c) => $c->toRow(), $picked), JSON_UNESCAPED_UNICODE);
            Database::exec(
                'UPDATE literature_reviews
                    SET status="done", model=?, content_md=?, citations_json=?
                  WHERE id=?',
                [$model, $content, $citationsJson, $lrId]
            );
            $this->flash('success', 'Review generated with ' . count($picked) . ' citations.');
        } catch (\Throwable $e) {
            Database::exec(
                'UPDATE literature_reviews SET status="failed", error=? WHERE id=?',
                [$e->getMessage(), $lrId]
            );
            $this->flash('danger', 'Generation failed: ' . $e->getMessage());
        }
        $this->redirect('/literature-reviews/' . $lrId);
    }

    public function show(string $id): string
    {
        $uid = (int) Auth::id();
        $r = Database::one('SELECT * FROM literature_reviews WHERE id = ? AND user_id = ?', [(int) $id, $uid]);
        if (!$r) {
            $this->flash('danger', 'Review not found.');
            $this->redirect('/literature-reviews');
        }
        $citations = json_decode($r['citations_json'] ?? '[]', true) ?: [];
        return $this->view('literature_review/show', [
            'title'     => 'Literature Review · ' . $r['topic'],
            'review'    => $r,
            'citations' => $citations,
        ]);
    }

    public function delete(string $id): void
    {
        $uid = (int) Auth::id();
        Database::exec('DELETE FROM literature_reviews WHERE id = ? AND user_id = ?', [(int) $id, $uid]);
        $this->flash('success', 'Review deleted.');
        $this->redirect('/literature-reviews');
    }

    private static function normTitle(string $t): string
    {
        $t = strtolower($t);
        $t = preg_replace('/[^a-z0-9]+/', ' ', $t) ?? '';
        return trim($t);
    }
}
