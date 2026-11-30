# Spec decisions

Decisions on points that `quiz-prd-v2.pdf` leaves open or gets wrong. The PRD wins
wherever this file is silent.

## Strict runs

- **Countdown is not timed.** The client runs the 3-2-1 countdown first, then calls
  `POST /q/{quiz}/runs`. The first question is issued, and `current_issued_at` set,
  when that request is handled. The countdown never uses the answer window, and the
  question never reaches the browser early. No extra route is needed.
- **Timing boundary.** `elapsed_ms = received_at − current_issued_at`, in whole
  milliseconds. The answer is a `timeout` when
  `elapsed_ms > seconds_per_question × 1000 + grace_ms`. `grace_ms` is in config,
  default 1500. With a 2 s timer, an answer at 3500 ms counts and at 3501 ms it
  times out. Tests freeze the clock to check this.
- **One answer per question.** Each answer request carries the `index` of the
  question it answers. The server locks the run row, and if the run is not
  `in_progress` or the index is not `current_index`, it returns `409` and changes
  nothing. Finalising a run and updating its counters and stats happen in one
  transaction, so a result is never counted twice.
- **No answer data leaves the server.** Strict payloads and result responses never
  contain the correct option, its index or `option_orders`.

## Unfinished runs

- Every finished run is counted once, whatever its status: `passed`, `failed` or
  `abandoned`. `abandoned` counts as a non-pass with the `reached` value at that
  point.
- A strict run whose current question is past its deadline is finished as a
  `timeout` failure the next time it is touched.
- Starting a new run on a quiz closes the player's open run on that quiz as
  `abandoned`.
- After unpublishing, a player's open run is closed as `abandoned` on their next
  request.
- **Known limitation:** a run the player never comes back to stays `in_progress`
  and is not counted.
- If a guest signs in mid-run, the guest run is not migrated and is left open,
  which matches the PRD rule that guest history is not carried over.

## Casual submissions

The server rejects the whole log with `422` if it has unknown or duplicate
question ids, or an entry after the first non-correct answer. A resubmission gets
`409`. The run passes only when every question in the quiz is answered correctly.
A correct answer whose reported `time_ms` exceeds the timer plus grace counts as a
`timeout`. Results stay labelled "self-reported" in creator analytics.

## Drafts and schema

- Drafts may be incomplete. Defaults: `mode = strict`, `seconds_per_question = 5`.
  `questions.prompt` defaults to `''`, `options` to four empty strings, and
  `correct_option_index` is nullable. Publish validation enforces completeness.
- `run_answers.question_id` cascades on delete, so a draft question can be deleted
  after a test play. Published questions can never be deleted, so real answers are
  never lost.

## The creator's own runs

The creator's runs, including draft test plays, are excluded from everything: quiz
counters, `quiz_user_stats`, the sidebar, My plays and all Studio analytics.

## Portability (PostgreSQL and SQLite)

- Search uses `lower(column) LIKE lower(?)`, because `LIKE` is case-sensitive on
  PostgreSQL but not on SQLite.
- Suggestions: one SQL query gives the candidates with their cached columns. The
  score and the cap of 3 per creator are applied in PHP, which avoids `log10`
  being missing on SQLite.
- Suggestions exclude the viewer's own quizzes. For guests, "not passed" means no
  `passed` run with their `guest_token`.

## Smaller defaults

| Topic                | Decision                                                                                                                                                         |
| -------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Starter-kit settings | Starter-kit settings and dashboard removed. A small Settings page holds the theme (System, Light, Dark) and sound, saved in the browser.                         |
| Local sign-in        | Google only, even locally. There is no dev shortcut, so signed-in flows need a Google OAuth client (see README).                                                 |
| Explore paging       | 24 per page, ties broken by `id desc`.                                                                                                                           |
| Unique players       | Each guest token counts as one player in totals. Guests share a single row in the per-player table.                                                              |
| Run-start rate limit | 30/min per user. Guests get two limits, 30/min per token and 30/min per IP.                                                                                      |
| Duplicate            | The copy's title gets the suffix " (copy)". Visibility is chosen again on publish.                                                                               |
| Vote button          | Hidden on unlisted quizzes. Disabled on your own quiz.                                                                                                           |
| Status codes         | A draft opened by anyone but its creator returns `404`. An unpublished quiz shows "This quiz is no longer available". A request to a finished run returns `409`. |
| Sound                | The game loop starts on the Start click, because browsers block autoplay before it.                                                                              |
| Docker               | `docker.md` is not in the repo. The Compose setup follows PRD §2 and is documented in the README.                                                                |
| Seed data            | The official Vocab Rush account with ten published, listed quizzes (Strict and Casual), playable as a guest without OAuth.                                       |
| Guest sidebar        | Left out. Guests get Explore at full width, with **Sign in with Google** in the top bar, so the first screen is about playing.                                   |
