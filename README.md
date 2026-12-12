# VeriDesk

**An AI agent that verifies academic documents for a real verification officer: it reads the marksheet or diploma, checks it with the university registrar, explains every finding, and prepares the result email. Nothing is sent until a person approves it.**

Built solo for the Edvinci AI Hackathon 2026, track 04 (Open innovation). **Open source under the [MIT license](LICENSE)**: anyone may use, adapt and extend it (see [Open source](#open-source-help-it-reach-more-people)).

- Live demo: **https://veridesk-v9gh.onrender.com** (free hosting: the demo database resets on each deploy)
- Demo video (2:58): **https://youtu.be/KjclBwxkBic**
- Reviewer desk login: `reviewer@veridesk.test` / `veridesk-reviewer` (identity numbers masked) or `admin@veridesk.test` / `veridesk-admin` (public demo accounts)

> Every person, document, institution and registry record in this project is fictional. The sample documents carry a SPECIMEN watermark and do not copy any real institution's design.

## The person and the task

**Who:** a verification officer in an admissions office or an HR team. Applicants send a marksheet (India) or an ijazah (Indonesia), and the officer must confirm it is genuine before an offer goes out.

**The task today, by hand:** in my own experience, checking one file takes **1 to 2 working days**. The officer reads the document, writes to or calls the university, waits for an answer, compares the details field by field, and writes back. Some institutions still want everything on paper.

**With VeriDesk:** the officer types one sentence and attaches the file. The agent finishes the check and drafts the reply in **15 to 30 seconds** of agent time (median per file over three full evaluation runs, 11 of 11 verdicts correct in each: 15.5 s on the live server, 30 s and 19.5 s on a laptop, the last one with the current rules; live numbers on the Evaluation page). The officer still makes every decision that matters.

| | By hand | VeriDesk |
|---|---|---|
| Time per file | 1-2 working days (my experience) | 15-30 s of agent time (measured median, see `/evaluation`) |
| Who decides | the officer | still the officer: the agent never sends or approves anything |
| Evidence | notes and email threads | every field, its source text, the registry value, the rule that judged it, and an audit log |

## Try it (how judges can test it)

1. **Main task.** Open the live link and type _"Verify Priya Sharma's marksheet and send the result to hr@acme.example"_. Upload [`public/samples/in-verified.png`](public/samples/in-verified.png), or click **Run this case** on the first sample. Watch the plan, each tool call and its reason, then the checks. Finally the email waits for **Approve and send**.
2. **A variation.** Try any other sample. Or download one, upload it and write your own request:
   - ask in Bahasa Indonesia;
   - ask for no email;
   - name the wrong person.

   The sample cases cover:
   - an edited marksheet;
   - a revoked degree;
   - a roll number that is off by one digit;
   - a phone photo;
   - a shop receipt uploaded instead of a diploma;
   - a document that belongs to someone else.
3. **Make a step fail.** On the home page click **Simulate outage**: the registrar goes down for 5 minutes. Start a case. The agent retries once, tells you, asks whether to try again, and stops cleanly without sending anything. Other ways to make it fail: upload a broken file, a non-academic image, or a document whose number is not in the registry.
4. **Irreversible actions need a yes.** The only outgoing action is the result email. It is drafted, shown in full, and sent only after **Approve and send** plus a confirmation dialog.

   The agent cannot write to an address the user did not type. That rule is enforced in code and covered by a test.

   In the reviewer desk (`/admin`), Approve, Reject and Request re-upload each need a written note, and each lands in the audit log.

## What the agent does

```
"Verify Priya Sharma's marksheet and send the result to hr@acme.example" + marksheet.png
        │
        ▼
 Plan (Gemini, structured JSON): goal, person, recipient, language, tools in order
        │
        ▼
 Tool loop (Gemini function calling, at most 14 calls)
   read_document ........... Gemini vision transcribes the document; code self-checks the reading
   lookup_registry ......... HTTP call to the University Registrar API (a separate service)
   search_registry_by_name . when the number is not found
   ask_user ................ pauses the run when the agent is unsure (e.g. "I may have misread one digit")
   compare_with_registry ... fixed rules in code decide every check and the verdict
   draft_email ............. template email from the checks, saved as a draft
   finish .................. short summary for the officer
        │
        ▼
 Officer approves or discards the email · reviewer records the final decision · everything in the audit log
```

Every step is stored and shown live, with the tool, the reason the model gave, inputs, outputs, status and time.

## How AI is used, and the plan for when it is wrong

**Gemini does three things:**
- plans the work from a plain-language request;
- transcribes documents with vision;
- chooses the next tool.

The prompts are in [`app/Agent/AgentRunner.php`](app/Agent/AgentRunner.php) (`SYSTEM`) and [`app/Agent/DocumentReader.php`](app/Agent/DocumentReader.php) (`PROMPT`). Both use JSON schemas or function declarations, not free text.

**Gemini never decides whether a document is genuine.** [`Verifier`](app/Agent/Verifier.php) compares fields with fixed rules:
- any fail → **Mismatch**;
- any warning → **Needs review**;
- otherwise **Verified**.

The agent never says "fake". **Mismatch** means a field on the document contradicts the registry record (edited marks, a revoked degree, another person's number). A number the registry does not hold, a school certificate, or anything unclear is **Needs review**, so a person decides.

**When the AI is wrong or unsure:**
- **It may misread.** [`SelfCheck`](app/Agent/SelfCheck.php) checks every reading in code:
  - the number format;
  - subject marks against the printed total;
  - GPA against its scale;
  - an impossible year;
  - any field read with less than 70% confidence.

  A failed check becomes a visible warning, never a silent fix.
- **It may guess.** The transcription prompt forbids fixing or completing values. Every value keeps the exact source text it came from, shown beside the registry value.
- **It may be unsure which record is meant.** The agent asks the officer (`ask_user`) instead of swapping numbers silently.
- **Gemini is overloaded or down:**
  - one retry, then the fallback models;
  - if planning still fails, a fixed **standard procedure** runs the same tools in a fixed order.
- **The model stops early.** The desk runs the comparison itself, so a case is never left half done.
- **The registrar is down:**
  - one automatic retry;
  - then the agent tells the officer and asks;
  - after repeated failures it stops with "Nothing was sent".
- **It may go somewhere it should not:**
  - emails can only go to an address the user typed;
  - the email text is built from the checks by a template, so it cannot claim more than the checks found.
- **It may simply be wrong.** The Evaluation page runs all 11 sample cases end to end and shows misses openly, next to the expected verdict.

## Bonus points from the brief

- **Memory between sessions:**
  - every case, step, answer and decision is stored;
  - document readings are cached by file hash, so the same file is not read twice;
  - a paused run resumes from its saved conversation.
- **The agent checks its own output:** code self-checks on every reading, and rule-based comparison.
- **More than one language:**
  - requests in English or Bahasa Indonesia;
  - documents in either language;
  - the result email in the language of the request.
- **Evaluation:** `/evaluation` runs 11 tasks and reports how many verdicts were right, plus the measured agent time.

## Run it locally

Requirements: PHP 8.3 with the sqlite and curl extensions, Composer, Node 20+, and a Gemini API key ([free tier](https://aistudio.google.com/apikey)).

```bash
git clone https://github.com/resandy008-ship-it/veridesk && cd veridesk
composer install && npm install && npm run build
cp .env.example .env && php artisan key:generate
# put your key in .env: GEMINI_API_KEY=...
php artisan migrate --seed
```

Then start three processes, each in its own terminal:

```bash
php -S 127.0.0.1:8001 registrar-api/index.php              # the University Registrar API (demo)
php artisan serve --port=8000                               # the app: http://127.0.0.1:8000
php artisan queue:work --timeout=600 --tries=1              # runs the agent
```

Tests (no network, no tokens: Gemini and the registrar are faked):

```bash
php artisan test
```

The sample documents are already in `public/samples`. To render them again with headless Chrome:

```bash
php artisan veridesk:specimens
```

## Deploy your own copy

[![Deploy to Render](https://render.com/images/deploy-to-render-button.svg)](https://render.com/deploy?repo=https://github.com/resandy008-ship-it/veridesk)

The [`Dockerfile`](Dockerfile) runs everything in one container:
- the web app;
- the agent worker;
- the demo registrar, reachable only inside the container.

[`render.yaml`](render.yaml) describes the service. Render asks for one secret, `GEMINI_API_KEY`. On the free plan the disk is wiped on every deploy, so each boot starts a fresh demo database with the demo accounts.

## Code map

| Path | What it is |
|---|---|
| `app/Agent/AgentRunner.php` | the plan, the tool loop, pause and resume, the safety rules, the standard procedure |
| `app/Agent/DocumentReader.php`, `SelfCheck.php` | Gemini vision transcription and the code checks on it |
| `app/Agent/Verifier.php` | the rule-based comparison that decides the verdict |
| `app/Agent/Registrar.php`, `registrar-api/` | the HTTP client and the separate demo registry service (API key, not-found, name search, switchable outage) |
| `app/Agent/EmailDrafter.php` | the template result email (English and Bahasa Indonesia) |
| `app/Agent/Gemini.php` | the Gemini client: retry, fallback models, JSON schema |
| `app/Livewire/CasePage.php` | the officer's live case page: questions, approval |
| `app/Filament/Resources/Applications/` | the reviewer desk: masked numbers, decisions, audit log |
| `app/Jobs/RunEvaluation.php`, `app/Support/SampleCases.php` | the evaluation and the 11 sample cases |
| `tests/` | agent loop, safety rules, approval, masking, decisions, evaluation |

## Built with

- Laravel 13, Filament 4, Livewire 3, Tailwind CSS 4, SQLite
- Google Gemini API: `gemini-3.5-flash-lite`, with `gemini-3-flash-preview` and `gemini-3.1-flash-lite` as fallbacks
- Headless Chrome to render the fictional sample documents
- **AI coding assistant:** Claude Code (Anthropic), see below.
- **Timeline:** before kickoff I only sketched the idea and the flow, as the rules allow. All code was written after kickoff (Fri 11 Dec, 22:30 WIB) with Claude Code. That is why the first commits come only minutes apart.

### How I used AI coding assistants

I built VeriDesk with Claude Code (Anthropic) as my coding assistant. I set the direction, tested it as a real user, and decided every change. Claude Code wrote almost all of the code.

**What I did**
- **Chose the problem.** It comes from my own work: checking a document by hand takes one to two working days per file. I chose track 04 and decided who the product is for: the verification officer, with the applicant and the reviewer around them.
- **Set the rules the product follows.**
  - The AI reads, but code decides the verdict.
  - Nothing is sent without a person's Approve.
  - Only fictional documents are used, marked SPECIMEN.
- **Chose the stack and the hosting.** Laravel, Filament and Gemini, deployed from my own GitHub and Render accounts.
- **Tested it as a real user and changed the design.** Early on I uploaded my own school certificate and got Mismatch, and I found the flow confusing. From that test:
  - the home page now explains who does what;
  - school certificates and unknown numbers give Needs review instead of Mismatch;
  - the upload form warns not to use real documents.

  I also had my test data deleted from the live site.
- **Asked for it to be open source** and for the README to explain who it helps and how others can extend it.
- **Ran the review loop.** I had a second Claude model act as a judge and as a first-time user, and kept going until neither found anything material. This took three rounds. The commit messages show what each round fixed.
- **Made the demo.** I presented and recorded the voice-over from the script, and directed the edit: cut the stumbles, keep it under three minutes, captions that match the script.
- **Checked the entry against the rules** before submitting.

**What Claude Code did**
- Wrote almost all of the code from my instructions, during the hackathon window. That covers the app, the tests, the fictional sample documents and this README.
- Recorded the screen with a script and edited the video (cutting pauses, speeding it up, adding captions).

The Gemini API key stays in environment variables and is never committed.

## Open source: help it reach more people

Checking a document is a small task, but it is repeated for every applicant, every hire and every scholarship, and the person waiting on the other end is usually a student or a new graduate. VeriDesk is released under the MIT license, so that whoever has that problem can run it, adapt it to their own registry and country, and share their improvements back.

**Who it can help:**
- **Admissions offices** confirming applicants' marksheets before an offer.
- **HR and background-check teams** verifying a candidate's degree.
- **Scholarship, credential-evaluation and licensing bodies** that handle the same documents in volume.
- **Students and graduates**, who wait days for a confirmation that could take minutes.
- **University registrars**, who answer fewer of the same verification emails by hand.

**How to extend it** (each point names where the change goes):

| You want to | Change this | The agent itself |
|---|---|---|
| Connect a real registry | Put an adapter in front of the official source that answers like [`registrar-api/`](registrar-api/index.php), then set `REGISTRAR_URL` and `REGISTRAR_API_KEY`. The contract is described below. | unchanged |
| Add a country | Add its number format in `SelfCheck::NUMBER_FORMATS`, sample cases in `SampleCases`, and a reply template in `EmailDrafter` | unchanged |
| Add a document type (transcript, professional certificate) | Add its fields in `DocumentReader::FIELDS` and its rules in `Verifier` | unchanged |
| Add or tighten a rule | Add one check in `Verifier` that has a reason, plus a test in `tests/Unit/VerifierRulesTest.php` | unchanged |
| Use another AI model | Set `GEMINI_MODEL` and `GEMINI_FALLBACK_MODEL`. Supporting another provider means changing one file, `app/Agent/Gemini.php`. | unchanged |

**The registry contract.** Every endpoint takes an `X-Api-Key` header.

| Request | Response |
|---|---|
| `GET /records/{country}/{number}` | `200` with `{record: {country, number, full_name, date_of_birth, institution, program, graduation_year, cgpa, cgpa_scale, total_marks, max_marks, status}}`, where `status` is `conferred`, `withheld` or `revoked` |
| a number the registry does not have | `404` |
| `GET /search?country=IN&name=...` | `200` with `{candidates: [{number, full_name, institution, graduation_year, similarity}]}` |
| any request while the registry is down | `503`. The agent then retries, asks the officer, and stops safely. |

Contributions are welcome. [CONTRIBUTING.md](CONTRIBUTING.md) lists the four rules every change must keep, such as "code decides the verdict" and "nothing leaves without a person".

## Limits and next steps

- The public demo logins let anyone see uploaded files, so the upload form asks for no real documents. A real deployment would give each office its own accounts. Masking hides ID numbers in the reviewer's lists and fields, but the document image is shown in full, because the reviewer has to see it.
- The registry is a demo service with fictional records. A real deployment would connect to official sources, such as DigiLocker / the National Academic Depository in India and PDDikti in Indonesia, under their terms.
- The officer's case page is open to anyone who has its unguessable link. A real deployment would put it behind sign-in.
- Emails go to the application log in this demo, not to a real inbox.
