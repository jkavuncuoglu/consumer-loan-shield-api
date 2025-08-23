<?php

namespace App\Domains\SocialPublishing\Services;

class UTMBuilder
{
    public function build(string $url, string $platform, string $campaign): string
    {
        if ($url === '') {
            return $url;
        }

        $parts = parse_url($url);
        $query = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $query);
        }
        $query = array_merge($query, [
            'utm_source' => $platform,
            'utm_medium' => 'social',
            'utm_campaign' => $campaign,
        ]);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';
        $path = $parts['path'] ?? '';
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        $qs = http_build_query($query);
        $frag = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';

        return "{$scheme}://{$host}{$port}{$path}" . ($qs ? "?{$qs}" : '') . $frag;
    }
}
