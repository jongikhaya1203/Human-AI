<?php
declare(strict_types=1);

/**
 * Benchmark harness for the Humanize / Dehumanize pipeline.
 *
 * Usage:
 *   php bin/benchmark.php                      # runs the built-in corpus against default LLM, writes CSV
 *   php bin/benchmark.php --mode=humanize --n=5
 *   php bin/benchmark.php --corpus=path/to/file.txt   # one doc per file (delimiter: "=====")
 *   php bin/benchmark.php --out=storage/logs/bench-20260421.csv
 *
 * What it measures (per run):
 *   input_chars, output_chars, duration_ms, tokens_approx, words_in, words_out,
 *   burstiness_in, burstiness_out, avg_sentence_len_in, avg_sentence_len_out,
 *   repeated_trigram_rate_in, repeated_trigram_rate_out
 *
 * Burstiness + trigram repetition are rough proxies for "AI-looking vs human-looking" text.
 * They're directional — not ground truth. Treat them as relative signals across runs.
 *
 * The harness can also drive Writeless/Clever AI manually: set --mode=none to just output the
 * metrics of pasted inputs (one before, one after) so you can A/B against competitor outputs
 * that you paste into a file.
 */

use HumanAI\Core\App;
use HumanAI\Core\Autoloader;
use HumanAI\Support\LlmClient;

if (PHP_SAPI !== 'cli') { fwrite(STDERR, "CLI only\n"); exit(1); }

$base = dirname(__DIR__);
if (is_file($base . '/vendor/autoload.php')) {
    require $base . '/vendor/autoload.php';
} else {
    require $base . '/src/Core/Autoloader.php';
    Autoloader::register($base);
}
App::boot($base);

$opts = parseOpts($argv);
$mode    = $opts['mode']    ?? 'humanize';           // humanize | dehumanize | none
$n       = (int) ($opts['n'] ?? 0);                  // limit docs
$corpus  = $opts['corpus']  ?? null;
$outPath = $opts['out']     ?? ($base . '/storage/logs/benchmark_' . date('Ymd_His') . '.csv');
$model   = $opts['model']   ?? (string) App::config('llm.model', 'gpt-4o-mini');

$docs = $corpus ? loadCorpusFile($corpus) : builtinCorpus();
if ($n > 0) $docs = array_slice($docs, 0, $n);

$rows = [];
foreach ($docs as $i => $doc) {
    $row = [
        'idx'   => $i + 1,
        'model' => $model,
        'mode'  => $mode,
        'input_chars'  => mb_strlen($doc),
        'words_in'     => str_word_count($doc),
    ];

    $m = metrics($doc);
    $row['burstiness_in']            = $m['burstiness'];
    $row['avg_sentence_len_in']      = $m['avg_sent'];
    $row['repeated_trigram_rate_in'] = $m['trigram_rate'];

    if ($mode !== 'none') {
        $t0 = microtime(true);
        try {
            $system = $mode === 'dehumanize'
                ? "Rewrite the input into formal academic style; preserve structure and headings verbatim."
                : "Rewrite so it reads like a thoughtful human researcher; preserve headings verbatim; avoid formulaic scaffolding.";
            $out = LlmClient::complete($system, $doc, ['model' => $model, 'temperature' => $mode === 'dehumanize' ? 0.3 : 0.8]);
        } catch (\Throwable $e) {
            $out = '';
            $row['error'] = substr($e->getMessage(), 0, 200);
        }
        $row['duration_ms']   = (int) round((microtime(true) - $t0) * 1000);
        $row['output_chars']  = mb_strlen($out);
        $row['words_out']     = str_word_count($out);
        $row['tokens_approx'] = (int) round(mb_strlen($out) / 4); // rough
        $mo = metrics($out);
        $row['burstiness_out']            = $mo['burstiness'];
        $row['avg_sentence_len_out']      = $mo['avg_sent'];
        $row['repeated_trigram_rate_out'] = $mo['trigram_rate'];
    }

    $rows[] = $row;
    fwrite(STDOUT, json_encode($row, JSON_UNESCAPED_SLASHES) . "\n");
}

// Write CSV
if ($rows) {
    $dir = dirname($outPath);
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $fh = fopen($outPath, 'w');
    $headers = array_keys($rows[0]);
    fputcsv($fh, $headers);
    foreach ($rows as $r) {
        $line = [];
        foreach ($headers as $h) { $line[] = $r[$h] ?? ''; }
        fputcsv($fh, $line);
    }
    fclose($fh);
    fwrite(STDERR, "\nWrote CSV: {$outPath}\n");

    // Summary
    if ($mode !== 'none') {
        $durations = array_column($rows, 'duration_ms');
        $bursts = array_filter(array_column($rows, 'burstiness_out'), fn ($v) => $v !== null && $v !== '');
        fwrite(STDERR, sprintf(
            "\nSummary: n=%d  median_ms=%d  p95_ms=%d  median_burstiness_out=%.2f\n",
            count($rows),
            median($durations),
            pctile($durations, 95),
            $bursts ? median($bursts) : 0.0
        ));
    }
}

