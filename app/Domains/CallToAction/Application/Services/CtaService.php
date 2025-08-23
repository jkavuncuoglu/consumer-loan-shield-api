<?php

namespace App\Domains\CallToAction\Application\Services;

use App\Domains\CallToAction\Infrastructure\Repositories\CallToActionRepository;
use App\Domains\Content\Models\Post;

class CtaService
{
    public function __construct(private CallToActionRepository $repo)
    {
    }

    /**
     * Parse manual placeholders from post content.
     * Returns array of keys in order of appearance.
     */
    public function extractPlaceholders(string $content): array
    {
        $keys = [];
        if (preg_match_all('/\[cta:([A-Za-z0-9_-]+)\]/i', $content, $m)) {
            foreach ($m[1] as $key) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    /**
     * Resolve an array of placeholders to CTA models (deduped), preserving order. Invalid keys are ignored.
     */
    public function resolvePlaceholders(array $keys): array
    {
        $out = [];
        $seen = [];
        foreach ($keys as $key) {
            if (isset($seen[$key])) {
                continue;
            }
            $cta = $this->repo->findBySlugOrId($key);
            if ($cta && $cta->active) {
                $out[] = $cta;
                $seen[$key] = true;
            }
        }

        return $out;
    }

    /**
     * Auto-select up to 3 CTAs for a post at positions top, middle, bottom according to rules.
     */
    public function autoForPost(Post $post, int $max = 3): array
    {
        $selected = [];
        $byPosition = [
            'top' => null,
            'middle' => null,
            'bottom' => null,
        ];

        $candidates = $this->repo->relevantForPost($post)
            ->where('post_auto_inject', true)
            ->get();

        // Helper to try assign first matching CTA for a position without duplicates
        $assign = function (string $pos) use (&$byPosition, &$selected, $candidates) {
            if ($byPosition[$pos]) {
                return;
            }
            foreach ($candidates as $cta) {
                if ($cta->position !== $pos && $cta->position !== 'custom') {
                    continue;
                }
                if (in_array($cta->id, $selected, true)) {
                    continue;
                }
                $byPosition[$pos] = $cta;
                $selected[] = $cta->id;
                break;
            }
        };

        // Fill positions in order
        foreach (['top','middle','bottom'] as $pos) {
            $assign($pos);
        }

        // If still under max, fill remaining with any position/custom without duplicates
        if (count($selected) < $max) {
            foreach ($candidates as $cta) {
                if (in_array($cta->id, $selected, true)) {
                    continue;
                }
                $slot = array_search(null, $byPosition, true);
                if ($slot === false) {
                    break;
                }
                $byPosition[$slot] = $cta;
                $selected[] = $cta->id;
                if (count($selected) >= $max) {
                    break;
                }
            }
        }

        return $byPosition;
    }
}
