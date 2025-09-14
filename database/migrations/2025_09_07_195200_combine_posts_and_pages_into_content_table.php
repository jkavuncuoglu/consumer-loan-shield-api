<?php

use App\Domain\Content\Enums\ContentType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop existing content table if it exists (for fresh migration)
        if (Schema::hasTable('content')) {
            Schema::dropIfExists('content');
        }

        // Create the unified content table
        Schema::create('content', function (Blueprint $table) {
            $table->id();
            $table->enum('type', [ContentType::Post->value, ContentType::Page->value]);
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 500)->nullable();
            $table->longText('content')->nullable();
            $table->string('status')->default('draft');
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamp('scheduled_at')->nullable()->index();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keywords')->nullable();
            $table->string('canonical_url')->nullable();
            $table->string('template')->nullable();
            $table->boolean('is_homepage')->default(false);
            $table->softDeletes();
            $table->timestamps();

            // Add indexes
            $table->index(['type', 'status', 'published_at']);
            $table->index(['slug']);
            $table->index(['is_homepage']);
            $table->index(['type']);
        });

        // Migrate existing posts data
        if (Schema::hasTable('posts')) {
            $posts = DB::table('posts')->get();
            foreach ($posts as $post) {
                DB::table('content')->insert([
                    'type' => ContentType::Post->value,
                    'category_id' => $post->category_id,
                    'author_id' => $post->author_id,
                    'title' => $post->title,
                    'slug' => $post->slug,
                    'excerpt' => $post->excerpt,
                    'content' => $post->content,
                    'status' => $post->status,
                    'published_at' => $post->published_at,
                    'scheduled_at' => $post->scheduled_at,
                    'meta_title' => $post->meta_title,
                    'meta_description' => $post->meta_description,
                    'meta_keywords' => $post->meta_keywords,
                    'canonical_url' => $post->canonical_url,
                    'template' => null,
                    'is_homepage' => false,
                    'deleted_at' => $post->deleted_at,
                    'created_at' => $post->created_at,
                    'updated_at' => $post->updated_at,
                ]);
            }
        }

        // Migrate existing pages data
        if (Schema::hasTable('pages')) {
            $pages = DB::table('pages')->get();
            foreach ($pages as $page) {
                DB::table('content')->insert([
                    'type' => ContentType::Page->value,
                    'category_id' => null,
                    'author_id' => $page->author_id,
                    'title' => $page->title,
                    'slug' => $page->slug,
                    'excerpt' => $page->excerpt,
                    'content' => $page->content,
                    'status' => $page->status,
                    'published_at' => $page->published_at,
                    'scheduled_at' => null,
                    'meta_title' => $page->meta_title,
                    'meta_description' => $page->meta_description,
                    'meta_keywords' => $page->meta_keywords,
                    'canonical_url' => $page->canonical_url,
                    'template' => $page->template ?? 'default',
                    'is_homepage' => $page->is_homepage ?? false,
                    'deleted_at' => $page->deleted_at,
                    'created_at' => $page->created_at,
                    'updated_at' => $page->updated_at,
                ]);
            }
        }

        // Update post_tag relationships to point to content table
        if (Schema::hasTable('post_tag')) {
            // Rename the table and update foreign key
            Schema::rename('post_tag', 'content_tag');
            Schema::table('content_tag', function (Blueprint $table) {
                // Check if foreign key exists before dropping
                try {
                    $table->dropForeign(['post_id']);
                } catch (\Exception $e) {
                    // Foreign key might not exist or have different name, ignore
                }
                $table->renameColumn('post_id', 'content_id');
                $table->foreign('content_id')->references('id')->on('content')->cascadeOnDelete();
            });
        }

        // Update revisions to point to content table
        if (Schema::hasTable('revisions')) {
            Schema::table('revisions', function (Blueprint $table) {
                // Check if foreign key exists before dropping
                try {
                    $table->dropForeign(['post_id']);
                } catch (\Exception $e) {
                    // Foreign key might not exist or have different name, ignore
                }
                $table->renameColumn('post_id', 'content_id');
                $table->foreign('content_id')->references('id')->on('content')->cascadeOnDelete();
            });
        }

        // Drop the old tables (commented out for safety - uncomment after verification)
        // Schema::dropIfExists('posts');
        // Schema::dropIfExists('pages');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Recreate posts table
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 500)->nullable();
            $table->longText('content')->nullable();
            $table->string('status')->default('draft');
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamp('scheduled_at')->nullable()->index();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keywords')->nullable();
            $table->string('canonical_url')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        // Recreate pages table
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('content');
            $table->text('excerpt')->nullable();
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keywords')->nullable();
            $table->string('canonical_url')->nullable();
            $table->string('template')->default('default');
            $table->boolean('is_homepage')->default(false);
            $table->unsignedBigInteger('author_id');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('author_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['status', 'published_at']);
            $table->index(['slug']);
            $table->index(['is_homepage']);
        });

        // Migrate data back from content table
        if (Schema::hasTable('content')) {
            // Migrate posts back
            $posts = DB::table('content')->where('type', ContentType::Post->value)->get();
            foreach ($posts as $post) {
                DB::table('posts')->insert([
                    'id' => $post->id,
                    'category_id' => $post->category_id,
                    'author_id' => $post->author_id,
                    'title' => $post->title,
                    'slug' => $post->slug,
                    'excerpt' => $post->excerpt,
                    'content' => $post->content,
                    'status' => $post->status,
                    'published_at' => $post->published_at,
                    'scheduled_at' => $post->scheduled_at,
                    'meta_title' => $post->meta_title,
                    'meta_description' => $post->meta_description,
                    'meta_keywords' => $post->meta_keywords,
                    'canonical_url' => $post->canonical_url,
                    'deleted_at' => $post->deleted_at,
                    'created_at' => $post->created_at,
                    'updated_at' => $post->updated_at,
                ]);
            }

            // Migrate pages back
            $pages = DB::table('content')->where('type', ContentType::Page->value)->get();
            foreach ($pages as $page) {
                DB::table('pages')->insert([
                    'id' => $page->id,
                    'title' => $page->title,
                    'slug' => $page->slug,
                    'content' => $page->content,
                    'excerpt' => $page->excerpt,
                    'status' => $page->status,
                    'meta_title' => $page->meta_title,
                    'meta_description' => $page->meta_description,
                    'meta_keywords' => $page->meta_keywords,
                    'canonical_url' => $page->canonical_url,
                    'template' => $page->template ?? 'default',
                    'is_homepage' => $page->is_homepage,
                    'author_id' => $page->author_id,
                    'published_at' => $page->published_at,
                    'deleted_at' => $page->deleted_at,
                    'created_at' => $page->created_at,
                    'updated_at' => $page->updated_at,
                ]);
            }
        }

        // Restore relationships
        if (Schema::hasTable('content_tag')) {
            Schema::table('content_tag', function (Blueprint $table) {
                $table->dropForeign(['content_id']);
                $table->renameColumn('content_id', 'post_id');
                $table->foreign('post_id')->references('id')->on('posts')->cascadeOnDelete();
            });
            Schema::rename('content_tag', 'post_tag');
        }

        if (Schema::hasTable('revisions')) {
            Schema::table('revisions', function (Blueprint $table) {
                $table->dropForeign(['content_id']);
                $table->renameColumn('content_id', 'post_id');
                $table->foreign('post_id')->references('id')->on('posts')->cascadeOnDelete();
            });
        }

        // Drop the content table
        Schema::dropIfExists('content');
    }
};
