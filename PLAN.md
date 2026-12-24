# Woordbank plan

A local web app to learn English and Dutch words from Russian.

- [x] 1. Docker, Laravel, Vue, a page that opens
- [x] 2. Authentication, layout and shared components
- [x] 3. Vocabulary, words and tags
- [ ] 4. AI service and notes
- [ ] 5. Practice, results and repetition
- [ ] 6. Seeder, responsive check, README and final check

## How it is built

- Laravel controllers stay thin. Rules live in form requests, access in policies, logic in `app/Services`.
- Inertia sends props to Vue pages in `resources/js/pages`. There is no separate API, only a few JSON routes for AI help and the duplicate check.
- `design/` is the visual source. Colours and fonts are theme tokens in `resources/css/app.css`.

## Main ideas

- **AI**: `Ai` (rate limit, validation, one retry) talks to an `AiDriver` (`fake` or `anthropic`).
- **Practice**: a round is made on the server. Each task has a `prompt` (sent to the browser) and a `solution` (never sent before the answer).
- **Repetition**: Leitner boxes 1 to 5 are columns on `words`.

## Differences from the design, on purpose

- The register screen has no "Translate words into" field: the app translates into Russian only.
- Removing a word asks first, so there is no "Undo".
- A word can have several tags, not one.
