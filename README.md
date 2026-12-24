# Woordbank

Woordbank is a small web app for Russian speakers who learn English and Dutch.
Save words, pick new words from your notes, and practise them.
It runs only on your own computer.

You need Docker with Docker Compose. Nothing else.

## Start

```bash
cp .env.example .env
docker compose up
```

The first start takes a few minutes. It is ready when http://localhost:18473 opens.

On Linux, if your user id is not 1000, add your ids to `.env` before the first start:
`HOST_UID` (see `id -u`) and `HOST_GID` (see `id -g`).

## Load demo data

```bash
docker compose exec app php artisan db:seed
```

Then log in with `demo@example.com` and the password `password`.
You can run this again. It adds only what is missing and never deletes anything.

## Stop

Press `Ctrl+C`, or run:

```bash
docker compose down
```

Your words stay saved.

## Run the tests

```bash
docker compose exec app php artisan test
```

```bash
docker compose exec vite npm run typecheck
```

```bash
docker compose exec vite npm run build
```

The tests use their own database, `woordbank_testing`. They never touch your words.

## Add an API key

Without a key the app uses "Demo AI": simple ready answers that cost nothing.
For real answers, change these lines in `.env`:

```
AI_DRIVER=anthropic
ANTHROPIC_API_KEY=your-key
```

Then restart the app:

```bash
docker compose restart app
```

Every change in `.env` needs this restart. The key stays on the server. Never commit `.env`.

## Forgot your password?

The app does not send real emails. The reset link is written to `storage/logs/laravel.log`.

## Change the ports

The app uses these ports, only on `127.0.0.1`:

| Setting     | Port  | For             |
| ----------- | ----- | --------------- |
| `APP_PORT`  | 18473 | the app         |
| `VITE_PORT` | 15473 | scripts, styles |
| `DB_PORT`   | 25473 | the database    |

If a port is taken, choose another number in `.env` and run `docker compose up` again.

To open the database with your own tool, use host `127.0.0.1`, port `25473`, and `woordbank` as the database, user and password.

## Reset the database

> **Warning:** this deletes ALL your words, notes, accounts and results. You cannot undo it.

```bash
docker compose exec app php artisan migrate:fresh
```

After that, register again or load the demo data.
