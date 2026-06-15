@extends('layouts.app')

@section('title', 'Docs / Flow')

@section('content')
<div class="alert alert-warning">
    Send only to legitimate, public, or permission-based contacts. Avoid spam. Free email checks verify only domain MX records and do not prove that a mailbox exists.
</div>

<div class="row g-3">
    <div class="col-lg-3">
        <div class="bg-white border rounded-2 p-3 position-sticky" style="top: 1rem;">
            <h2 class="h6">Modules</h2>
            <div class="list-group list-group-flush">
                @foreach(['flow' => 'Full Flow', 'tenant' => 'Tenant SaaS', 'leads' => 'Leads', 'finder' => 'Email Finder', 'templates' => 'Templates + AI', 'builder' => 'Dynamic Builder', 'assets' => 'Assets', 'campaigns' => 'Campaigns', 'automation' => 'Automation', 'inbox' => 'Inbox + Replies', 'settings' => 'Settings', 'payloads' => 'Payloads', 'ops' => 'Commands'] as $id => $label)
                    <a class="list-group-item list-group-item-action px-0" href="#{{ $id }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <section id="flow" class="bg-white border rounded-2 p-3 mb-3">
            <h2 class="h5">Full Product Flow</h2>
            <ol class="mb-0">
                <li>Create tenant and assign plan.</li>
                <li>Add tenant SMTP, IMAP, and optional AI settings.</li>
                <li>Import or create permission-based leads.</li>
                <li>Use free company email finder only for role-based public company emails.</li>
                <li>Create templates in Free mode or optional AI mode.</li>
                <li>Upload marketing assets for email headers or campaign creatives.</li>
                <li>Create campaign, select leads, select optional automation sequence, then queue sending.</li>
                <li>Queue worker sends emails with unsubscribe footer and respects SMTP/plan limits.</li>
                <li>Scheduler runs automations and IMAP reply/bounce checks.</li>
                <li>Replies mark leads as Replied and stop active automations.</li>
                <li>Bounce notices mark leads as No Email Found and stop active automations.</li>
                <li>Admin can generate AI reply draft, review it, then send manually.</li>
            </ol>
        </section>

        <section id="tenant" class="bg-white border rounded-2 p-3 mb-3">
            <h2 class="h5">Tenant SaaS</h2>
            <p>Every tenant owns its own leads, campaigns, templates, settings, assets, automations, inbox emails, drafts, and usage. Tenant detection checks logged-in user mapping, subdomain, `x-tenant-id`, session `tenant_id`, then the default tenant.</p>
            <pre class="bg-light border rounded-2 p-3"><code>Header example:
x-tenant-id: 1</code></pre>
        </section>

        <section id="leads" class="bg-white border rounded-2 p-3 mb-3">
            <h2 class="h5">Leads</h2>
            <p>Create/import tenant-scoped leads, filter by status/category/source, mark activity, start/stop automation, and export CSV.</p>
            <pre class="bg-light border rounded-2 p-3"><code>{
  "name": "Akash",
  "company": "Acme Clinic",
  "title": "Manager",
  "website": "https://example.com",
  "email": "Akashayadav6049@gmail.com",
  "category": "Clinic",
  "source": "Public website",
  "tags": ["clinic", "appointment"]
}</code></pre>
        </section>

        <section id="finder" class="bg-white border rounded-2 p-3 mb-3">
            <h2 class="h5">Free Company Email Finder</h2>
            <p>Input a company website/domain and type. The service extracts domain, generates role-based public addresses, checks MX records, and saves suggestions. It never scrapes LinkedIn and does not find private personal emails.</p>
            <pre class="bg-light border rounded-2 p-3"><code>POST /dashboard/outreach/auto-find-email-free
{
  "companyWebsite": "https://example.com",
  "type": "restaurant"
}</code></pre>
        </section>

        <section id="templates" class="bg-white border rounded-2 p-3 mb-3">
            <h2 class="h5">Templates + AI</h2>
            <p>Free mode always works without API keys. AI mode uses active encrypted AI setting. If AI fails or plan/API limit is reached, it falls back to static templates with a warning.</p>
            <pre class="bg-light border rounded-2 p-3"><code>POST /dashboard/outreach/generate-template
{
  "mode": "ai",
  "type": "restaurant_offer",
  "senderName": "Akash",
  "senderCompany": "GrowthMailer",
  "company": "Urban Diner",
  "leadName": "Owner",
  "service": "social media campaign",
  "offer": "weekday lunch promotion",
  "tone": "friendly",
  "language": "English",
  "businessType": "restaurant"
}</code></pre>
        </section>

        <section id="builder" class="bg-white border rounded-2 p-3 mb-3">
            <h2 class="h5">Dynamic Template Builder</h2>
            <p>Dynamic Template Builder allows admin users to create any type of marketing or transactional template without coding.</p>
            <p>Admin can create templates for education/course promotion, password reset or transactional email, feedback email, real estate promotion, SaaS upgrade campaign, restaurant marketing, ecommerce promotion, WhatsApp campaigns, SMS templates, web/landing pages, and custom business templates.</p>
            <p>Admin can customize template name, category, channel, logo, banner image, heading, body content, CTA button text, CTA button link, variables, footer, social links, raw HTML, CSS, future design JSON, and status.</p>
            <p class="mb-0">Main message: Our platform can create any type of professional template for any business. Whether it is an education campaign, password reset email, customer feedback email, real estate ad, SaaS upgrade email, restaurant offer, ecommerce promotion, or WhatsApp automation message, admin can design, preview, edit, and send templates from one dashboard.</p>
        </section>

        <section id="assets" class="bg-white border rounded-2 p-3 mb-3">
            <h2 class="h5">Marketing Assets</h2>
            <p>Upload images, banners, posters, logos, product images, offer creatives, social posts, email headers, and WhatsApp creatives. Files save under tenant-specific public storage.</p>
            <pre class="bg-light border rounded-2 p-3"><code>multipart/form-data
