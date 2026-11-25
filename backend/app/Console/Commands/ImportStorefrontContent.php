<?php
namespace App\Console\Commands;

use App\Models\Article;
use App\Models\StorefrontEntry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportStorefrontContent extends Command {
    protected $signature='content:import-storefront {file? : Path to migrated-content.json} {--apply : Actually import into the database}';
    protected $description='Import public storefront snapshot, preserving existing editorial records';

    public function handle(): int {
        $file=$this->argument('file') ?: base_path('../frontend/src/data/migrated-content.json');
        if (!is_file($file)) { $this->error('Snapshot not found'); return self::FAILURE; }
        $data=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
        $posts=array_filter($data['records'],fn($r)=>$r['kind']==='post');
        $entries=array_filter($data['records'],fn($r)=>in_array($r['kind'],['page','product'],true));
        $categories=collect($data['categories'])->keyBy('id');
        $this->info(count($posts).' source articles; '.count($entries).' page/product entries.');
        if (!$this->option('apply')) { $this->info('Preview only. Use --apply after backup.'); return self::SUCCESS; }
        DB::transaction(function() use ($posts,$categories,$entries) {
            foreach ($posts as $r) {
                $category=$categories->get($r['categories'][0]??0);
                $article=Article::firstOrCreate(['slug'=>$r['slug']],[
                    'title'=>$r['title'],'category'=>$category['name']??null,
                    'excerpt'=>mb_substr($r['summary'],0,500),'body'=>$r['html'],
                    'image_url'=>$r['image']?:null,'source_url'=>$r['url'],
                    'is_published'=>true,'published_at'=>$r['date']?str_replace('T',' ',$r['date']):null,
                ]);
                // Existing seed placeholders contain no body. Fill only those legacy rows.
                if (!$article->wasRecentlyCreated && blank($article->body) && $article->source_url===$r['url']) {
                    $article->update(['body'=>$r['html'],'image_url'=>$r['image']?:null,'excerpt'=>mb_substr($r['summary'],0,500)]);
                }
            }
            foreach ($entries as $r) {
                StorefrontEntry::firstOrCreate(['kind'=>$r['kind'],'slug'=>$r['slug']],[
                    'title'=>$r['title'],'summary'=>$r['summary'],'body'=>$r['html'],
                    'image_url'=>$r['image']?:null,'source_metadata'=>$r,'is_published'=>true,
                ]);
            }
        });
        $this->info('Import completed; existing substantive editorial records were not overwritten.');
        return self::SUCCESS;
    }
}
