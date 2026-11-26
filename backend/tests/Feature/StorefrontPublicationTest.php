<?php
namespace Tests\Feature;

use App\Models\Article;
use App\Models\StorefrontEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontPublicationTest extends TestCase {
    use RefreshDatabase;
    public function test_import_preview_and_repeat_preserve_editorial_updates_and_export_safely(): void {
        $input=tempnam(sys_get_temp_dir(),'ntt-input-');
        $output=$input.'.export';
        $base=['id'=>1,'url'=>'https://example.com/source','title'=>'Original','summary'=>'Summary','html'=>'<p>Original</p>','image'=>'/images/test.webp','date'=>'2026-11-23T01:00:00','modified'=>'2026-11-23T01:00:00','categories'=>[1],'gallery'=>[],'extraImages'=>[],'videos'=>[]];
        file_put_contents($input,json_encode(['categories'=>[['id'=>1,'name'=>'Kỹ thuật','slug'=>'ky-thuat','count'=>1]],'videos'=>[],'records'=>[
            [...$base,'kind'=>'post','slug'=>'article'],
            [...$base,'kind'=>'page','slug'=>'about'],
            [...$base,'kind'=>'product','slug'=>'giong-chanh-day-ntt-one','price'=>1,'regularPrice'=>1],
        ]]));
        try {
            $this->artisan('content:import-storefront',['file'=>$input])->assertSuccessful();
            $this->assertDatabaseCount('articles',0);
            $this->artisan('content:import-storefront',['file'=>$input,'--apply'=>true])->assertSuccessful();
            $this->assertDatabaseCount('articles',1);
            $this->assertDatabaseCount('storefront_entries',2);
            \App\Models\Product::create(['name'=>'Test seedling','slug'=>'chanh-day-ntt-one','price'=>100000,'is_active'=>true]);
            StorefrontEntry::where('kind','product')->update(['body'=>'<p>Approved product</p>','image_url'=>'/images/test.webp']);
            Article::where('slug','article')->update(['title'=>'Edited','body'=>'<p>Edited <a href="/cua-hang">Shop</a></p><script>alert(1)</script>']);
            StorefrontEntry::where('slug','about')->update(['title'=>'Edited page']);
            $this->artisan('content:import-storefront',['file'=>$input,'--apply'=>true])->assertSuccessful();
            $this->assertDatabaseHas('articles',['title'=>'Edited']);
            $this->assertDatabaseHas('storefront_entries',['title'=>'Edited page']);
            $this->artisan('content:export-storefront',['snapshot'=>$input,'output'=>$output])->assertSuccessful();
            $data=json_decode(file_get_contents($output),true);
            $this->assertCount(3,$data['records']);
            $this->assertSame('Edited',$data['records'][0]['title']);
            $this->assertStringNotContainsString('<script',$data['records'][0]['html']);
            $this->assertStringContainsString('href="/cua-hang"',$data['records'][0]['html']);
            $this->artisan('content:export-storefront',['snapshot'=>$input,'output'=>$output])->assertFailed();
        } finally {
            @unlink($input); @unlink($output);
        }
    }
}
