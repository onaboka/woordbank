# Woordbank

Woordbank is a small web app who learn English and Dutch.
Save words, pick new words from your notes, and practise them.
It runs only on your own computer.

You need Docker with Docker Compose. Nothing else.

## Start

```bash
cp .env.example .env
docker compose up
```

The first start takes a few minutes.

Then do these two steps once. They ask for your Mac password.

1. Tell your computer where `woordbank.local` is:

```bash
printf '127.0.0.1 woordbank.local\n::1 woordbank.local\n' | sudo tee -a /etc/hosts
```

2. Trust the certificate, so the browser shows no warning:

```bash
sudo security add-trusted-cert -d -r trustRoot -p ssl -k /Library/Keychains/System.keychain docker/proxy/certs/woordbank.local.crt
```

Restart your browser and open https://woordbank.local

The certificate is made on your computer and works only for this name. It is valid for 800 days.
After that the app makes a new one when it starts, and you do step 2 again.
On Linux, step 2 is different: import the file in your browser settings.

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
| `APP_PORT`  | 443   | the app         |
| `VITE_PORT` | 15473 | scripts, styles |
| `DB_PORT`   | 25473 | the database    |

If a port is taken, choose another number in `.env` and run `docker compose up` again.
If `APP_PORT` is not 443, the address needs it too, for example `https://woordbank.local:8443`. Change `APP_URL` the same way.

To open the database with your own tool, use host `127.0.0.1`, port `25473`, and `woordbank` as the database, user and password.

## Reset the database

> **Warning:** this deletes ALL your words, notes, accounts and results. You cannot undo it.

```bash
docker compose exec app php artisan migrate:fresh
```

After that, register again or load the demo data.
