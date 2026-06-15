# Laravel Outreach CRM & Campaign Manager

This project contains a Laravel 12 app with an Outreach CRM module that is compatible with the Laravel 10/11/12 application structure.

## Safety Rules

- Do not scrape LinkedIn.
- Do not collect private personal emails.
- Do not use paid APIs.
- Only generate role-based public company emails from a company domain.
- Bulk email must be for legitimate, public, or permission-based contacts only.
- Every campaign email automatically includes this unsubscribe footer: `If this is not relevant, please reply with Unsubscribe and I will not contact you again.`
- The free email check only verifies domain MX records. It does not guarantee that the specific mailbox exists.

## Artisan Commands Used To Create The Base App

```bash
composer create-project laravel/laravel .
php artisan migrate
```

The outreach module files were then added under:

- `database/migrations`
- `app/Models`
- `app/Services`
- `app/Http/Controllers`
- `app/Mail`
- `app/Jobs`
- `resources/views`
- `routes/web.php`

## Setup

1. Create a fresh MySQL database for this project only:

```sql
CREATE DATABASE growthmailer CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Configure the database in `.env`.

For MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=growthmailer
DB_USERNAME=root
DB_PASSWORD=
QUEUE_CONNECTION=database
```

For PostgreSQL:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=growthmailer
DB_USERNAME=postgres
DB_PASSWORD=
QUEUE_CONNECTION=database
```

3. Run migrations.

```bash
php artisan migrate
php artisan db:seed
```

4. Start the app.

```bash
php artisan serve
```

5. Start the queue worker in a second terminal.

```bash
php artisan queue:work
```

6. Open the CRM.

```text
http://127.0.0.1:8000/outreach
```

## Hostinger SMTP Notes

Add or update SMTP settings from `Outreach CRM > SMTP Settings`.

Typical Hostinger values:

```text
Mailer: smtp
Host: smtp.hostinger.com
Port: 465
Encryption: ssl
Username: your full email address
Password: your mailbox password
From Address: your full email address
From Name: your sender name
Daily Send Limit: 20-50 to start
Send Delay Seconds: 30 or higher
```

Passwords are encrypted with Laravel `Crypt` before saving and are never shown in plain text in the UI.

## Hostinger IMAP Notes

Incoming mailbox settings can be managed from:

```text
http://127.0.0.1:8000/outreach/settings/imap
```

Typical Hostinger IMAP values:

```text
IMAP Host: imap.hostinger.com
IMAP Port: 993
IMAP Encryption: ssl
IMAP Username: Akashayadav6049@gmail.com
IMAP Password: your mailbox password
Sync Limit: 50
```

Equivalent `.env` reference values, if you also want them documented locally:

```env
IMAP_HOST=imap.hostinger.com
IMAP_PORT=993
IMAP_ENCRYPTION=ssl
IMAP_USERNAME=Akashayadav6049@gmail.com
IMAP_PASSWORD=your_password
```

The app stores IMAP settings in the database so a SaaS-style admin can manage inbox credentials from the UI. IMAP passwords are encrypted with Laravel `Crypt` and are never shown in plain text after saving.

## Automations And Reply Detection

Create follow-up sequences from:

```text
http://127.0.0.1:8000/outreach/automations
```

Attach a sequence when creating a campaign, or start/stop automation directly from the Leads table.

Automation commands:

```bash
php artisan outreach:run-email-automations
php artisan outreach:check-incoming-replies
```

Laravel 11/12 scheduling is registered in `routes/console.php`:

```php
Schedule::command('outreach:run-email-automations')->everyThirtyMinutes();
Schedule::command('outreach:check-incoming-replies')->everyFifteenMinutes();
```

Run the scheduler in production:

```bash
php artisan schedule:work
```

Incoming replies appear at:

```text
http://127.0.0.1:8000/outreach/inbox
```

Reply detection uses the connected admin mailbox only, stores minimal metadata, marks matched leads as `Replied`, and stops active automations for that lead. AI reply drafts are drafts only; an admin must review and click send.

## Optional AI Template Generation

AI is optional. The template generator works without any API key by using local Laravel string templates.

To enable AI templates, open:

```text
http://127.0.0.1:8000/outreach/settings/ai
```

Supported provider values:

```text
openai
gemini
claude
custom
```

Example OpenAI-compatible setting:

```text
Provider: openai
Model: gpt-4o-mini
Base URL: https://api.openai.com/v1/chat/completions
```

Example Gemini setting:

```text
Provider: gemini
Model: gemini-2.0-flash
Base URL: https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent
```

Example Claude setting:

```text
Provider: claude
Model: claude-3-5-haiku-latest
Base URL: https://api.anthropic.com/v1/messages
```

AI API keys are encrypted with Laravel `Crypt`, never shown after saving, and decrypted only inside `AiTemplateService` while making a provider request. If AI is missing, over the daily limit, or fails, generation automatically falls back to the free static templates.
