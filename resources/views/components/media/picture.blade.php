@php
/**
 * props:
 * - media: Spatie\MediaLibrary\MediaCollections\Models\Media|int|null
 * - alt?: string
 * - title?: string
 * - caption?: string
 * - sizes?: string (default: '(max-width: 1200px) 100vw, 1200px')
 * - aboveFold?: bool (default: false)
 * - class?: string
 */

use Spatie\MediaLibrary\MediaCollections\Models\Media as SpatieMedia;

$mediaParam = $media ?? null;
$mediaModel = null;
if ($mediaParam instanceof SpatieMedia) {
    $mediaModel = $mediaParam;
} elseif (is_numeric($mediaParam)) {
    $mediaModel = SpatieMedia::find((int) $mediaParam);
}

if (!$mediaModel) {
    // Nothing to render
    return;
}

$altText = trim((string) ($alt ?? ''));
$titleText = trim((string) ($title ?? ''));
$captionText = trim((string) ($caption ?? ''));

// Derive metadata if missing from MediaItem meta or from filename
$model = $mediaModel->model;
if ($model && method_exists($model, 'getAttribute')) {
    $meta = (array) ($model->getAttribute('meta') ?? []);
    if ($altText === '' && isset($meta['alt'])) {
        $altText = (string) $meta['alt'];
    }
    if ($titleText === '' && isset($meta['seo_title'])) {
        $titleText = (string) $meta['seo_title'];
    }
    if ($captionText === '' && isset($meta['caption'])) {
        $captionText = (string) $meta['caption'];
    }
}
if ($altText === '') {
    $altText = ucwords(str_replace(['-', '_'], ' ', pathinfo($mediaModel->file_name, PATHINFO_FILENAME)));
}

$sizesAttr = trim((string) ($sizes ?? '(max-width: 1200px) 100vw, 1200px'));
$above = (bool) ($aboveFold ?? false);
$loading = $above ? 'eager' : 'lazy';
$priority = $above ? 'high' : 'auto';
$imgClass = trim((string) ($class ?? ''));

// Build srcset strings using responsive images for conversions
$buildSrcSet = function(SpatieMedia $m, string $conv): string {
    if (method_exists($m, 'getSrcset')) {
        return (string) $m->getSrcset($conv);
    }
    $urls = $m->getResponsiveImageUrls($conv);
    if (empty($urls)) {
        $url = $m->getUrl($conv);
        return $url ? ($url.' 1200w') : '';
    }
    $parts = [];
    foreach ($urls as $u) {
        $w = 0;
        if (preg_match('/-(\\d+)x\./', $u, $mm)) {
            $w = (int) ($mm[1] ?? 0);
        }
        if ($w > 0) {
            $parts[] = $u.' '.$w.'w';
        }
    }
    // Ensure deterministic order small->large
    usort($parts, function($a, $b) {
        $aw = (int) preg_replace('/^.*\\s(\\d+)w$/', '$1', $a);
        $bw = (int) preg_replace('/^.*\\s(\\d+)w$/', '$1', $b);
        return $aw <=> $bw;
    });
    return implode(', ', $parts);
};

$webpSrc = $mediaModel->getUrl('web');
$jpgSrc = $mediaModel->getUrl('web_jpg') ?: $mediaModel->getUrl();
$webpSrcset = $buildSrcSet($mediaModel, 'web');
$jpgSrcset = $buildSrcSet($mediaModel, 'web_jpg');
@endphp

<style>
.media-picture-wrap{position:relative;display:inline-block}
.media-picture-spinner{position:absolute;inset:0;display:flex;align-items:center;justify-content:center}
.media-picture-spinner:before{content:"";width:28px;height:28px;border-radius:9999px;border:3px solid rgba(0,0,0,.2);border-top-color:rgba(0,0,0,.6);animation:media-spin 1s linear infinite}
@keyframes media-spin{to{transform:rotate(360deg)}}
</style>

<figure class="media-picture">
  <div class="media-picture-wrap">
    <div class="media-picture-spinner" aria-hidden="true"></div>
    <picture>
      @if($webpSrc)
        <source type="image/webp" srcset="{{ $webpSrcset }}" sizes="{{ e($sizesAttr) }}">
      @endif
      @if($jpgSrc)
        <source type="image/jpeg" srcset="{{ $jpgSrcset }}" sizes="{{ e($sizesAttr) }}">
      @endif
      <img src="{{ $jpgSrc ?: $webpSrc }}" alt="{{ e($altText) }}" @if($titleText) title="{{ e($titleText) }}" @endif loading="{{ $loading }}" fetchpriority="{{ $priority }}" decoding="async" class="{{ $imgClass }}" onload="(function(img){var wrap=img.closest('.media-picture-wrap');if(!wrap) return; var sp=wrap.querySelector('.media-picture-spinner'); if(sp) sp.remove();})(this)">
    </picture>
  </div>
  @if($captionText !== '')
    <figcaption>{{ $captionText }}</figcaption>
  @endif
</figure>
