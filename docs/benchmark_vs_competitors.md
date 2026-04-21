# Benchmark vs Writeless AI & Clever AI

> **Honesty note.** This document is a *feature-level* comparison drawn from each vendor's
> public marketing, documentation, and reviews as of the author's knowledge at time of
> writing. It is **not** a live measured A/B test — the two competitor products are
> closed commercial platforms with no public API for individual developers.
>
> To produce real measured numbers, use `bin/benchmark.php` to profile our pipeline, then
> manually run the same prompts through each competitor UI and paste their outputs into a
> corpus file (see "Doing a real head-to-head" below).

## At-a-glance

| Capability | Human AI (this tool) | Writeless AI | Clever AI |
|---|---|---|---|
| Humanize AI-generated text | ✅ LLM rewrite, tone + cpp | ✅ (core product) | ✅ (one of many features) |
| Dehumanize without breaking template | ✅ heading-preserving | ⚠️ not a primary use case | ⚠️ not a primary use case |
| Word template (.docx) upload + heading parse | ✅ native | ❌ paste-only | ⚠️ limited (import text) |
| Citations from real databases (CrossRef/OpenAlex/S2) | ✅ all three | ✅ CrossRef/Google Scholar-style | ✅ built-in citation assistant |
| Configurable citations-per-paragraph | ✅ 0–5 per ¶ | ⚠️ not exposed | ⚠️ auto only |
| Literature review with up to 30 refs | ✅ `literature_review` module | ✅ (marketed) | ✅ |
| Long-form (dissertation-scale) writer | ✅ section-by-section persisted | ⚠️ shorter outputs | ⚠️ shorter outputs |
| Plagiarism (Copyleaks) | ✅ API adapter | ❌ no built-in | ❌ no built-in |
| Plagiarism (Turnitin TCA) | ✅ adapter (institutional) | ❌ | ❌ |
| Proposal module (problem/objectives/methodology/scope/timeline/budget) | ✅ | ⚠️ generic prompts only | ⚠️ generic prompts only |
| Project plan + costing | ✅ phases/WBS/cost items | ❌ | ❌ |
| Per-module licensing admin cPanel | ✅ | ❌ (single SaaS plan) | ❌ (single SaaS plan) |
| Self-host / own DB | ✅ PHP + MySQL | ❌ SaaS only | ❌ SaaS only |
| Pricing control (your margin) | You keep it all | Their take | Their take |
| Swap LLM provider (OpenAI / Anthropic / self-hosted) | ✅ via `.env` | ❌ locked | ❌ locked |

## Positioning differences

**Writeless AI** markets itself to students who want to draft essays with inline citations
from scholarly databases. It's narrow by design and excellent at what it does, but it
doesn't give you admin control, plagiarism provider integration, project planning, or
the ability to swap the LLM underneath.

**Clever AI** (various "Clever AI"-branded writers exist; this row assumes the academic-writing
Clever AI that markets humanization + citations) bundles a broader writing suite but still
ships as a closed SaaS product. The user never sees the underlying model and can't host on
their own infrastructure.

**Human AI (this tool)** is a self-hostable, modular platform. The per-module licensing admin
cPanel is a distinct differentiator — customers can buy only the modules they need, and
institutions can resell modules at their own margins. You also control which LLM powers each
module, which matters for data-residency requirements and procurement approvals.

## Doing a real head-to-head

1. Prepare a corpus of ~20 AI-generated passages you'd want to humanize. Save them to
   `docs/bench_corpus.txt` with `=====` separators between documents.

2. Run our pipeline:
   ```bash
   php bin/benchmark.php --mode=humanize --corpus=docs/bench_corpus.txt \
       --out=storage/logs/human_ai_humanize.csv
   ```
   This produces per-doc: input chars, output chars, duration, burstiness, avg-sentence-length,
   repeated-trigram-rate (rough "AI-looking" proxy; lower is more human-like).

3. Paste each corpus document into the competitor UIs (Writeless and Clever AI) and save
   their outputs into `docs/writeless_outputs.txt` and `docs/cleverai_outputs.txt` with the
   same `=====` separators.

4. Re-run the harness in "measurement only" mode against each file:
   ```bash
   php bin/benchmark.php --mode=none --corpus=docs/writeless_outputs.txt \
       --out=storage/logs/writeless.csv
   php bin/benchmark.php --mode=none --corpus=docs/cleverai_outputs.txt \
       --out=storage/logs/cleverai.csv
   ```

5. Compare CSVs side-by-side. The key columns:
   - `burstiness_out` — higher = more variation in sentence length (more human-like)
   - `repeated_trigram_rate_out` — lower = less repetitive phrasing
   - `duration_ms` (for Human AI only) — wall-clock latency
   - `words_out / words_in` — compression/expansion ratio

6. Add qualitative scoring (readability, citation accuracy, factual preservation) in a
   spreadsheet — two independent reviewers rating each output on a 1–5 scale. This is the
   part that can't be automated and is the most valuable signal for "which tool produced
   better prose for this prompt."

## What to include in any public claim

If you ever publish a comparison, only claim numbers you actually measured. "We ran 100
AI-generated paragraphs through Human AI and Competitor X on $DATE using OpenAI $MODEL;
our median burstiness_out was X vs Y" is defensible. "We are better than Competitor X"
without measured methodology is not.
