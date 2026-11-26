# Vocab Rush

A gamified vocabulary quiz app: timed, sudden-death, multiple-choice quizzes that anyone can play, plus a Creator Studio for signed-in users. Built from the spec in [`docs/quiz-prd-v2.pdf`](docs/quiz-prd-v2.pdf). Where the spec left something open, the choice is recorded in [`docs/spec-decisions.md`](docs/spec-decisions.md).

**Stack:** Laravel 13, Inertia 3, Vue 3.5 + TypeScript, Tailwind 4, Wayfinder, PostgreSQL 18. Pest feature tests run on in-memory SQLite.

## Setup

You only need Docker. PHP 8.5 and Node 26 both run inside the `app` container.

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app npm ci
docker compose exec app npm run build
```

Open <http://localhost:8000>.

The seeder creates a demo creator with two published quizzes, one Strict and one Casual, and prints their URLs. To reset the data: `docker compose exec app php artisan migrate:fresh --seed`.

For hot reload while developing, run `docker compose exec app npm run dev`. The Vite dev server runs inside `app`, because Wayfinder's plugin calls `php artisan`.

## Tests

```bash
docker compose exec app php artisan test     # Pest feature tests (SQLite in memory)
docker compose exec app composer ci:check    # formatter, lint, TypeScript, PHPStan, Pint, tests
```

## Two-minute walkthrough

These steps need no Google setup.

1. **Play as a guest.** On Explore, open **Tricky English Words** (Strict). Press **Start** or Enter. After the 3-2-1 countdown, answer with **W / A / S / D**. On a phone or tablet, the options are a 2×2 grid instead.
2. **Lose on purpose.** Pick a wrong answer, let the timer run out, or switch tabs mid-question. The run ends at once with your pick in red, or "Time's up", or "You left the tab". The correct answer is never shown. **Play again** (or Enter) starts a new run with a fresh shuffle.
3. **Win.** Answer all 8 correctly to get letter confetti and "Perfect!". The quiz's play count goes up.
4. **Play Casual.** Open **Everyday Synonyms**. Answers are checked instantly in the browser, and the server re-checks the whole run when it ends.
5. **Sign in** (needs the Google setup below). Open **Creator Studio** and create a quiz with at least 5 questions. **Test play** it, then **Publish** it as _Unlisted_ and open its link in a private window to play as a guest. Back in the Studio, **Stats** shows that guest's run. Your own test plays are never counted.

## Google sign-in

Google is the only way to sign in, locally as well; there is no dev shortcut. You need it for the Creator Studio, voting and My plays.

1. In Google Cloud Console, go to **APIs & Services → Credentials → Create credentials → OAuth client ID** and choose **Web application**.
2. Add the authorised redirect URI `http://localhost:8000/auth/google/callback`.
3. Put the client ID and secret into `.env`:

    ```dotenv
    GOOGLE_CLIENT_ID=...
    GOOGLE_CLIENT_SECRET=...
    ```

On first sign-in an account is created from your Google name, email and avatar. The name and avatar refresh on every sign-in. The email is never sent to the browser.

## Strict mode: how it's built

Strict mode is checked on the server. Most of the logic is in [`app/Services/RunService.php`](app/Services/RunService.php).

- **The countdown never uses answer time.** The browser runs 3-2-1 first and only then calls `POST /q/{quiz}/runs`. The first question's timer starts when the server handles that request.
- **The server clock decides timing.** `elapsed = received_at − issued_at` is measured in whole milliseconds, and an answer is a timeout when `elapsed > seconds × 1000 + grace`. Grace is 1500 ms by default (`QUIZ_GRACE_MS`). With a 2 s timer, an answer at 3500 ms counts and at 3501 ms it times out. Tests check both on a frozen clock.
- **One question at a time.** The browser only ever receives the current question, with its options already shuffled. Neither the correct answer nor the option mapping is sent, during play or in results.
- **Each answer counts once.** Every answer names the question index it answers. The server locks the run row. A request for a run that isn't in progress, or for the wrong index, gets a `409` and changes nothing. Ending a run, the quiz counters and the player's stats are written in one transaction.
    - The automated tests cover repeated and stale answers sent one after another. They can't cover simultaneous ones, because SQLite ignores row locks.
    - Simultaneous answers were checked by hand on Postgres: 10 identical answers fired at once, both mid-run and on the final question. Each time one was accepted, nine got `409`, and the run and its counters changed exactly once.
- **Ownership.** Run endpoints accept only the run's owner, matched by user, or by the `guest_token` cookie for guests.
- **Unpublishing.** If a quiz is unpublished, other players' open runs are closed as `abandoned` on their next request.
- **Casual mode.** The browser gets every question plus `sha256(salt:question_id:correct_text)`. It shuffles, times and checks answers itself. When the run ends it submits the answer log, and the server re-checks every answer against the real ones. Logs with unknown or repeated questions, or entries after the run ended, are rejected. Reported timings are trusted, so creator analytics label Casual results "self-reported".

## Known limitations

- **Unfinished runs.** A run the player never comes back to stays `in_progress` and isn't counted. Starting another run on the same quiz closes it, as a timeout if it's past its deadline, otherwise as abandoned.
- **Casual answers are readable.** A determined player can read the answers from the payload. The hash only stops casual tampering, as the spec intends.
- **No browser tests.** The spec rules them out, so layouts, focus loss, the countdown, confetti and sound are not covered by automated tests and need a manual check.
- **Sounds are placeholders.** The tones in `resources/sounds/` are to be replaced with the real effects.
- **Shared networks.** Guests are rate-limited per cookie and per IP, so many guests behind one IP share a limit.
- **No production deployment** is defined yet.
