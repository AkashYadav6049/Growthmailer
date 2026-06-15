<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;

class EmailFinderService
{
    private const MAX_PAGES = 20;
    private const TIMEOUT_SECONDS = 8;
    private const MAX_HTML_BYTES = 1048576;

    private array $lastFetch = [];

    public function findContacts(string $websiteUrl, bool $includePhones = false): array
    {
        $websiteUrl = $this->normalizeUrl($websiteUrl);
        $this->validatePublicUrl($websiteUrl);

        $domain = $this->extractDomain($websiteUrl);
        if (! $domain) {
            throw new InvalidArgumentException('Enter a valid public company website URL.');
        }

        $queue = $this->buildCandidateUrls($websiteUrl);
        $visited = [];
        $emailSources = [];
        $phoneSources = [];
        $crawledPages = [];

        while ($queue && count($visited) < self::MAX_PAGES) {
            $url = array_shift($queue);
            $keyedUrl = rtrim(strtolower($url), '/');

            if (isset($visited[$keyedUrl])) {
                continue;
            }

            $visited[$keyedUrl] = true;

            try {
                $html = $this->fetchPage($url);
                $meta = $this->lastFetch + ['url' => $url, 'status' => 'skipped'];
                $crawledPages[] = $meta;

                if (! $html) {
                    continue;
                }

                $sourceUrl = $meta['final_url'] ?? $url;
                $emailMatches = $this->extractEmailMatches($html);
                $phoneMatches = $includePhones ? $this->extractPhoneMatches($html) : [];
                $pageEmails = [];
                $pagePhones = [];

                foreach ($emailMatches as $match) {
                    $email = $match['email'];
                    $key = strtolower($email);
                    $emailSources[$key]['email'] = $emailSources[$key]['email'] ?? $email;
                    $emailSources[$key]['sources'][] = $sourceUrl;
                    $emailSources[$key]['extraction_types'][] = $match['extraction_type'];
                    $emailSources[$key]['nearby_texts'][] = $match['nearby_text'];
                    $pageEmails[$key] = $email;
                }

                foreach ($phoneMatches as $match) {
                    $phone = $match['phone'];
                    $key = $this->phoneKey($phone);
                    $phoneSources[$key]['phone'] = $phoneSources[$key]['phone'] ?? $phone;
                    $phoneSources[$key]['sources'][] = $sourceUrl;
                    $phoneSources[$key]['nearby_texts'][] = $match['nearby_text'];
                    $pagePhones[$key] = $phone;
                }

                if ($this->isHomeUrl($sourceUrl)) {
                    foreach ($this->discoverInternalLinks($html, $sourceUrl) as $discoveredUrl) {
                        if (count($queue) + count($visited) >= self::MAX_PAGES) {
                            break;
                        }

                        $discoveredKey = rtrim(strtolower($discoveredUrl), '/');
                        if (! isset($visited[$discoveredKey]) && ! in_array($discoveredUrl, $queue, true)) {
                            $queue[] = $discoveredUrl;
                        }
                    }
                }

                $crawledPages[array_key_last($crawledPages)] = array_merge($meta, [
                    'emails_found_count' => count($pageEmails),
                    'phones_found_count' => count($pagePhones),
                    'normal_emails_found' => count(array_filter($emailMatches, fn ($match) => $match['extraction_type'] === 'normal')),
                    'obfuscated_emails_found' => count(array_filter($emailMatches, fn ($match) => $match['extraction_type'] === 'obfuscated')),
                    'unique_emails_found' => array_values($pageEmails),
                    'unique_phones_found' => array_values($pagePhones),
                ]);
            } catch (\Throwable $e) {
                $crawledPages[] = [
                    'url' => $url,
                    'status' => 'failed',
                    'emails_found_count' => 0,
                    'phones_found_count' => 0,
                    'error' => Str::limit($e->getMessage(), 180),
                ];
            }
        }

        $emailsWithSources = array_values(array_map(function (array $item) {
            $item['sources'] = array_values(array_unique($item['sources']));
            $item['extraction_types'] = array_values(array_unique($item['extraction_types'] ?? ['normal']));
            $item['nearby_texts'] = array_values(array_unique(array_filter($item['nearby_texts'] ?? [])));
            $item['source_page'] = $item['sources'][0] ?? null;
            $item['nearby_text'] = $item['nearby_texts'][0] ?? null;

            return $item;
        }, $emailSources));

        $phonesWithSources = array_values(array_map(function (array $item) {
            $item['sources'] = array_values(array_unique($item['sources']));
            $item['nearby_texts'] = array_values(array_unique(array_filter($item['nearby_texts'] ?? [])));
            $item['source_page'] = $item['sources'][0] ?? null;
            $item['nearby_text'] = $item['nearby_texts'][0] ?? null;

            return $item;
        }, $phoneSources));

        $categorizedEmails = $this->categorizeEmails($emailsWithSources, $domain);
        $categorizedPhones = $includePhones ? $this->categorizePhones($phonesWithSources) : null;
        $bestEmail = $this->pickBestEmail($categorizedEmails);

        return [
            'website_url' => $websiteUrl,
            'domain' => $domain,
            'status' => 'completed',
            'best_email' => $bestEmail['email'] ?? null,
            'best_email_type' => $bestEmail['category'] ?? null,
            'confidence' => $bestEmail['confidence'] ?? null,
            'found_emails' => array_values(array_map(fn ($item) => $item['email'], $emailsWithSources)),
            'categorized_emails' => $categorizedEmails,
            'found_phones' => $includePhones ? array_values(array_map(fn ($item) => $item['phone'], $phonesWithSources)) : null,
            'categorized_phones' => $categorizedPhones,
            'crawled_pages' => $crawledPages,
            'source_pages' => [
                'emails' => $emailsWithSources,
                'phones' => $includePhones ? $phonesWithSources : [],
            ],
            'error_message' => null,
        ];
    }

