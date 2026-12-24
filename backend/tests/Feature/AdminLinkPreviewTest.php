<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLinkPreviewTest extends TestCase
{
    use RefreshDatabase;

    private const ZALO = 'Mozilla/5.0 (compatible; Zalo/1.0)';

    public function test_crawler_gets_published_article_title_description_and_image(): void
    {
        $article = Article::create(['title' => 'Bón phân chanh dây', 'slug' => 'bon-phan', 'excerpt' => '<p>Mẹo bón phân mùa mưa</p>',
            'image_url' => '/images/articles/bon-phan.webp', 'is_published' => true]);

        $this->withHeader('User-Agent', 'facebookexternalhit/1.1')
            ->get("/quan-tri/bai-viet/{$article->id}/edit")
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta property="og:title" content="Bón phân chanh dây · Bài viết">', false)
            ->assertSee('<meta property="og:description" content="Mẹo bón phân mùa mưa">', false)
            ->assertSee('content="https://chanhdayngocthuytien.vn/images/articles/bon-phan.webp"', false);
    }

    public function test_crawler_gets_active_product_details(): void
    {
        $product = Product::create(['name' => 'NTT One', 'slug' => 'ntt-one', 'price' => 1, 'description' => 'Giống sai quả', 'is_active' => true]);

        $this->withHeader('User-Agent', self::ZALO)->get("/quan-tri/san-pham/{$product->id}/edit")
            ->assertOk()->assertSee('content="NTT One · Sản phẩm"', false)->assertSee('content="Giống sai quả"', false);
    }

    public function test_private_and_unpublished_records_only_show_generic_labels(): void
    {
        $order = Order::create(['customer_name' => 'Nguyễn Bí Mật', 'phone' => '0900000000', 'address' => 'Gia Lai', 'subtotal' => 1]);
        $draft = Article::create(['title' => 'Bản nháp nội bộ', 'slug' => 'nhap', 'is_published' => false]);

        $this->withHeader('User-Agent', self::ZALO)->get("/quan-tri/don-hang/{$order->id}/edit")
            ->assertOk()->assertSee("Đơn đặt hàng #{$order->id}")->assertDontSee('Nguyễn Bí Mật')->assertDontSee('0900000000');
        $this->withHeader('User-Agent', self::ZALO)->get("/quan-tri/bai-viet/{$draft->id}/edit")
            ->assertOk()->assertSee("Bài viết #{$draft->id}")->assertDontSee('Bản nháp nội bộ');
        $this->withHeader('User-Agent', self::ZALO)->get('/quan-tri/don-hang')
            ->assertOk()->assertSee('content="Theo dõi đơn hàng · Quản trị Ngọc Thủy Tiên"', false);
    }

    public function test_browsers_and_search_bots_still_get_login_redirect(): void
    {
        $this->get('/quan-tri/don-hang')->assertRedirect('/quan-tri/dang-nhap');
        $this->withHeader('User-Agent', 'Googlebot/2.1')->get('/quan-tri/don-hang')->assertRedirect('/quan-tri/dang-nhap');
        $this->get('/quan-tri/dang-nhap')->assertOk()->assertSee('<meta property="og:site_name" content="Quản trị Ngọc Thủy Tiên">', false);
    }

    public function test_remember_me_keeps_staff_logged_in_after_session_ends(): void
    {
        $user = User::factory()->create(['email' => 'staff@chanhdayngocthuytien.vn', 'password' => 'secret-pass']);

        Livewire::test(Login::class)
            ->set('data.email', $user->email)->set('data.password', 'secret-pass')->set('data.remember', true)
            ->call('authenticate')->assertHasNoErrors();

        $token = $user->fresh()->remember_token;
        $this->assertNotEmpty($token);
        $recaller = Auth::guard('web')->getRecallerName();
        $cookie = collect(app('cookie')->getQueuedCookies())->first(fn ($c) => $c->getName() === $recaller);
        $this->assertNotNull($cookie, 'Remember cookie was not queued.');
        $this->assertGreaterThan(now()->addYear()->getTimestamp(), $cookie->getExpiresTime());

        // New browser session: no session cookie, only the remember cookie.
        Auth::forgetGuards();
        $this->flushSession();
        $this->withCookie($recaller, $user->id.'|'.$token.'|'.$user->fresh()->getAuthPassword())
            ->get('/quan-tri')->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_without_remember_me_no_recaller_cookie_is_set(): void
    {
        $user = User::factory()->create(['email' => 'staff@chanhdayngocthuytien.vn', 'password' => 'secret-pass']);

        Livewire::test(Login::class)
            ->set('data.email', $user->email)->set('data.password', 'secret-pass')
            ->call('authenticate')->assertHasNoErrors();

        $recaller = Auth::guard('web')->getRecallerName();
        $this->assertNull(collect(app('cookie')->getQueuedCookies())->first(fn ($c) => $c->getName() === $recaller));
    }
}
