TODO: Media Upload
You are tasked with creating a complete media upload and image optimization system in a Laravel project that already uses Spatie Laravel MediaLibrary, the Media Manager component, and the Media Manager Modal component.

Requirements:

Create additional responsive image sizes for each uploaded media: 300w, 600w, 1200w.

Generate thumbnail sizes for each image.

Convert uploaded/generated images to WebP format.

Automatically wrap all images in a <picture> tag with proper <source> elements:

Include WebP sources and fallback formats

Include srcset for all responsive sizes

Include fallback images for browsers that do not support WebP

Add alt text to images (from metadata if available, otherwise derive from filename).

Add title text to images if provided.

Add captions to images if provided.

Implement lazy-loading for images below the fold.

Show a loading spinner for images below the fold, replaced by the actual image once loaded.

Set fetchpriority="high" for images above the fold.

Automatically include all images in the sitemap with proper URLs, responsive sizes, and metadata.

Additional Requirements:

Use Spatie MediaLibrary methods for uploads, conversions, and responsive images.

Use the Media Manager component and modal component for all frontend media selection, upload, and preview.

For <picture> rendering, create a blade component or HTML snippet that:

Generates <picture> markup with <source> for WebP and fallback formats

Uses srcset for responsive widths (300w, 600w, 1200w)

Includes alt, title, and optional captions

Uses loading="lazy" for below-the-fold images and fetchpriority="high" for above-the-fold images

Includes a placeholder/loading spinner element replaced once the image loads

Goal:

Create a fully functional, performance-focused, SEO-friendly, and accessible media upload system integrated with Spatie MediaLibrary and the existing Media Manager components. Ensure responsive images, WebP support, lazy-loading, high-priority loading for above-the-fold images, and proper <picture> markup.

TODO: Sitemap
You are tasked with creating a fully functional, SEO-friendly sitemap system for a Laravel project using Spatie’s spatie/laravel-sitemap package. The system must handle all content types and ensure proper integration with search engines and website structure.

Requirements:

Fix the existing sitemap to ensure all URLs are valid and properly formatted.

Automatically add the sitemap URL to robots.txt.

Include sitemap references in the <head> of all pages via <link rel="sitemap">.

Include sitemap references in the footer of all pages.

Add images to the sitemap, including responsive image URLs, alt text, captions, and WebP/fallback formats if available, using Spatie’s images() method.

Add videos to the sitemap, including thumbnails, duration, and metadata, using Spatie’s videos() method.

Add all pages to the sitemap, including static pages and dynamic routes.

Include redirects in the sitemap, showing the canonical target URL.

Include canonical URLs for all sitemap entries.

Include alternate language URLs (hreflang) where applicable.

Include all posts in the sitemap.

Include all tags in the sitemap.

Include all categories in the sitemap.

Additional Requirements:

Use Spatie’s Sitemap Builder and URL classes to dynamically generate sitemap entries.

Ensure the sitemap is XML compliant and search-engine friendly.

Automatically update the sitemap whenever content changes (posts, pages, media, categories, tags, redirects, or videos).

Include proper priority and change frequency for SEO optimization.

Make the sitemap cacheable for performance but update dynamically when content changes.

Ensure image and video entries follow Google’s sitemap guidelines, including responsive images and metadata.

Goal:

Create a complete, fully automated, SEO-optimized sitemap system using Spatie/Laravel-Sitemap that integrates with pages, posts, tags, categories, images, videos, redirects, canonical URLs, and alternate URLs. Also integrate the sitemap with robots.txt, the page head, and the footer for maximum discoverability.
