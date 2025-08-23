<?php

namespace App\Domains\CallToAction\Infrastructure\Repositories;

use App\Domains\CallToAction\Models\CallToAction;
use App\Domains\Content\Models\Post;
use Illuminate\Database\Eloquent\Builder;

class CallToActionRepository
{
    public function query(): Builder
    {
        return CallToAction::query();
    }

    public function queryActive(): Builder
    {
        return $this->query()->where('active', true);
    }

    public function findBySlugOrId(string $key): ?CallToAction
    {
        if (ctype_digit($key)) {
            return CallToAction::find((int)$key);
        }

        return CallToAction::where('slug', $key)->first();
    }

    /**
     * Get CTAs relevant to a post by matching categories/tags first, then globals.
     * - categories/tags in CTA can be IDs or slugs; we check both.
     */
    public function relevantForPost(Post $post): Builder
    {
        $category = $post->category; // may be null
        $tagIds = $post->tags->pluck('id')->all();
        $tagSlugs = $post->tags->pluck('slug')->all();
        $catId = $category?->id;
        $catSlug = $category?->slug;

        return $this->queryActive()
            ->orderByDesc('priority')
            ->orderBy('id', 'desc')
            ->where(function ($q) use ($catId, $catSlug, $tagIds, $tagSlugs) {
                $q->where(function ($m) use ($catId, $catSlug, $tagIds, $tagSlugs) {
                    // Matches by category or tag
                    $m->whereNotNull('categories')
                        ->where(function ($w) use ($catId, $catSlug) {
                            $w->whereJsonContains('categories', $catId)
                              ->orWhereJsonContains('categories', $catSlug);
                        })
                        ->orWhere(function ($w) use ($tagIds, $tagSlugs) {
                            $w->whereNotNull('tags')
                              ->where(function ($t) use ($tagIds, $tagSlugs) {
                                  foreach ($tagIds as $id) {
                                      $t->orWhereJsonContains('tags', $id);
                                  }
                                  foreach ($tagSlugs as $slug) {
                                      $t->orWhereJsonContains('tags', $slug);
                                  }
                              });
                        });
                })
                ->orWhere(function ($m) {
                    // Global CTAs: null or empty categories & tags
                    $m->where(function ($g) {
                        $g->whereNull('categories')->orWhereJsonLength('categories', 0);
                    })->where(function ($g) {
                        $g->whereNull('tags')->orWhereJsonLength('tags', 0);
                    });
                });
            });
    }
}
