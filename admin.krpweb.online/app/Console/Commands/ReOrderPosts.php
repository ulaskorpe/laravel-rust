<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Post;
class ReOrderPosts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:re-order-posts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $type_id = 36;
        $langs = ['TR','EN'];
        foreach($langs as $lang){
            $i=1;
            $posts = Post::where('type_id','=',$type_id)->where('lang','=',$lang)->get();
            foreach($posts as $post){
                $post->count = $i;
                $post->save();
                $i++;
            }
        }
        //
    }
}
