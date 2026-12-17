<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Models\Type;
use Illuminate\Console\Command;

class CopyPostsToOtherLanguage extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'posts:copy {type} {lang}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Copy posts from one language to another. Usage: posts:copy-language {type_slug} {lang} (e.g., posts:copy-language services TR)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $typeSlug = $this->argument('type');
        $sourceLang = strtoupper($this->argument('lang'));
        
        // Validate language
        if (!in_array($sourceLang, ['TR', 'EN'])) {
            $this->error('Invalid language. Use TR or EN.');
            return 1;
        }
        
        // Determine target language
        $targetLang = $sourceLang === 'TR' ? 'EN' : 'TR';
        
        // Find type by slug
        $type = Type::where('slug', $typeSlug)->first();
        
        if (!$type) {
            $this->error("Type with slug '{$typeSlug}' not found.");
            return 1;
        }
        
        $this->info("Found type: {$type->name} (ID: {$type->id})");
        
        // Get posts with the given type_id and lang
        $posts = Post::where('type_id', $type->id)
            ->where('lang', $sourceLang)
            ->get();
        
        if ($posts->isEmpty()) {
            $this->warn("No posts found for type '{$typeSlug}' with language '{$sourceLang}'.");
            return 0;
        }
        
        $this->info("Found {$posts->count()} post(s) to copy from {$sourceLang} to {$targetLang}.");
        
        $copied = 0;
        $skipped = 0;
        $errors = 0;
        
        foreach ($posts as $post) {
            // Check if post already exists in target language
            $existingPost = Post::where('type_id', $type->id)
                ->where('lang', $targetLang)
                ->where('title', $post->title)
                ->first();
            
            if ($existingPost) {
                $this->warn("Post '{$post->title}' already exists in {$targetLang}. Skipping...");
                $skipped++;
                continue;
            }
            
            try {
                // Create new post with target language
                $newPost = new Post();
                $newPost->title = $post->title;
                $newPost->second_title = $post->second_title;
                $newPost->third_title = $post->third_title;
                $newPost->price = $post->price;
                $newPost->discount_price = $post->discount_price;
                $newPost->content = $post->content;
                $newPost->content_2 = $post->content_2;
                $newPost->keywords = $post->keywords;
                $newPost->description = $post->description;
                $newPost->prologue = $post->prologue;
                $newPost->link = $post->link;
                $newPost->count = $post->count;
                $newPost->type_id = $post->type_id;
                $newPost->image = $post->image;
                $newPost->second_image = $post->second_image;
                $newPost->third_image = $post->third_image;
                $newPost->forth_image = $post->forth_image;
                $newPost->fifth_image = $post->fifth_image;
                $newPost->lang = $targetLang;
                $newPost->show_post = $post->show_post;
                $newPost->show_home = $post->show_home;
                
                // Handle parent_id - try to find parent in target language
                if ($post->parent_id) {
                    $parentPost = Post::find($post->parent_id);
                    if ($parentPost) {
                        // Find parent's equivalent in target language
                        $parentInTargetLang = Post::where('type_id', $parentPost->type_id)
                            ->where('lang', $targetLang)
                            ->where('title', $parentPost->title)
                            ->first();
                        
                        if ($parentInTargetLang) {
                            $newPost->parent_id = $parentInTargetLang->id;
                        } else {
                            $newPost->parent_id = $post->parent_id; // Keep original if not found
                        }
                    }
                } else {
                    $newPost->parent_id = $post->parent_id;
                }
                
                // Handle faq_id - try to find faq in target language
                if ($post->faq_id) {
                    $faqPost = Post::find($post->faq_id);
                    if ($faqPost) {
                        // Find faq's equivalent in target language
                        $faqInTargetLang = Post::where('type_id', $faqPost->type_id)
                            ->where('lang', $targetLang)
                            ->where('title', $faqPost->title)
                            ->first();
                        
                        if ($faqInTargetLang) {
                            $newPost->faq_id = $faqInTargetLang->id;
                        } else {
                            $newPost->faq_id = $post->faq_id; // Keep original if not found
                        }
                    }
                } else {
                    $newPost->faq_id = $post->faq_id;
                }
                
                $newPost->save();
                
                $this->info("✓ Copied: '{$post->title}' -> {$targetLang}");
                $copied++;
                
            } catch (\Exception $e) {
                $this->error("✗ Error copying '{$post->title}': {$e->getMessage()}");
                $errors++;
            }
        }
        
        $this->newLine();
        $this->info("=== Summary ===");
        $this->info("Copied: {$copied}");
        $this->info("Skipped: {$skipped}");
        $this->info("Errors: {$errors}");
        
        return 0;
    }
}

