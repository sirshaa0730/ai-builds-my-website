<?php

namespace App\Modules\Sources\Services;

use App\Modules\Sources\Models\BusinessSource;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class SafeWebsiteFetcher
{
    private const int CONNECT_TIMEOUT_SECONDS = 5;

    private const int REQUEST_TIMEOUT_SECONDS = 10;

    private const int MAX_REDIRECTS = 3;

    private const int MAX_BODY_BYTES = 1_048_576; // 1 MB

    /**
     * @var list<string>
     */
    private const array ALLOWED_CONTENT_TYPES = [
        'text/html',
        'text/plain',
        'application/xhtml+xml',
    ];

    /**
     * Fetch and extract visible text from a public HTTP/HTTPS website safely.
     *
     * @return array{status: string, text: ?string, error: ?string}
     */
    public function fetch(string $url): array
    {
        $result = $this->fetchWithMetadata($url, false);

        return [
            'status' => $result['status'],
            'text' => $result['text'],
            'error' => $result['error'],
        ];
    }

    /**
     * Fetch a public HTTP/HTTPS webpage safely, preserving page title, final URL, and optional same-origin subpage links.
     *
     * @return array{
     *     status: string,
     *     title: ?string,
     *     text: ?string,
     *     links: list<string>,
     *     final_url: string,
     *     error: ?string
     * }
     */
    public function fetchWithMetadata(string $url, bool $discoverSameOriginLinks = false): array
    {
        $currentUrl = $url;

        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $validationError = $this->validatePublicUrl($currentUrl);

            if ($validationError !== null) {
                return [
                    'status' => BusinessSource::STATUS_BLOCKED,
                    'title' => null,
                    'text' => null,
                    'links' => [],
                    'final_url' => $currentUrl,
                    'error' => $validationError,
                ];
            }

            try {
                $response = Http::withOptions([
                    'allow_redirects' => false,
                    'verify' => true,
                ])
                    ->withHeaders([
                        'User-Agent' => 'AIBuildsMyWebsiteBot/1.0 (+https://example.invalid)',
                        'Accept' => 'text/html,application/xhtml+xml,text/plain;q=0.9,*/*;q=0.1',
                    ])
                    ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                    ->timeout(self::REQUEST_TIMEOUT_SECONDS)
                    ->get($currentUrl);
            } catch (Throwable $exception) {
                return [
                    'status' => BusinessSource::STATUS_FAILED,
                    'title' => null,
                    'text' => null,
                    'links' => [],
                    'final_url' => $currentUrl,
                    'error' => 'Website retrieval failed: '.Str::limit($exception->getMessage(), 300),
                ];
            }

            if ($this->isRedirect($response->status())) {
                $location = $response->header('Location');

                if (! is_string($location) || trim($location) === '') {
                    return [
                        'status' => BusinessSource::STATUS_BLOCKED,
                        'title' => null,
                        'text' => null,
                        'links' => [],
                        'final_url' => $currentUrl,
                        'error' => 'Website returned a redirect without a destination URL.',
                    ];
                }

                $nextUrl = $this->resolveRedirectUrl($currentUrl, trim($location));

                if ($nextUrl === null) {
                    return [
                        'status' => BusinessSource::STATUS_BLOCKED,
                        'title' => null,
                        'text' => null,
                        'links' => [],
                        'final_url' => $currentUrl,
                        'error' => 'Website redirect target could not be validated safely.',
                    ];
                }

                $currentUrl = $nextUrl;

                continue;
            }

            return $this->processResponseWithMetadata($response, $currentUrl, $discoverSameOriginLinks);
        }

        return [
            'status' => BusinessSource::STATUS_BLOCKED,
            'title' => null,
            'text' => null,
            'links' => [],
            'final_url' => $currentUrl,
            'error' => 'Website exceeded the maximum number of safe redirects.',
        ];
    }

    /**
     * Validate URL scheme, hostname, and resolved IP addresses against SSRF targets.
     */
    public function validatePublicUrl(string $url): ?string
    {
        $parts = parse_url($url);

        if (! is_array($parts)) {
            return 'Submitted URL could not be parsed.';
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true)) {
            return 'Only HTTP and HTTPS URLs are permitted.';
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return 'URLs containing embedded credentials are not permitted.';
        }

        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));

        if ($host === '') {
            return 'Submitted URL does not contain a valid hostname.';
        }

        if ($this->isDisallowedHostname($host)) {
            return 'Localhost and private network hostnames are blocked for security.';
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if (! $this->isPublicIp($host)) {
                return 'Private, loopback, or reserved IP addresses are blocked for security.';
            }

            return null;
        }

        $resolvedIps = $this->resolveHostIps($host);

        foreach ($resolvedIps as $ip) {
            if (! $this->isPublicIp($ip)) {
                return 'Target domain resolves to a private or reserved IP address and was blocked.';
            }
        }

        return null;
    }

    /**
     * @return array{
     *     status: string,
     *     title: ?string,
     *     text: ?string,
     *     links: list<string>,
     *     final_url: string,
     *     error: ?string
     * }
     */
    private function processResponseWithMetadata(Response $response, string $finalUrl, bool $discoverSameOriginLinks): array
    {
        $status = $response->status();

        if (in_array($status, [401, 403, 407, 429, 451], true)) {
            return [
                'status' => BusinessSource::STATUS_BLOCKED,
                'title' => null,
                'text' => null,
                'links' => [],
                'final_url' => $finalUrl,
                'error' => "Website blocked automated retrieval (HTTP {$status}). Submitted URL was preserved without fabricated content.",
            ];
        }

        if (! $response->successful()) {
            return [
                'status' => BusinessSource::STATUS_FAILED,
                'title' => null,
                'text' => null,
                'links' => [],
                'final_url' => $finalUrl,
                'error' => "Website retrieval failed with HTTP status {$status}.",
            ];
        }

        $contentLengthHeader = $response->header('Content-Length');
        if (is_numeric($contentLengthHeader) && (int) $contentLengthHeader > self::MAX_BODY_BYTES) {
            return [
                'status' => BusinessSource::STATUS_FAILED,
                'title' => null,
                'text' => null,
                'links' => [],
                'final_url' => $finalUrl,
                'error' => 'Website response exceeds the 1 MB maximum allowed size.',
            ];
        }

        $rawContentType = strtolower((string) $response->header('Content-Type'));
        $mime = trim(explode(';', $rawContentType)[0] ?? '');

        if ($mime !== '' && ! in_array($mime, self::ALLOWED_CONTENT_TYPES, true)) {
            return [
                'status' => BusinessSource::STATUS_BLOCKED,
                'title' => null,
                'text' => null,
                'links' => [],
                'final_url' => $finalUrl,
                'error' => "Unsupported or binary content type ({$mime}) was rejected.",
            ];
        }

        $body = $response->body();

        if (strlen($body) > self::MAX_BODY_BYTES) {
            $body = substr($body, 0, self::MAX_BODY_BYTES);
        }

        $title = $this->extractTitle($body);
        $text = $this->extractVisibleText($body);
        $links = $discoverSameOriginLinks ? $this->extractKeySameOriginLinks($body, $finalUrl) : [];

        if ($text === '') {
            return [
                'status' => BusinessSource::STATUS_FAILED,
                'title' => $title,
                'text' => null,
                'links' => $links,
                'final_url' => $finalUrl,
                'error' => 'Website responded successfully, but no readable text content could be extracted.',
            ];
        }

        return [
            'status' => BusinessSource::STATUS_PROCESSED,
            'title' => $title,
            'text' => Str::limit($text, 50_000, ''),
            'links' => $links,
            'final_url' => $finalUrl,
            'error' => null,
        ];
    }

    private function extractTitle(string $html): ?string
    {
        if (preg_match('/<title\b[^>]*>(.*?)<\/title>/is', $html, $matches) === 1) {
            $plain = html_entity_decode(strip_tags($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $clean = trim(preg_replace('/\s+/u', ' ', $plain) ?? $plain);

            return $clean !== '' ? Str::limit($clean, 300, '') : null;
        }

        return null;
    }

    private function extractVisibleText(string $html): string
    {
        $withoutComments = preg_replace('/<!--.*?-->/s', ' ', $html) ?? $html;

        $withoutNonContent = preg_replace(
            '/<(script|style|noscript|svg|iframe|template)\b[^>]*>.*?<\/\1>/is',
            ' ',
            $withoutComments,
        ) ?? $withoutComments;

        $plain = strip_tags($withoutNonContent);
        $decoded = html_entity_decode($plain, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = preg_replace('/\s+/u', ' ', $decoded) ?? $decoded;

        return trim($normalized);
    }

    /**
     * Extract relevant same-origin informational links (/about, /contact, /menu, /services, /pricing, /hours, /faq).
     *
     * @return list<string>
     */
    private function extractKeySameOriginLinks(string $html, string $baseUrl): array
    {
        $base = parse_url($baseUrl);
        if (! is_array($base) || ! isset($base['scheme'], $base['host'])) {
            return [];
        }

        $baseScheme = strtolower((string) $base['scheme']);
        $baseHost = strtolower((string) $base['host']);
        $discovered = [];

        if (preg_match_all('/<a\b[^>]*href=["\']([^"\'#]+)["\']/i', $html, $matches) !== false) {
            foreach ($matches[1] as $href) {
                $href = html_entity_decode(trim((string) $href), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if ($href === '' || preg_match('/^(?:mailto|tel|javascript|data):/i', $href) === 1) {
                    continue;
                }

                $resolved = $this->resolveRedirectUrl($baseUrl, $href);
                if ($resolved === null) {
                    continue;
                }

                $parts = parse_url($resolved);
                if (! is_array($parts)) {
                    continue;
                }

                $scheme = strtolower((string) ($parts['scheme'] ?? ''));
                $host = strtolower((string) ($parts['host'] ?? ''));
                $path = strtolower((string) ($parts['path'] ?? '/'));

                if ($scheme !== $baseScheme || $host !== $baseHost || $path === '/' || $path === '') {
                    continue;
                }

                if (preg_match('/\.(?:pdf|jpg|jpeg|png|gif|webp|svg|zip|css|js|xml|json)$/i', $path) === 1) {
                    continue;
                }

                if (preg_match('/\/(about|our-story|story|contact|location|hours|menu|services|pricing|plans|courses|portfolio|faq)/i', $path) !== 1) {
                    continue;
                }

                $normalized = "{$baseScheme}://{$baseHost}".($parts['path'] ?? '');
                if (! in_array($normalized, $discovered, true)) {
                    $discovered[] = $normalized;
                }

                if (count($discovered) >= 5) {
                    break;
                }
            }
        }

        return $discovered;
    }

    private function isRedirect(int $status): bool
    {
        return in_array($status, [301, 302, 303, 307, 308], true);
    }

    private function resolveRedirectUrl(string $baseUrl, string $location): ?string
    {
        if (preg_match('/^https?:\/\//i', $location) === 1) {
            return $location;
        }

        if (str_starts_with($location, '//')) {
            $scheme = parse_url($baseUrl, PHP_URL_SCHEME) ?: 'https';

            return "{$scheme}:{$location}";
        }

        $base = parse_url($baseUrl);

        if (! is_array($base) || ! isset($base['scheme'], $base['host'])) {
            return null;
        }

        $port = isset($base['port']) ? ":{$base['port']}" : '';
        $path = str_starts_with($location, '/') ? $location : '/'.$location;

        return "{$base['scheme']}://{$base['host']}{$port}{$path}";
    }

    private function isDisallowedHostname(string $host): bool
    {
        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return true;
        }

        return in_array($host, ['ip6-localhost', 'ip6-loopback', 'metadata.google.internal'], true);
    }

    private function isPublicIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    /**
     * @return list<string>
     */
    private function resolveHostIps(string $host): array
    {
        $ips = [];

        $ipv4List = @gethostbynamel($host);
        if (is_array($ipv4List)) {
            foreach ($ipv4List as $ip) {
                $ips[] = $ip;
            }
        }

        $aaaaRecords = @dns_get_record($host, DNS_AAAA);
        if (is_array($aaaaRecords)) {
            foreach ($aaaaRecords as $record) {
                if (isset($record['ipv6']) && is_string($record['ipv6'])) {
                    $ips[] = $record['ipv6'];
                }
            }
        }

        return array_values(array_unique($ips));
    }
}
