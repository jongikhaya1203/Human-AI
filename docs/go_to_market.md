# Go-to-Market Plan — Human AI

Goal: become the top-rated academic-writing AI platform for universities, research groups,
and independent graduate students within 12 months of launch.

---

## 1. Pick a wedge, not a blanket

You will lose if you try to market "everything Writeless/Clever AI do, plus more." Pick one
wedge where nobody is strong:

**Recommended wedge: "The only academic-writing AI you can self-host, audit, and resell."**

Why this wins:
- Universities and research-intensive firms cannot legally push student data through
  arbitrary SaaS vendors (POPIA, GDPR, FERPA). A self-hostable option removes the blocker.
- IT resellers and boutique consultancies can white-label the platform and sell modules
  à la carte — the per-module licensing cPanel is built for this.
- You own your margin; competitors can't undercut because they can't replicate the
  self-host story without rearchitecting.

Every piece of messaging, pricing, and outbound activity below should ladder up to this wedge.

---

## 2. Product differentiation (0–3 months)

These are the features that make the wedge true. Most already exist in the codebase; the
list below is what to harden first.

1. **Data residency & audit trail.** Every LLM call, citation fetch, plagiarism submission
   logged into `audit_logs`. Expose an "Export audit trail" action in the admin cPanel.
   Add per-tenant encryption at rest for `humanize_jobs.source_text` and
   `manuscript_sections.content_md` (AES-GCM with a tenant-derived key).
2. **Bring-your-own LLM.** Already modelled via `LLM_PROVIDER` in `.env`. Add a tenant-level
   override so each customer can plug in their own key. This is a procurement unlock.
3. **Citation provenance.** Every inline citation must link back to a DOI/URL. If no source
   is available, the placeholder (Author, Year) stays visible so reviewers can see what
   needs filling. Do not hide provenance gaps.
4. **Plagiarism pre-flight built in.** Before a user "finalises" a manuscript, run a
   Copyleaks/Turnitin check in the background and show the score inline. Competitors send
   users to a separate tool.
5. **Turnitin TCA partner programme.** Apply. Even without approval, the adapter stub signals
   seriousness. With approval, this is a moat — individual competitors cannot access TCA.
6. **Exportable Word output that matches the uploaded template.** PHPWord write-back
   (not yet implemented) so the final deliverable looks exactly like the input template.
   This is the killer feature thesis committees care about.

---

## 3. Pricing & packaging (2–4 months)

Per-module licensing is already in the product; use it.

| Tier | Modules | Audience | Price (illustrative) |
|---|---|---|---|
| **Student** | Humanize, Dehumanize, Citations | Individual student | $9/mo |
| **Researcher** | + Template, Literature Review | Postgrad / academic | $29/mo |
| **Dissertation** | + Long-form, Plagiarism, Proposal, Project Plan | Thesis / PhD | $49/mo |
| **Institution** | All modules, multi-tenant, SSO, audit export, self-host | Universities, R&D firms | Annual contract, $5k–$50k |

Do a **14-day free trial** on student/researcher tiers; the dissertation tier is *worth* a
paid month because of the plagiarism/long-form cost. Institutions go through sales.

---

## 4. Evidence & benchmarks (1–2 months)

Top-rated means the reviews exist *with proof*.

- Run `bin/benchmark.php` on a public corpus. Publish the CSV + methodology at `/bench`
  inside the app.
- Commission 5 independent PhD candidates to complete one chapter using Human AI, one using
  Writeless, one using Clever AI. Capture time-to-complete, editor score, and plagiarism
  rate. Publish the unblinded study (only if we win — if we lose, fix the product and
  re-run).
- Create `docs/benchmark_vs_competitors.md` updates as a rolling public document; commit
  changes. Reviewers love transparency over marketing claims.

---

## 5. Distribution (concurrent with 3 & 4)

Rank order by cost/impact:

1. **University procurement pilots.** Pick 3 universities where you have a warm intro.
   Offer 3-month free institutional pilots. Charge next year. This is where the money is —
   one institutional deal = 1 000+ individual subscriptions.
2. **Research-supervisor ambassadors.** Find 10 supervisors in different fields who'll
   recommend the tool to their students. Give them the Institution tier free for life if
   they publish a blog post or video about it.
3. **/r/GradSchool, /r/AskAcademia, /r/PhD**. Founder's personal posts sharing your
   journey, not ads. Product plugs only when genuinely helpful.
4. **YouTube walkthroughs**. "Write a dissertation chapter in 20 minutes without getting
   flagged by Turnitin" — actually finish one and show the full workflow.
5. **Capterra, G2, GetApp, SourceForge.** Claim the listings early, encourage trial users
   to leave reviews. Reviews here feed procurement evaluations.
6. **Google Ads on competitor brand terms.** Cheap when you bid on "writeless alternative",
   "clever ai alternative", "dissertation writer self host". This works only after tiers
   2–5 give you credible reviews.
7. **Academic-twitter / X + LinkedIn posts.** Post benchmark results, short demos,
   customer quotes. Consistency (2–3x/week) beats virality attempts.

---

## 6. Trust signals (ongoing)

Top-rated products earn trust on three axes:

- **Security.** SOC 2 Type I within 9 months. For now: document data flow, publish threat
  model in `docs/security.md`, rotate secrets, enable 2FA in the admin cPanel.
- **Accuracy.** Every piece of generated content shows its sources. Plagiarism score is
  shown automatically. No dark patterns.
- **Support.** 24-hour response SLA on paid tiers, visible status page, changelog in-app.

---

## 7. Risk register

| Risk | Likelihood | Mitigation |
|---|---|---|
| OpenAI/Anthropic price hike | High | Multi-provider already; add Llama/Mistral self-hosted option as third choice |
| Turnitin/Copyleaks terms change | Medium | Build AI-originality detection in-house as backup |
| University bans AI-assisted writing | Medium | Re-position toward editing/citation/plagiarism-check (defensive features) |
| Writeless/Clever AI launch self-host | Low | Already own the cPanel and per-module licensing; first-mover |
| Scraping / abuse of the humanize endpoint | High | Rate-limit by user, cap daily tokens per tier, watermark outputs |

---

## 8. 12-month milestones

- **M1–M2.** Harden product (items in §2). First paid customer.
- **M3.** 25 paying users, 1 pilot university signed.
- **M4–M5.** Publish benchmark study. Ship PHPWord write-back. 100 paying users.
- **M6.** First institutional deal closed.
- **M9.** 500 paying users, 3 institutions. Apply SOC 2.
- **M12.** 2 000 paying users, 10 institutions, top-3 on G2 for "AI academic writing".

---

## 9. What **not** to do

- Do **not** market the product as "write your dissertation for you". That positioning
  invites regulatory attention and loses the professoriate. Lead with "humanize, cite,
  check plagiarism, stay compliant."
- Do **not** chase feature parity with every Writeless release. Ship the moat features
  first — the self-host + per-module licensing combo is the moat.
- Do **not** promise Turnitin integration publicly until the TCA agreement is signed.

---

## Appendix: concrete next actions (this week)

1. Register the domain + set up email.
2. Deploy the current codebase to a public VPS with HTTPS. Demo URL.
3. Write `docs/security.md` (single-page threat model).
4. Run `bin/benchmark.php` on a 50-document corpus and commit the CSV + short findings.
5. Reach out to 10 PhD candidates with a 1:1 offer for a free Dissertation tier in
   exchange for feedback.
6. Open a Capterra + G2 listing.
