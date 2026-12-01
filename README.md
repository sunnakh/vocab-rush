# Vocab Rush

[![tests](https://github.com/sunnakh/vocab-rush/actions/workflows/tests.yml/badge.svg)](https://github.com/sunnakh/vocab-rush/actions/workflows/tests.yml)

A gamified vocabulary quiz app: timed, sudden-death, multiple-choice quizzes that anyone can play, plus a Creator Studio for signed-in users. Built from the spec in [`docs/quiz-prd-v2.pdf`](docs/quiz-prd-v2.pdf). Where the spec left something open, the choice is recorded in [`docs/spec-decisions.md`](docs/spec-decisions.md), and [`docs/prd-coverage.md`](docs/prd-coverage.md) maps every PRD section to its code and tests.

**Live demo:** <https://vocab-rush-d02a32ccacec.herokuapp.com>. Play as a guest, or sign in with Google to use the Creator Studio. The walkthrough below works the same there as on localhost.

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

The seeder creates the official Vocab Rush account with ten published quizzes, Strict and Casual, and prints the URLs of the two used in the walkthrough. To reset the data: `docker compose exec app php artisan migrate:fresh --seed`.

For hot reload while developing, run `docker compose exec app npm run dev`. The Vite dev server runs inside `app`, because Wayfinder's plugin calls `php artisan`.

## Tests

```bash
docker compose exec app php artisan test     # Pest feature tests (SQLite in memory)
docker compose exec app composer ci:check    # formatter, lint, TypeScript, PHPStan, Pint, tests
```

## Reviewer walkthrough

### As a guest (no Google setup needed)

1. **Open the demo quiz.** On <http://localhost:8000>, press **Try a quiz**. It opens **Tricky English Words**, the seeded Strict quiz with 8 words and 6 seconds each. No account is needed.
2. **Play with the keyboard.** Press **Start** or Enter. After the 3-2-1 countdown, answer with **W / A / S / D**. On a phone or tablet, the options are a 2×2 grid you tap.
3. **Time out, then retry.** Let the timer run out on any word. The run ends with "Time's up", and the correct answer is not shown. Press **Play again** or Enter to start a new run with a fresh shuffle.
4. **Other ways to lose.** A wrong pick ends the run with your pick in red. Switching tabs ends it with "You left the tab".
5. **Win.** Answer all 8 correctly to get letter confetti and "Perfect!".
6. **Casual mode.** Open **Everyday Synonyms**. Answers are checked instantly in the browser, and the server re-checks the whole run when it ends.

Tests cover the timing edge and repeated answers, because they can't be checked reliably by hand:

- `tests/Feature/StrictRunTest.php`, "accepts an answer at exactly the timer plus grace and times out 1 ms later": with a 2 s timer and 1.5 s grace, an answer at 3500 ms counts and one at 3501 ms is a timeout, on a frozen clock.
- The same file, "rejects duplicate and stale answers without advancing or recounting".
- `tests/Feature/CasualRunTest.php`, "accepts a log only once".

### Signed in (needs the Google setup below)

1. Sign in, open **Creator Studio** and press **New quiz**. Add at least 5 words, each with 4 meanings and the right one ticked, then press **Save draft**.
2. Optionally **Test play** it. Your own plays are never counted.
3. Back in the Studio, press **Publish** and choose **Unlisted**. Copy the quiz link.
4. Open the link in a private window and play it as a guest.
5. In the Studio, press **Stats** on the quiz. The guest's run shows in the totals, the per-word table and the players table, as "Guests".

## Where to look in the code

| Rule                                                         | Code                                                                                           | Test                                                                                                                                  |
| ------------------------------------------------------------ | ---------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------- |
| Strict timing: the server clock decides, with 1.5 s of grace | [`RunService::answerStrict`](app/Services/RunService.php#L139)                                 | [3500 ms counts, 3501 ms times out](tests/Feature/StrictRunTest.php#L88)                                                              |
| No answer data in Strict payloads                            | [`RunService::strictQuestion`](app/Services/RunService.php#L198)                               | [only the current question is sent](tests/Feature/StrictRunTest.php#L43)                                                              |
| Casual re-check of the answer log                            | [`RunService::submitCasual`](app/Services/RunService.php#L75)                                  | [tampered log rejected](tests/Feature/CasualRunTest.php#L53), [late answer is a timeout](tests/Feature/CasualRunTest.php#L82)         |
| End-of-run bookkeeping in one transaction                    | [`RunService::finish`](app/Services/RunService.php#L252)                                       | [counted once](tests/Feature/StrictRunTest.php#L54), [creator's runs never counted](tests/Feature/StrictRunTest.php#L190)             |
| Run ownership (user or guest cookie)                         | [`Player::owns`](app/Support/Player.php#L31)                                                   | [only the owner can answer](tests/Feature/StrictRunTest.php#L144)                                                                     |
| Lifecycle: immutability and unpublishing                     | [`QuizPolicy`](app/Policies/QuizPolicy.php), [`QuizPublisher`](app/Services/QuizPublisher.php) | [immutable once published](tests/Feature/QuizLifecycleTest.php#L106), [unpublish abandons runs](tests/Feature/StrictRunTest.php#L178) |
| Suggestions: score and per-creator cap                       | [`Suggestions::for`](app/Services/Suggestions.php#L23)                                         | [scoring](tests/Feature/SuggestionsTest.php#L13), [12 max, 3 per creator](tests/Feature/SuggestionsTest.php#L27)                      |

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
- **Lost responses.** If no response arrives for an answer (offline, or after a 15 s timeout), the browser stops the run and offers a new one. It never resends the answer, because the server may already have saved it.
- **Ownership.** Run endpoints accept only the run's owner, matched by user, or by the `guest_token` cookie for guests.
- **Unpublishing.** If a quiz is unpublished, other players' open runs are closed as `abandoned` on their next request.
- **Casual mode.** The browser gets every question plus `sha256(salt:question_id:correct_text)`. It shuffles, times and checks answers itself. When the run ends it submits the answer log, and the server re-checks every answer against the real ones. Logs with unknown or repeated questions, or entries after the run ended, are rejected. Reported timings are trusted, so creator analytics label Casual results "self-reported".

## Deployment

The live demo runs on Heroku and deploys from `main` after CI passes.

- **Buildpacks:** `heroku/php` first, then `heroku/nodejs`. The Vite build runs `php artisan wayfinder:generate`, so PHP has to be installed first.
- **Database:** Heroku Postgres. `config/database.php` falls back to Heroku's `DATABASE_URL`.
- **Procfile:** Apache serves `public/`, and the release phase runs `php artisan migrate --force` on every deploy.
- **Config vars:** `APP_KEY`, `APP_NAME`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `DB_CONNECTION=pgsql`, `LOG_CHANNEL=errorlog`, `SESSION_SECURE_COOKIE=true` and the three `GOOGLE_*` values.
- **HTTPS:** Heroku's router ends HTTPS, so `bootstrap/app.php` trusts its forwarded headers.
- **Demo data:** the quizzes were loaded once with `php artisan db:seed --force`.

## Known limitations

- **Unfinished runs.** A run the player never comes back to stays `in_progress` and isn't counted. Starting another run on the same quiz closes it, as a timeout if it's past its deadline, otherwise as abandoned.
- **Casual answers are readable.** A determined player can read the answers from the payload. The hash only stops casual tampering, as the spec intends.
- **No browser tests.** The spec rules them out, so layouts, focus loss, the countdown, confetti and sound are not covered by automated tests and need a manual check.
- **Sounds are placeholders.** The tones in `resources/sounds/` are to be replaced with the real effects.
- **Shared networks.** Guests are rate-limited per cookie and per IP, so many guests behind one IP share a limit.