// ---- helpers ----

function parseOpts(array $argv): array {
    $out = [];
    foreach (array_slice($argv, 1) as $a) {
        if (preg_match('/^--([a-z_]+)=(.*)$/i', $a, $m)) {
            $out[$m[1]] = $m[2];
        } elseif (preg_match('/^--([a-z_]+)$/i', $a, $m)) {
            $out[$m[1]] = true;
        }
    }
    return $out;
}

function loadCorpusFile(string $path): array {
    if (!is_file($path)) { fwrite(STDERR, "corpus not found: {$path}\n"); exit(1); }
    $content = (string) file_get_contents($path);
    $parts = preg_split('/^=====\s*$/m', $content) ?: [$content];
    return array_values(array_filter(array_map('trim', $parts)));
}

function builtinCorpus(): array {
    // 6 short AI-ish texts for quick smoke benchmarks. Replace via --corpus for real runs.
    return [
        "In today's fast-paced digital landscape, artificial intelligence has emerged as a transformative force. Firstly, it enhances productivity. Secondly, it enables automation. In conclusion, AI is reshaping the future of work.",
        "Climate change represents one of the most pressing challenges of our time. It is imperative that we take immediate action. The consequences of inaction are dire. Therefore, a multifaceted approach is required to mitigate its effects.",
        "The rise of remote work has fundamentally altered the employment landscape. Companies are increasingly adopting flexible arrangements. However, this transition is not without challenges. Ultimately, organisations must adapt to thrive.",
        "Quantum computing stands at the frontier of computational science. Leveraging superposition and entanglement, it promises unprecedented processing power. Nonetheless, significant engineering hurdles remain before widespread adoption.",
        "Effective leadership is the cornerstone of any successful organisation. It requires vision, empathy, and decisiveness. Moreover, leaders must foster a culture of continuous learning. In summary, strong leadership drives sustained success.",
        "The advent of blockchain technology has opened new horizons for secure transactions. Its decentralised nature ensures transparency. Additionally, smart contracts enable automated agreements. Consequently, blockchain is poised to revolutionise multiple industries.",
    ];
}

function metrics(string $text): array {
    $text = trim($text);
    if ($text === '') {
        return ['burstiness' => 0.0, 'avg_sent' => 0.0, 'trigram_rate' => 0.0];
    }
    $sentences = preg_split('/(?<=[.!?])\s+/', $text) ?: [];
    $lens = [];
    foreach ($sentences as $s) {
        $w = str_word_count($s);
        if ($w > 0) $lens[] = $w;
    }
    $avg = $lens ? array_sum($lens) / count($lens) : 0.0;
    $var = 0.0;
    foreach ($lens as $l) $var += ($l - $avg) ** 2;
    $var = $lens ? $var / count($lens) : 0.0;
    $burst = $avg > 0 ? sqrt($var) / $avg : 0.0; // coefficient of variation

    // Repeated trigram rate
    $words = preg_split('/\s+/', strtolower(preg_replace('/[^a-z0-9\s]/i', ' ', $text) ?? '')) ?: [];
    $words = array_values(array_filter($words));
    $trigrams = [];
    for ($i = 0; $i + 2 < count($words); $i++) {
        $trigrams[] = $words[$i] . ' ' . $words[$i+1] . ' ' . $words[$i+2];
    }
    $total = count($trigrams);
    $counts = array_count_values($trigrams);
    $repeated = 0;
    foreach ($counts as $c) if ($c > 1) $repeated += $c;
    $rate = $total > 0 ? $repeated / $total : 0.0;

    return [
        'burstiness'   => round($burst, 3),
        'avg_sent'     => round($avg, 2),
        'trigram_rate' => round($rate, 4),
    ];
}

function median(array $a): float {
    if (!$a) return 0.0;
    sort($a);
    $n = count($a);
    return $n % 2 ? (float) $a[(int) ($n / 2)] : ($a[$n / 2 - 1] + $a[$n / 2]) / 2;
}
function pctile(array $a, int $p): float {
    if (!$a) return 0.0;
    sort($a);
    $idx = (int) ceil($p / 100 * count($a)) - 1;
    return (float) $a[max(0, min(count($a) - 1, $idx))];
}