    public function normalizeUrl(string $url): string
    {
        $url = trim($url);

        if (! Str::startsWith(strtolower($url), ['http://', 'https://'])) {
            $url = 'https://' . $url;
        }

        $parts = parse_url($url);
        if (empty($parts['scheme']) || empty($parts['host'])) {
            throw new InvalidArgumentException('Enter a valid website URL.');
        }

        $path = $parts['path'] ?? '/';

        return strtolower($parts['scheme']) . '://' . strtolower($parts['host']) . rtrim($path, '/') . (! empty($parts['query']) ? '?' . $parts['query'] : '');
    }

    public function extractDomain(?string $input): ?string
    {
        if (! $input) {
            return null;
        }

        $value = trim(strtolower($input));
        $value = preg_replace('/^mailto:/', '', $value);

        if (str_contains($value, '@')) {
            $value = substr(strrchr($value, '@'), 1);
        }

        if (! str_starts_with($value, 'http://') && ! str_starts_with($value, 'https://')) {
            $value = 'https://' . $value;
        }

        $host = parse_url($value, PHP_URL_HOST) ?: parse_url($value, PHP_URL_PATH);
        $host = preg_replace('/^www\./', '', (string) $host);
        $host = trim($host, " \t\n\r\0\x0B/");

        return filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) ? $host : null;
    }

    public function validatePublicUrl(string $url): void
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true) || ! $host) {
            throw new InvalidArgumentException('Only public http and https URLs are allowed.');
        }

        if (in_array($host, ['localhost', '127.0.0.1', '0.0.0.0'], true) || str_ends_with($host, '.localhost')) {
            throw new InvalidArgumentException('Localhost URLs are not allowed.');
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : gethostbynamel($host);
        if (! $ips) {
            throw new InvalidArgumentException('Could not resolve the website host.');
        }

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new InvalidArgumentException('Private, reserved, and link-local hosts are not allowed.');
            }

            if ($ip === '169.254.169.254' || str_starts_with($ip, '169.254.')) {
                throw new InvalidArgumentException('Metadata and link-local hosts are not allowed.');
            }
        }
    }

    public function buildCandidateUrls(string $baseUrl): array
    {
        $parts = parse_url($baseUrl);
        $origin = strtolower($parts['scheme']) . '://' . strtolower($parts['host']);
        $paths = [
            '/',
            '/contact',
            '/contact-us',
            '/career',
            '/careers',
            '/jobs',
            '/join-us',
            '/about',
            '/about-us',
            '/team',
            '/privacy-policy',
            '/terms',
            '/support',
            '/help',
            '/sales',
            '/partners',
            '/media',
            '/press',
        ];

        $candidateUrls = [$baseUrl];
        foreach ($paths as $path) {
            $candidateUrls[] = $origin . $path;
        }

        return array_slice(array_values(array_unique($candidateUrls)), 0, self::MAX_PAGES);
    }

    public function fetchPage(string $url): ?string
    {
        $this->lastFetch = ['url' => $url, 'status' => 'skipped'];

        if ($this->isPrivatePath($url)) {
            $this->lastFetch['status'] = 'skipped_private';
            return null;
        }

        $this->validatePublicUrl($url);
        $response = Http::timeout(self::TIMEOUT_SECONDS)
            ->withHeaders(['User-Agent' => 'OutreachCRM Email Phone Finder/1.0'])
            ->withOptions(['allow_redirects' => false])
            ->get($url);

        if ($response->redirect()) {
            $location = $response->header('Location');
            $redirectUrl = $this->resolveRedirectUrl($url, $location);

            if (! $redirectUrl || $this->isPrivatePath($redirectUrl)) {
                $this->lastFetch = ['url' => $url, 'status' => 'skipped_redirect'];
                return null;
            }

            $this->validatePublicUrl($redirectUrl);
            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->withHeaders(['User-Agent' => 'OutreachCRM Email Phone Finder/1.0'])
                ->withOptions(['allow_redirects' => false])
                ->get($redirectUrl);
            $this->lastFetch['final_url'] = $redirectUrl;
        }

        $status = $response->status();
        $contentType = strtolower($response->header('Content-Type', ''));
        $body = $response->body();
        $this->lastFetch = array_merge($this->lastFetch, [
            'status' => $status,
            'content_type' => $contentType,
            'bytes' => strlen($body),
        ]);

        if (! $response->successful()) {
            return null;
        }

        if ($contentType && ! str_contains($contentType, 'text/html') && ! str_contains($contentType, 'application/xhtml')) {
            $this->lastFetch['status'] = 'skipped_non_html';
            return null;
        }

        if (strlen($body) > self::MAX_HTML_BYTES || $this->looksProtected($body)) {
            $this->lastFetch['status'] = strlen($body) > self::MAX_HTML_BYTES ? 'skipped_oversized' : 'skipped_protected';
            return null;
        }

        return $body;
    }

    public function extractEmails(string $html): array
    {
        return array_values(array_unique(array_map(fn ($match) => $match['email'], $this->extractEmailMatches($html))));
    }

    public function normalizeObfuscatedEmails(string $text): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5);
        $text = preg_replace('/\s+/', ' ', $text);

        $text = preg_replace_callback(
            '/\b([a-z0-9._%+\-]{1,64})\s*(?:@|\[\s*at\s*\]|\(\s*at\s*\)|\{\s*at\s*\})\s*([a-z0-9\-]+(?:\s*(?:\.|\[\s*dot\s*\]|\(\s*dot\s*\)|\{\s*dot\s*\})\s*[a-z0-9\-]+)+)\b/i',
            fn (array $match) => $match[1] . '@' . preg_replace('/\s*(?:\.|\[\s*dot\s*\]|\(\s*dot\s*\)|\{\s*dot\s*\})\s*/i', '.', $match[2]),
            $text
        );

        $text = preg_replace_callback(
            '/\b([a-z0-9._%+\-]{1,64})\s+at\s+([a-z0-9\-]+(?:\s+dot\s+[a-z0-9\-]+)+)\b/i',
            fn (array $match) => $match[1] . '@' . preg_replace('/\s+dot\s+/i', '.', $match[2]),
            $text
        );

        return preg_replace('/\s+/', ' ', $text);
    }

    public function extractPhones(string $html, string $domain = null): array
    {
        return array_values(array_unique(array_map(fn ($match) => $match['phone'], $this->extractPhoneMatches($html))));
    }

    public function classifyEmail(string $email): string
    {
        $local = strtolower(Str::before($email, '@'));

        return match (true) {
            in_array($local, ['hr', 'careers', 'career', 'jobs', 'recruitment', 'talent', 'people'], true) => 'HR/Career',
            in_array($local, ['support', 'help', 'care', 'service'], true) => 'Support',
            in_array($local, ['sales', 'business', 'marketing', 'partnership', 'partnerships', 'partner'], true) => 'Sales/Marketing',
            in_array($local, ['info', 'contact', 'hello', 'admin'], true) => 'General',
            in_array($local, ['billing', 'accounts', 'finance', 'legal', 'compliance'], true) => 'Finance/Legal',
            in_array($local, ['media', 'press', 'pr'], true) => 'Media/PR',
            in_array($local, ['security', 'tech', 'dev', 'developer', 'api'], true) => 'Technical',
            preg_match('/^[a-z]+[._-][a-z]+$/', $local) === 1 => 'Person/Other',
            default => 'Other',
        };
    }

    public function classifyPhone(string $phone): string
    {
        return 'General';
    }

    public function scoreEmail(string $email, string $category, string $sourcePage, string $domain, ?string $nearbyText = null, int $sourceCount = 1): int
    {
        $score = 15;
        $source = strtolower($sourcePage);
        $nearby = strtolower((string) $nearbyText);

        if ($this->isOfficialDomainEmail($email, $domain)) {
            $score += 40;
        } elseif ($this->isFreeEmailDomain($email)) {
            $score -= 15;
        } else {
            $score -= 10;
        }

        if (in_array($category, ['HR/Career', 'Support', 'Sales/Marketing', 'General', 'Finance/Legal', 'Media/PR', 'Technical'], true)) {
            $score += 20;
        }

        if (Str::contains($source, ['contact', 'contact-us'])) {
            $score += 15;
        }

        if ($category === 'HR/Career' && Str::contains($source . ' ' . $nearby, ['career', 'careers', 'jobs', 'hr', 'recruitment'])) {
            $score += 20;
        }

        if ($category === 'Sales/Marketing' && Str::contains($source . ' ' . $nearby, ['sales', 'marketing', 'business', 'partner'])) {
            $score += 20;
        }

        if ($category === 'Support' && Str::contains($source . ' ' . $nearby, ['support', 'help', 'care', 'assistance'])) {
            $score += 20;
        }

        if ($sourceCount > 1) {
            $score += min(10, ($sourceCount - 1) * 5);
        }

        return max(1, min(100, $score));
    }

    public function scorePhone(string $phone, string $sourcePage, ?string $nearbyText = null, int $sourceCount = 1): int
    {
        $digits = preg_replace('/\D+/', '', $phone);
        $source = strtolower($sourcePage);
        $nearby = strtolower((string) $nearbyText);
        $score = strlen($digits) >= 10 ? 45 : 25;

        if (Str::contains($source, ['contact', 'contact-us'])) {
            $score += 25;
        }

        if (Str::contains($nearby, ['contact', 'call', 'phone', 'mobile', 'support', 'sales', 'whatsapp', 'assistance'])) {
            $score += 25;
        }

        if ($sourceCount > 1) {
            $score += min(15, ($sourceCount - 1) * 5);
        }

        if (! Str::contains($nearby . ' ' . $source, ['contact', 'call', 'phone', 'mobile', 'support', 'sales', 'whatsapp', 'help', 'career', 'hr'])) {
            $score -= 20;
        }

        return max(1, min(100, $score));
    }

    public function categorizeEmails(array $emailsWithSources, string $domain): array
    {
        $categorized = [];

        foreach ($emailsWithSources as $item) {
            $email = $item['email'];
            $sourcePage = $item['source_page'] ?? '';
            $category = $this->classifyEmail($email);
            $entry = [
                'email' => $email,
                'category' => $category,
                'confidence' => $this->scoreEmail($email, $category, $sourcePage, $domain, $item['nearby_text'] ?? null, count($item['sources'] ?? [])),
                'source_page' => $sourcePage,
                'sources' => $item['sources'] ?? [],
                'nearby_text' => $item['nearby_text'] ?? null,
                'nearby_texts' => $item['nearby_texts'] ?? [],
                'extraction_types' => $item['extraction_types'] ?? ['normal'],
                'official_domain_match' => $this->isOfficialDomainEmail($email, $domain),
            ];

            $categorized[$category][] = $entry;
        }

        foreach ($categorized as &$items) {
            usort($items, fn ($a, $b) => $b['confidence'] <=> $a['confidence']);
        }

        return $categorized;
    }

    public function categorizePhones(array $phonesWithSources): array
    {
        $categorized = [];

        foreach ($phonesWithSources as $item) {
            $phone = $item['phone'];
            $sourcePage = $item['source_page'] ?? '';
            $category = $this->classifyPhoneByNearby($item['nearby_texts'] ?? [], $sourcePage);
            $entry = [
                'phone' => $phone,
                'category' => $category,
                'confidence' => $this->scorePhone($phone, $sourcePage, $item['nearby_text'] ?? null, count($item['sources'] ?? [])),
                'source_page' => $sourcePage,
                'sources' => $item['sources'] ?? [],
                'nearby_text' => $item['nearby_text'] ?? null,
                'nearby_texts' => $item['nearby_texts'] ?? [],
            ];

            $categorized[$category][] = $entry;
        }

        foreach ($categorized as &$items) {
            usort($items, fn ($a, $b) => $b['confidence'] <=> $a['confidence']);
        }

        return $categorized;
    }

    public function pickBestEmail(array $categorizedEmails): ?array
    {
        $all = [];
        foreach ($categorizedEmails as $items) {
            $all = array_merge($all, $items);
        }

        if (! $all) {
            return null;
        }

        usort($all, fn ($a, $b) => $b['confidence'] <=> $a['confidence']);

        return $all[0];
    }

    public function isOfficialDomainEmail(string $email, string $domain): bool
    {
        $emailDomain = strtolower(Str::after($email, '@'));
        $domain = preg_replace('/^www\./', '', strtolower($domain));

        return $emailDomain === $domain || str_ends_with($emailDomain, '.' . $domain);
    }

    public function generateEmails(string $domain, string $type = 'general'): array
    {
        $jobEmails = ['careers', 'jobs', 'recruitment', 'hiring', 'talent', 'hr', 'people', 'info', 'contact'];
        $generalEmails = ['info', 'contact', 'hello', 'sales', 'business', 'partnerships', 'support'];
        $restaurantEmails = ['info', 'contact', 'booking', 'events', 'manager', 'hello'];
        $clinicEmails = ['info', 'contact', 'appointments', 'admin', 'hello'];
        $prefixes = match ($type) {
            'job' => $jobEmails,
            'restaurant' => $restaurantEmails,
            'clinic' => $clinicEmails,
            default => $generalEmails,
        };

        return array_map(fn ($prefix) => "{$prefix}@{$domain}", $prefixes);
    }

    public function hasMxRecord(string $domain): bool
    {
        return checkdnsrr($domain, 'MX');
    }

    public function autoFind(?string $companyWebsite, string $type = 'general'): array
    {
        $domain = $this->extractDomain($companyWebsite);

        if (! $domain) {
            return [
                'domain' => null,
                'mxFound' => false,
                'selectedEmail' => null,
                'confidence' => 'Invalid Domain',
                'note' => 'Enter a valid public company website or domain.',
                'suggestedEmails' => [],
            ];
        }

        $suggestedEmails = $this->generateEmails($domain, $type);
        $mxFound = $this->hasMxRecord($domain);

        return [
            'domain' => $domain,
            'mxFound' => $mxFound,
            'selectedEmail' => $mxFound ? $suggestedEmails[0] : null,
            'confidence' => $mxFound ? 'Domain Verified' : 'No MX Found',
            'note' => $mxFound
                ? 'Domain can receive email but mailbox is not fully verified'
                : 'Domain does not have MX records.',
            'suggestedEmails' => $suggestedEmails,
        ];
    }

    private function extractEmailMatches(string $html): array
    {
        $versions = $this->textVersions($html);
        $matches = [];

        foreach (['raw', 'decoded', 'visible', 'normalized_visible'] as $version) {
            foreach ($this->matchEmails($versions[$version]) as $email) {
                $matches[strtolower($email)] = [
                    'email' => $email,
                    'extraction_type' => 'normal',
                    'nearby_text' => $this->nearbyText($versions[$version], $email),
                ];
            }
        }

        foreach ($this->matchEmails($versions['deobfuscated']) as $email) {
            $key = strtolower($email);
            if (isset($matches[$key])) {
                continue;
            }

            $matches[$key] = [
                'email' => $email,
                'extraction_type' => 'obfuscated',
                'nearby_text' => $this->nearbyText($versions['deobfuscated'], $email),
            ];
        }

        return array_values($matches);
    }

    private function matchEmails(string $text): array
    {
        preg_match_all('/\b[A-Z0-9._%+\-]+@[A-Z0-9](?:[A-Z0-9\-]{0,61}[A-Z0-9])?(?:\.[A-Z0-9](?:[A-Z0-9\-]{0,61}[A-Z0-9])?)+\b/i', $text, $matches);

        $emails = [];
        foreach ($matches[0] ?? [] as $email) {
            $email = strtolower(trim($email, " \t\n\r\0\x0B.,;:()[]<>\"'"));
            if (filter_var($email, FILTER_VALIDATE_EMAIL) && ! $this->isAssetLikeEmail($email)) {
                $emails[$email] = $email;
            }
        }

        return array_values($emails);
    }

    private function extractPhoneMatches(string $html): array
    {
        $text = $this->textVersions($html)['normalized_visible'];
        preg_match_all('/(?<![\w.])(?:\+\d{1,3}[\s.\-]?)?(?:\(?\d{2,5}\)?[\s.\-]?)?\d{3,5}[\s.\-]?\d{4,6}(?![\w.])/', $text, $matches);

        $phones = [];
        foreach ($matches[0] ?? [] as $phone) {
            $display = $this->displayPhone($phone);
            $digits = preg_replace('/\D+/', '', $display);

            if (! $this->isLikelyPhone($display)) {
                continue;
            }

            $phones[$this->phoneKey($display)] = [
                'phone' => $display,
                'nearby_text' => $this->nearbyText($text, $phone),
                'digits' => $digits,
            ];
        }

        return array_values($phones);
    }

    private function textVersions(string $html): array
    {
        $raw = $html;
        $decoded = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5);
        $visible = $this->visibleText($decoded);
        $normalizedVisible = preg_replace('/\s+/', ' ', $visible);

        return [
            'raw' => $raw,
            'decoded' => $decoded,
            'visible' => $visible,
            'normalized_visible' => $normalizedVisible,
            'deobfuscated' => $this->normalizeObfuscatedEmails($normalizedVisible),
        ];
    }

    private function visibleText(string $html): string
    {
        $html = preg_replace('/<(script|style|svg|noscript)\b[^>]*>.*?<\/\1>/is', ' ', $html);

        return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);
    }

    private function nearbyText(string $text, string $needle, int $radius = 90): string
    {
        $normalizedText = preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5));
        $position = stripos($normalizedText, trim($needle));

        if ($position === false) {
            return Str::limit(trim($normalizedText), 150, '');
        }

        $start = max(0, $position - $radius);

        return trim(Str::limit(substr($normalizedText, $start, strlen($needle) + ($radius * 2)), 150, ''));
    }

    private function displayPhone(string $phone): string
    {
        return trim(preg_replace('/\s+/', ' ', $phone), " \t\n\r\0\x0B.,;:");
    }

    private function phoneKey(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return substr($digits, -10);
        }

        return $digits;
    }

    private function isLikelyPhone(string $phone): bool
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (strlen($digits) < 7 || strlen($digits) > 15) {
            return false;
        }

        if (strlen($digits) === 6 || preg_match('/^0+$/', $digits)) {
            return false;
        }

        if (preg_match('/^(19|20)\d{2}$/', $digits)) {
            return false;
        }

        if (preg_match('/^\d{1,4}[-\/]\d{1,2}[-\/]\d{1,4}$/', $phone)) {
            return false;
        }

        return true;
    }

    private function classifyPhoneByNearby(array $nearbyTexts, string $sourcePage): string
    {
        $haystack = strtolower($sourcePage . ' ' . implode(' ', $nearbyTexts));
        $types = [];

        if (Str::contains($haystack, ['whatsapp', 'wa.me'])) {
            $types[] = 'WhatsApp';
        }

        if (Str::contains($haystack, ['sales', 'business', 'demo'])) {
            $types[] = 'Sales';
        }

        if (Str::contains($haystack, ['support', 'customer support', 'assistance', 'help'])) {
            $types[] = 'Support';
        }

        if (Str::contains($haystack, ['career', 'careers', 'hr', 'jobs', 'recruitment'])) {
            $types[] = 'HR/Career';
        }

        return $types ? implode('/', array_values(array_unique($types))) : 'General';
    }

    private function discoverInternalLinks(string $html, string $baseUrl): array
    {
        preg_match_all('/<a\b[^>]*href=["\']([^"\']+)["\']/i', $html, $matches);
        $links = [];
        $baseHost = strtolower(parse_url($baseUrl, PHP_URL_HOST) ?: '');

        foreach ($matches[1] ?? [] as $href) {
            $url = $this->resolveRedirectUrl($baseUrl, html_entity_decode($href, ENT_QUOTES | ENT_HTML5));
            if (! $url || $this->isPrivatePath($url)) {
                continue;
            }

            $host = strtolower(parse_url($url, PHP_URL_HOST) ?: '');
            $path = strtolower(parse_url($url, PHP_URL_PATH) ?: '');

            if ($host !== $baseHost || ! Str::contains($path, ['contact', 'career', 'careers', 'jobs', 'about', 'support', 'help', 'sales', 'partner', 'privacy', 'terms'])) {
                continue;
            }

            $links[] = strtok($url, '#');
        }

        return array_values(array_unique($links));
    }

    private function isHomeUrl(string $url): bool
    {
        $path = trim(parse_url($url, PHP_URL_PATH) ?: '/', '/');

        return $path === '';
    }

    private function resolveRedirectUrl(string $fromUrl, ?string $location): ?string
    {
        if (! $location || Str::startsWith($location, ['mailto:', 'tel:', 'javascript:', '#'])) {
            return null;
        }

        if (Str::startsWith($location, ['http://', 'https://'])) {
            return $location;
        }

        $parts = parse_url($fromUrl);
        if (! $parts || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        if (Str::startsWith($location, '/')) {
            return $parts['scheme'] . '://' . $parts['host'] . $location;
        }

        $path = $parts['path'] ?? '/';
        $basePath = rtrim(Str::beforeLast($path, '/'), '/');

        return $parts['scheme'] . '://' . $parts['host'] . $basePath . '/' . $location;
    }

    private function isPrivatePath(string $url): bool
    {
        $path = strtolower(parse_url($url, PHP_URL_PATH) ?: '');

        return Str::contains($path, [
            '/login',
            '/signin',
            '/sign-in',
            '/register',
            '/account',
            '/dashboard',
            '/admin',
            '/wp-admin',
            '/cart',
            '/checkout',
        ]);
    }

    private function looksProtected(string $body): bool
    {
        $sample = strtolower(substr($body, 0, 20000));

        return Str::contains($sample, [
            'cf-chl',
            'cloudflare',
            'captcha',
            'recaptcha',
            'access denied',
            'enable javascript and cookies',
        ]);
    }

    private function isFreeEmailDomain(string $email): bool
    {
        $domain = strtolower(Str::after($email, '@'));

        return in_array($domain, [
            'gmail.com',
            'yahoo.com',
            'outlook.com',
            'hotmail.com',
            'live.com',
            'icloud.com',
            'aol.com',
        ], true);
    }

    private function isAssetLikeEmail(string $email): bool
    {
        $domain = strtolower(Str::after($email, '@'));

        return Str::endsWith($domain, ['.png', '.jpg', '.jpeg', '.gif', '.webp', '.svg', '.css', '.js']);
    }
}
