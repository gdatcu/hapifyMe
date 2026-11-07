<?php
require_once __DIR__ . '/../services/Response.php';

class LinkPreviewController {
    /**
     * GET /api/v1/links/preview?url=...
     * Fetch rich OpenGraph / metadata preview for a given URL
     */
    public static function getPreview(): void {
        $rawUrl = trim($_GET['url'] ?? '');

        if (empty($rawUrl)) {
            Response::error('Query parameter "url" is required', 422);
        }

        if (!filter_var($rawUrl, FILTER_VALIDATE_URL)) {
            Response::error('Invalid URL format', 422);
        }

        $parsed = parse_url($rawUrl);
        $scheme = strtolower($parsed['scheme'] ?? '');
        $host   = strtolower($parsed['host'] ?? '');

        if (!in_array($scheme, ['http', 'https'], true)) {
            Response::error('Only HTTP and HTTPS protocols are supported', 422);
        }

        // SSRF protection: block localhost and private subnets
        if (self::isPrivateIp($host)) {
            Response::error('Target host is not permitted', 403);
        }

        $preview = self::fetchMetadata($rawUrl, $host);
        Response::json($preview, 200);
    }

    /**
     * Check if a hostname resolves to a private or loopback IP
     */
    private static function isPrivateIp(string $host): bool {
        if ($host === 'localhost' || $host === '127.0.0.1' || $host === '::1') {
            return true;
        }

        $ip = gethostbyname($host);
        if ($ip === $host) {
            // could not resolve or already an IP
            $ip = $host;
        }

        return !filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );
    }

    /**
     * Fetch metadata using cURL with short timeout and safe size limits
     */
    private static function fetchMetadata(string $url, string $host): array {
        $defaultFavicon = "https://www.google.com/s2/favicons?domain=" . urlencode($host) . "&sz=64";
        $data = [
            'url'         => $url,
            'domain'      => preg_replace('/^www\./', '', $host),
            'title'       => null,
            'description' => null,
            'image'       => null,
            'favicon'     => $defaultFavicon
        ];

        // Fetch first 64KB using cURL
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_TIMEOUT        => 4,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; hapifyMeBot/2.0; +https://apps.qualiadept.eu/hapifyme)',
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_RANGE          => '0-65535' // Fetch first 64KB
        ]);

        $html = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!$html || $httpCode >= 400) {
            // Graceful fallback with domain
            $data['title'] = $data['domain'];
            return $data;
        }

        // Parse HTML tags
        // 1. OpenGraph title or <title>
        if (preg_match('/<meta[^>]+property=[\'"]og:title[\'"][^>]+content=[\'"]([^\'"]+)[\'"]/i', $html, $m)) {
            $data['title'] = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } elseif (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
            $data['title'] = html_entity_decode(trim(strip_tags($m[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } else {
            $data['title'] = $data['domain'];
        }

        // 2. OpenGraph description or meta description
        if (preg_match('/<meta[^>]+property=[\'"]og:description[\'"][^>]+content=[\'"]([^\'"]+)[\'"]/i', $html, $m)) {
            $data['description'] = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } elseif (preg_match('/<meta[^>]+name=[\'"]description[\'"][^>]+content=[\'"]([^\'"]+)[\'"]/i', $html, $m)) {
            $data['description'] = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        // 3. OpenGraph image
        if (preg_match('/<meta[^>]+property=[\'"]og:image[\'"][^>]+content=[\'"]([^\'"]+)[\'"]/i', $html, $m)) {
            $img = trim($m[1]);
            // Resolve relative URLs
            if (strpos($img, '//') === 0) {
                $img = 'https:' . $img;
            } elseif (strpos($img, '/') === 0) {
                $img = rtrim($url, '/') . $img;
            }
            if (filter_var($img, FILTER_VALIDATE_URL)) {
                $data['image'] = $img;
            }
        }

        // 4. Custom favicon check
        if (preg_match('/<link[^>]+rel=[\'"](?:shortcut )?icon[\'"][^>]+href=[\'"]([^\'"]+)[\'"]/i', $html, $m)) {
            $fav = trim($m[1]);
            if (strpos($fav, '//') === 0) {
                $data['favicon'] = 'https:' . $fav;
            } elseif (strpos($fav, 'http') === 0) {
                $data['favicon'] = $fav;
            } elseif (strpos($fav, '/') === 0) {
                $data['favicon'] = parse_url($url, PHP_URL_SCHEME) . '://' . parse_url($url, PHP_URL_HOST) . $fav;
            }
        }

        return $data;
    }
}
