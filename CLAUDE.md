# Woordbank

Local web app: Russian speakers learn English and Dutch words.
Laravel 13, PostgreSQL 18, Inertia, Vue 3 + TypeScript, Tailwind 4, Vite. Only local, no deployment, no CI.

## Commands

Run everything in the containers, never on the host.

```bash
docker compose up -d                                  # start: https://woordbank.local
docker compose exec app php artisan test              # tests (database woordbank_testing)
docker compose exec app vendor/bin/pint               # PHP code style
docker compose exec vite npm run typecheck            # TypeScript
docker compose exec vite npm run build                # production build
docker compose exec app php artisan db:seed           # demo data, safe to repeat
docker compose restart app                            # needed after every change in .env
```

## Docker safety rules

Other Docker projects run on this computer. They are not ours.

- Never stop, restart, change or remove containers, images, volumes or networks of other projects.
- Manage containers only with `docker compose` from this directory.
- Never run: `docker system prune`, `docker container/image/volume/network/builder prune`, `docker stop`, `docker kill`, `docker rm`, `docker rmi`, `docker volume rm`, `docker network rm`, `docker compose down --remove-orphans`. Never restart Docker or change its settings.
- Never run `docker compose down -v` or `migrate:fresh` on `woordbank_local`: it deletes the user's vocabulary. Ask first.
- Clean start test: only with `docker compose -p woordbank_test`, APP_PORT=18573, VITE_PORT=15573, DB_PORT=25573. Check first that the ports are free. `down -v` is allowed only for this project.
- `compose.yaml`: keep `name: woordbank_local`. No `container_name`, external networks or volumes, host network, or Docker socket. Bind ports to 127.0.0.1. Tag built images `woordbank_local-*`.
- Port taken? Choose another for Woordbank in `.env`, `.env.example` and README. Never stop something to free a port.

## Main decisions

- `design/` is the visual source. Do not edit it. Colours and fonts are tokens in `resources/css/app.css`.
- The address is https://woordbank.local. The `proxy` service (Caddy) is the only way in: APP_PORT (443) for the app, VITE_PORT for Vite. The certificate is made by `docker/app/start.sh`. The name in `/etc/hosts` and the trust need `sudo`, so the user does them (see README).
- Controllers are thin: form requests validate, policies check the owner (another user's record gives 404), services in `app/Services` do the work.
- No separate API. Inertia props, plus a few JSON routes for AI help and the duplicate check.
- AI: `Ai` handles the rate limit, one retry and schema validation, and calls an `AiDriver` (`fake` or `anthropic`). It uses Laravel's HTTP client, no SDK. User text is data, never instructions. Never log or commit the API key.
- If the AI fails, the answer stays in the field and does not count as wrong.
- A practice task has a `prompt` (sent to the browser) and a `solution` (never sent before the answer). All checking is on the server.
- The first answer to a task counts for the results and the Leitner box (1 to 5, columns on `words`). All answers are kept in `attempts`.
- Tests always use the fake AI and `woordbank_testing`. `tests/TestCase.php` stops if the database is another one.
- Profile photos are private files in `storage/app/private/photos`, shown only to their owner by `/profile/photo`. The browser makes them square and small before the upload.
- `native_language` on the profile is only information. The app still translates into Russian.
- Each note has one language (`en` or `nl`). It is empty only for old notes. The browser sorts and filters the notes list and remembers the choice in `localStorage`.
- In "Pick words", tapped words next to each other become one phrase with one card (`resources/js/lib/phrases.ts`). Punctuation, a split or an edit stops joining.
- A picked word that is already in the vocabulary only gets the new sentence (`SaveWord::pick`). The word itself does not change. The "Add word" form still refuses duplicates.
- Notes search (`NoteSearch`) looks for words that start with the text. It adds the word and plural of matching vocabulary words, also by their Russian translation.
- Themes: components use colour tokens only, never `bg-white` or a hex value. The dark values are in `resources/css/app.css` under `data-theme='dark'`. `text-link` is blue text, `bg-blue` is a background for white text, `bg-panel` is a large yellow area. Without a choice the theme follows the computer (`resources/js/lib/theme.ts`).
- Add a package only with a clear reason.
