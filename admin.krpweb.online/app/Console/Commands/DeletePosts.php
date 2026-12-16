<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Type;
use App\Models\Post;
use App\Models\Media;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DeletePosts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:delete-posts {type_id : The type ID to delete posts for}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete all posts and related media records for a specific type';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $typeId = $this->argument('type_id');
        
        // Type'ı bul
        $type = Type::find($typeId);
        
        if (!$type) {
            $this->error("Type with ID {$typeId} not found!");
            return 1;
        }
        
        // Type'a ait tüm post'ları bul
        $posts = Post::where('type_id', $typeId)->get();
        
        if ($posts->isEmpty()) {
            $this->info("No posts found for type '{$type->name}' (ID: {$typeId})");
            return 0;
        }
        
        $postCount = $posts->count();
        $this->info("Found {$postCount} posts for type '{$type->name}' (ID: {$typeId})");
        
        // Onay iste
        if (!$this->confirm("Are you sure you want to delete all {$postCount} posts and their related media records?")) {
            $this->info("Operation cancelled.");
            return 0;
        }
        
        $bar = $this->output->createProgressBar($postCount);
        $bar->start();
        
        $deletedPosts = 0;
        $deletedMedia = 0;
        
        foreach ($posts as $post) {
            try {
                DB::beginTransaction();
                
                // Post'a ait tüm media kayıtlarını bul ve sil
                $mediaRecords = Media::where('post_id', $post->id)->get();
                
                foreach ($mediaRecords as $media) {
                    try {
                        // Media kaydını sil - MediaObserver otomatik olarak image server'dan da silecek
                        $media->delete();
                        $deletedMedia++;
                    } catch (\Exception $e) {
                        Log::error('DeletePosts: Media silme hatası (ID: ' . $media->id . '): ' . $e->getMessage());
                    }
                }
                
                // Post'u sil
                $post->delete();
                $deletedPosts++;
                
                DB::commit();
                $bar->advance();
                
            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("\nError deleting post ID {$post->id}: " . $e->getMessage());
                Log::error('DeletePosts: Post silme hatası (ID: ' . $post->id . '): ' . $e->getMessage());
            }
        }
        
        $bar->finish();
        $this->newLine();
        $this->info("Successfully deleted {$deletedPosts} posts and {$deletedMedia} media records for type '{$type->name}'");
        
        return 0;
    }
}
