<?php
namespace App\Console\Commands;

use App\Models\Article;
use App\Models\Product;
use App\Models\StorefrontEntry;
use Illuminate\Console\Command;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class ExportStorefrontContent extends Command {
    protected $signature='content:export-storefront {snapshot : Input snapshot} {output : New snapshot path}';
    protected $description='Export reviewed Laravel content for an independent Next.js release';

    public function handle(): int {
        $input=$this->argument('snapshot');
        $output=$this->argument('output');
        if (!is_file($input) || file_exists($output)) { $this->error('Input must exist; output must be a new file.'); return self::FAILURE; }
        $data=json_decode(file_get_contents($input),true,512,JSON_THROW_ON_ERROR);
        $articles=Article::all()->keyBy('slug');
        $entries=StorefrontEntry::all()->keyBy(fn($r)=>$r->kind.':'.$r->slug);
        $catalog=Product::all()->keyBy('slug');
        $original=collect($data['records']);
        $categories=collect($data['categories']);
        $sourceUrls=$original->where('kind','post')->pluck('url')->all();
        // Fail closed if the CMS has not been fully imported; avoid dropping pages.
        foreach ($original as $r) {
            if ($r['kind']==='post' ? !$articles->has($r['slug']) : !$entries->has($r['kind'].':'.$r['slug'])) {
                $this->error('Missing imported content: '.$r['kind'].':'.$r['slug']); return self::FAILURE;
            }
        }
        $config=(new HtmlSanitizerConfig())->allowSafeElements()->allowRelativeLinks()->allowRelativeMedias()
            ->allowLinkSchemes(['https','http','tel','mailto'])->allowMediaSchemes([])->withMaxInputLength(1000000);
        $sanitizer=new HtmlSanitizer($config);
        $records=[];
        $localImage=function($url): string {
            if (blank($url)) return '';
            if (!preg_match('~^/images/[a-zA-Z0-9/_-]+\\.[a-zA-Z0-9]+$~D',$url)) throw new \RuntimeException('Only local /images/ assets may be published: '.$url);
            return $url;
        };
        $safeBody=function($html) use ($sanitizer): string {
            if (preg_match('~(?:https?://)?(?:www\\.)?chanhdayngocthuytien\\.vn(?:/|\\b)~i',$html)) throw new \RuntimeException('Content still contains WordPress references.');
            return $sanitizer->sanitize($html);
        };
        try {
            foreach ($articles as $a) {
                if (!$a->is_published) continue;
                $r=$original->first(fn($x)=>$x['kind']==='post'&&$x['slug']===$a->slug);
                // Do not publish historical aliases/seed stubs as duplicate articles.
                if (!$r && in_array($a->source_url,$sourceUrls,true)) continue;
                if (blank($a->body)) throw new \RuntimeException('Empty published article: '.$a->slug);
                if (!preg_match('/^[a-z0-9-]+$/D',$a->slug)) throw new \RuntimeException('Invalid article slug: '.$a->slug);
                $cat=$categories->first(fn($c)=>mb_strtolower($c['name'])===mb_strtolower((string)$a->category));
                $r=$r??['kind'=>'post','id'=>$a->id,'slug'=>$a->slug,'url'=>'','categories'=>[], 'gallery'=>[], 'extraImages'=>[], 'videos'=>[]];
                $r['title']=$a->title; $r['summary']=$a->excerpt??''; $r['html']=$safeBody($a->body);
                $r['image']=$localImage($a->image_url); $r['date']=$a->published_at?->toIso8601String()??($r['date']??'');
                $r['modified']=$a->updated_at?->toIso8601String()??$r['date'];
                $r['categories']=$cat?[$cat['id']]:($r['categories']??[]);
                $records[]=$r;
            }
            foreach ($entries as $entry) {
                if (!$entry->is_published) continue;
                $r=$entry->source_metadata;
                if (!$r || !in_array($entry->kind,['page','product'],true)) throw new \RuntimeException('Invalid entry metadata: '.$entry->slug);
                $r['title']=$entry->title; $r['summary']=$entry->summary??''; $r['html']=$safeBody($entry->body??''); $r['image']=$localImage($entry->image_url);
                if ($entry->kind==='product') {
                    $product=$catalog->get(preg_replace('/^giong-/','',$entry->slug));
                    if ($product) { $r['price']=$product->price; $r['regularPrice']=$product->compare_price??$product->price; }
                }
                $records[]=$r;
            }
            $data['records']=$records;
            $data['categories']=$categories->map(function($c) use ($records) { $c['count']=count(array_filter($records,fn($r)=>$r['kind']==='post'&&in_array($c['id'],$r['categories'],true))); return $c; })->values()->all();
            $data['importedAt']=now()->toIso8601String();
            $json=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
            if (file_put_contents($output,$json,LOCK_EX)===false) throw new \RuntimeException('Could not write export.');
        } catch (\Throwable $e) {
            $this->error($e->getMessage()); return self::FAILURE;
        }
        $this->info('Exported '.count($records).' public records to a new file. Review, validate assets and build before deployment.');
        return self::SUCCESS;
    }
}
