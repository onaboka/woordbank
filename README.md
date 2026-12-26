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
The first time, also do the steps in [Set up the domain](#set-up-the-domain).
Then open https://woordbank.local

On Linux, if your user id is not 1000, add your ids to `.env` before the first start:
`HOST_UID` (see `id -u`) and `HOST_GID` (see `id -g`).

## Set up the domain

The app opens at https://woordbank.local. This name works only on your computer.
Do these steps once, in the project folder, after the first start. They ask for your password.

### 1. Add the name to your computer

```bash
grep -q 'woordbank\.local' /etc/hosts || printf '127.0.0.1 woordbank.local\n::1 woordbank.local\n' | sudo tee -a /etc/hosts
```

### 2. Trust the certificate

The app makes its own certificate on the first start: `docker/proxy/certs/woordbank.local.crt`.
Trust it, so the browser shows no warning. On macOS:

```bash
sudo security add-trusted-cert -d -r trustRoot -p ssl -k /Library/Keychains/System.keychain docker/proxy/certs/woordbank.local.crt
```

On Linux, import the file in your browser settings.

### 3. Check it

```bash
curl -I https://woordbank.local/login
```

You should see `200`. Quit your browser completely, open it again, and go to https://woordbank.local

### If it does not open

| Problem | What to do |
| --- | --- |
| "Server not found" or "Could not resolve host" | Do step 1. |
| "Connection refused" | Start the app: `docker compose up -d`. |
| "Not secure" or a certificate warning | Do step 2, then restart the browser. |
| Port 443 is taken | See [Change the ports](#change-the-ports). |

The certificate works only for this name and is valid for 800 days.
When it has expired, run `docker compose restart app`, then `docker compose restart proxy`, and do step 2 again.
Never share or commit the files in `docker/proxy/certs`.

## Load demo data

```bash
docker compose exec app php artisan db:seed
```

Then log in with `demo@example.com` and the password `password`.
You can run this again. It adds only what is missing and never deletes anything.

## Search in notes

Open "Notes" and use "Search in notes". It uses your vocabulary too: if you saved `huis` (plural `huizen`, translation "дом"),
each of these three words finds all notes with `huis` or `huizen`.
On the page of a word, "Find in notes" does the same.

## Dark theme

Click the moon at the top of the page to use the dark theme, and the sun to go back.
Before your first click, the app follows the setting of your computer.

## Export your words

Open your profile (the round picture at the top right) and go to "Export your words".
Choose English, Dutch or both, and CSV or JSON. Each language gets its own file.
In CSV, several sentences or tags of one word are separated by ` | `.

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
