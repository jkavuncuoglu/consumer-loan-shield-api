<?php

namespace Database\Seeders;

use App\Domain\Content\Models\ContentTemplate;
use App\Domain\Security\Models\User;
use Illuminate\Database\Seeder;

class ContentTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $adminUser = User::where('email', 'admin@example.com')->first();
        
        if (!$adminUser) {
            $adminUser = User::first();
        }

        if (!$adminUser) {
            return;
        }

        $templates = [
            [
                'name' => 'Basic Page Template',
                'description' => 'A simple page template with title, content, and call-to-action',
                'type' => 'page',
                'category' => 'Basic',
                'content' => '<div class="container mx-auto px-4 py-8">
    <h1 class="text-4xl font-bold mb-6">{{title}}</h1>
    <div class="prose max-w-none">
        {{content}}
    </div>
    {{#if cta_text}}
    <div class="mt-8">
        <a href="{{cta_url}}" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700">
            {{cta_text}}
        </a>
    </div>
    {{/if}}
</div>',
                'fields_schema' => [
                    [
                        'name' => 'title',
                        'type' => 'text',
                        'label' => 'Page Title',
                        'required' => true,
                    ],
                    [
                        'name' => 'content',
                        'type' => 'textarea',
                        'label' => 'Page Content',
                        'required' => true,
                    ],
                    [
                        'name' => 'cta_text',
                        'type' => 'text',
                        'label' => 'Call-to-Action Text',
                        'required' => false,
                    ],
                    [
                        'name' => 'cta_url',
                        'type' => 'url',
                        'label' => 'Call-to-Action URL',
                        'required' => false,
                    ],
                ],
                'tags' => ['basic', 'page', 'cta'],
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'name' => 'Blog Post Template',
                'description' => 'Template for blog posts with author, date, and content',
                'type' => 'post',
                'category' => 'Blog',
                'content' => '<article class="container mx-auto px-4 py-8">
    <header class="mb-8">
        <h1 class="text-4xl font-bold mb-4">{{title}}</h1>
        <div class="flex items-center text-gray-600 mb-4">
            <span>By {{author}}</span>
            <span class="mx-2">•</span>
            <time datetime="{{date}}">{{formatted_date}}</time>
            {{#if reading_time}}
            <span class="mx-2">•</span>
            <span>{{reading_time}} min read</span>
            {{/if}}
        </div>
        {{#if featured_image}}
        <img src="{{featured_image}}" alt="{{title}}" class="w-full h-64 object-cover rounded-lg">
        {{/if}}
    </header>
    
    <div class="prose max-w-none">
        {{content}}
    </div>
    
    {{#if tags}}
    <footer class="mt-8 pt-8 border-t">
        <div class="flex flex-wrap gap-2">
            {{#each tags}}
            <span class="bg-gray-100 text-gray-800 px-3 py-1 rounded-full text-sm">{{this}}</span>
            {{/each}}
        </div>
    </footer>
    {{/if}}
</article>',
                'fields_schema' => [
                    [
                        'name' => 'title',
                        'type' => 'text',
                        'label' => 'Post Title',
                        'required' => true,
                    ],
                    [
                        'name' => 'content',
                        'type' => 'textarea',
                        'label' => 'Post Content',
                        'required' => true,
                    ],
                    [
                        'name' => 'author',
                        'type' => 'text',
                        'label' => 'Author Name',
                        'required' => true,
                    ],
                    [
                        'name' => 'date',
                        'type' => 'date',
                        'label' => 'Publication Date',
                        'required' => true,
                    ],
                    [
                        'name' => 'featured_image',
                        'type' => 'url',
                        'label' => 'Featured Image URL',
                        'required' => false,
                    ],
                    [
                        'name' => 'reading_time',
                        'type' => 'number',
                        'label' => 'Reading Time (minutes)',
                        'required' => false,
                    ],
                ],
                'tags' => ['blog', 'post', 'article'],
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'name' => 'Email Newsletter Template',
                'description' => 'Professional email template for newsletters',
                'type' => 'email',
                'category' => 'Email',
                'content' => '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{subject}}</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <header style="text-align: center; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px solid #eee;">
        {{#if logo_url}}
        <img src="{{logo_url}}" alt="{{company_name}}" style="max-width: 200px; height: auto;">
        {{else}}
        <h1 style="color: #2563eb; margin: 0;">{{company_name}}</h1>
        {{/if}}
    </header>
    
    <main>
        <h2 style="color: #1f2937; margin-bottom: 20px;">{{subject}}</h2>
        
        <div style="margin-bottom: 30px;">
            {{content}}
        </div>
        
        {{#if cta_text}}
        <div style="text-align: center; margin: 30px 0;">
            <a href="{{cta_url}}" style="background-color: #2563eb; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; display: inline-block;">
                {{cta_text}}
            </a>
        </div>
        {{/if}}
    </main>
    
    <footer style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #eee; text-align: center; color: #666; font-size: 14px;">
        <p>{{company_name}}</p>
        {{#if company_address}}
        <p>{{company_address}}</p>
        {{/if}}
        <p>
            <a href="{{unsubscribe_url}}" style="color: #666;">Unsubscribe</a>
        </p>
    </footer>
</body>
</html>',
                'fields_schema' => [
                    [
                        'name' => 'subject',
                        'type' => 'text',
                        'label' => 'Email Subject',
                        'required' => true,
                    ],
                    [
                        'name' => 'content',
                        'type' => 'textarea',
                        'label' => 'Email Content',
                        'required' => true,
                    ],
                    [
                        'name' => 'company_name',
                        'type' => 'text',
                        'label' => 'Company Name',
                        'required' => true,
                    ],
                    [
                        'name' => 'logo_url',
                        'type' => 'url',
                        'label' => 'Logo URL',
                        'required' => false,
                    ],
                    [
                        'name' => 'cta_text',
                        'type' => 'text',
                        'label' => 'Call-to-Action Text',
                        'required' => false,
                    ],
                    [
                        'name' => 'cta_url',
                        'type' => 'url',
                        'label' => 'Call-to-Action URL',
                        'required' => false,
                    ],
                    [
                        'name' => 'company_address',
                        'type' => 'text',
                        'label' => 'Company Address',
                        'required' => false,
                    ],
                    [
                        'name' => 'unsubscribe_url',
                        'type' => 'url',
                        'label' => 'Unsubscribe URL',
                        'required' => true,
                    ],
                ],
                'tags' => ['email', 'newsletter', 'marketing'],
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'name' => 'Hero Section Component',
                'description' => 'Reusable hero section component with background image',
                'type' => 'component',
                'category' => 'Components',
                'content' => '<section class="relative bg-gray-900 text-white py-20" style="background-image: url(\'{{background_image}}\'); background-size: cover; background-position: center;">
    <div class="absolute inset-0 bg-black opacity-50"></div>
    <div class="relative container mx-auto px-4 text-center">
        <h1 class="text-5xl font-bold mb-6">{{headline}}</h1>
        {{#if subheadline}}
        <p class="text-xl mb-8 max-w-2xl mx-auto">{{subheadline}}</p>
        {{/if}}
        <div class="space-x-4">
            {{#if primary_cta_text}}
            <a href="{{primary_cta_url}}" class="bg-blue-600 text-white px-8 py-3 rounded-lg text-lg hover:bg-blue-700 inline-block">
                {{primary_cta_text}}
            </a>
            {{/if}}
            {{#if secondary_cta_text}}
            <a href="{{secondary_cta_url}}" class="border-2 border-white text-white px-8 py-3 rounded-lg text-lg hover:bg-white hover:text-gray-900 inline-block">
                {{secondary_cta_text}}
            </a>
            {{/if}}
        </div>
    </div>
</section>',
                'fields_schema' => [
                    [
                        'name' => 'headline',
                        'type' => 'text',
                        'label' => 'Main Headline',
                        'required' => true,
                    ],
                    [
                        'name' => 'subheadline',
                        'type' => 'text',
                        'label' => 'Subheadline',
                        'required' => false,
                    ],
                    [
                        'name' => 'background_image',
                        'type' => 'url',
                        'label' => 'Background Image URL',
                        'required' => true,
                    ],
                    [
                        'name' => 'primary_cta_text',
                        'type' => 'text',
                        'label' => 'Primary CTA Text',
                        'required' => false,
                    ],
                    [
                        'name' => 'primary_cta_url',
                        'type' => 'url',
                        'label' => 'Primary CTA URL',
                        'required' => false,
                    ],
                    [
                        'name' => 'secondary_cta_text',
                        'type' => 'text',
                        'label' => 'Secondary CTA Text',
                        'required' => false,
                    ],
                    [
                        'name' => 'secondary_cta_url',
                        'type' => 'url',
                        'label' => 'Secondary CTA URL',
                        'required' => false,
                    ],
                ],
                'tags' => ['hero', 'component', 'landing'],
                'is_active' => true,
                'is_system' => true,
            ],
        ];

        foreach ($templates as $templateData) {
            ContentTemplate::create([
                ...$templateData,
                'created_by' => $adminUser->id,
                'updated_by' => $adminUser->id,
            ]);
        }
    }
}