title=Festival Offer Banner
type=banner
category=Festival
tags=diwali,offer
image=@banner.webp</code></pre>
        </section>

        <section id="campaigns" class="bg-white border rounded-2 p-3 mb-3">
            <h2 class="h5">Campaigns</h2>
            <p>Campaigns select leads, optional header asset, optional automation sequence, schedule/send, pause/resume, and update delivery counters. Sending excludes unsubscribed leads and adds unsubscribe footer.</p>
            <pre class="bg-light border rounded-2 p-3"><code>{
  "name": "Clinic Follow-up Campaign",
  "type": "clinic_campaign",
  "subject": "Helping with appointment reminders",
  "body": "Hi, sharing a practical idea...",
  "header_asset_id": 4,
  "automation_sequence_id": 2,
  "lead_ids": [10, 11, 12]
}</code></pre>
        </section>

        <section id="automation" class="bg-white border rounded-2 p-3 mb-3">
            <h2 class="h5">Automation</h2>
            <p>Automation sends limited follow-ups only. It stops when lead replies, unsubscribes, converts, closes, is rejected, or automation completes max steps.</p>
            <pre class="bg-light border rounded-2 p-3"><code>{
  "name": "3 Step Follow-up",
  "max_steps": 3,
  "stop_on_reply": true,
  "steps": [
    {"step_order": 1, "delay_days": 0, "subject": "Intro", "body": "..."},
    {"step_order": 2, "delay_days": 3, "subject": "Following up", "body": "..."},
    {"step_order": 3, "delay_days": 5, "subject": "Last follow-up", "body": "..."}
  ]
}</code></pre>
        </section>

        <section id="inbox" class="bg-white border rounded-2 p-3 mb-3">
            <h2 class="h5">Inbox + Reply Drafts</h2>
            <p>IMAP checks the admin-connected mailbox only. Matching reply sender to lead email marks lead as Replied and stops automations. Delivery failure and mailer-daemon messages are treated as bounces when they mention a lead email; the lead is marked No Email Found and active automations stop. AI replies are drafts only; admin must review and click send.</p>
            <pre class="bg-light border rounded-2 p-3"><code>Reply draft flow:
1. IMAP command saves incoming email.
2. Admin clicks Generate AI Reply Draft.
3. Draft is saved with status Draft.
4. Admin reviews and clicks Send Manual Reply.

Free verification flow:
1. Generate role emails.
2. MX check domain.
3. Send low-volume permission-based campaign.
4. IMAP checks replies and bounces.
5. Reply -> lead status Replied.
6. Bounce -> lead status No Email Found.</code></pre>
        </section>

        <section id="settings" class="bg-white border rounded-2 p-3 mb-3">
            <h2 class="h5">Settings</h2>
            <p>SMTP, IMAP, and AI API keys/passwords are encrypted. Existing secrets are never shown. Empty secret fields on update keep the old secret.</p>
            <pre class="bg-light border rounded-2 p-3"><code>Hostinger SMTP:
host=smtp.hostinger.com
port=465
encryption=ssl

Hostinger IMAP:
host=imap.hostinger.com
port=993
encryption=ssl
folder=INBOX</code></pre>
        </section>

        <section id="payloads" class="bg-white border rounded-2 p-3 mb-3">
            <h2 class="h5">Common Payload Rules</h2>
            <ul class="mb-0">
                <li>All `/dashboard/outreach/*` records are tenant-scoped.</li>
                <li>Use `x-tenant-id` for API-style calls if not using session tenant.</li>
                <li>Secrets: send only on create/update; they are encrypted and never returned.</li>
                <li>CSV import fields: name, company, title, website, linkedin_url, email, phone, category, source, status, notes, tags.</li>
                <li>AI output shape: `{"subject":"string","body":"string"}`.</li>
            </ul>
        </section>

        <section id="ops" class="bg-white border rounded-2 p-3 mb-3">
            <h2 class="h5">Setup Commands</h2>
            <pre class="bg-light border rounded-2 p-3 mb-0"><code>composer require webklex/laravel-imap
php artisan storage:link
php artisan migrate
php artisan queue:work
php artisan schedule:work

Hostinger cron:
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1</code></pre>
        </section>
    </div>
</div>
@endsection
