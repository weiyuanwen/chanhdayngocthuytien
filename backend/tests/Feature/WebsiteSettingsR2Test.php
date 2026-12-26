<?php

namespace Tests\Feature;

use App\Filament\Pages\WebsiteSettings;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Support\R2Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WebsiteSettingsR2Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
    }

    protected function tearDown(): void
    {
        R2Media::$diskFactory = null;
        parent::tearDown();
    }

    private function actingAsAdmin(): User
    {
        $user = User::factory()->create(['email' => 'admin@chanhdayngocthuytien.vn']);
        $user->forceFill(['is_admin' => true])->save();
        $this->actingAs($user);

        return $user;
    }

    private function fakeDisk(bool $succeeds): void
    {
        $disk = new class($succeeds)
        {
            public function __construct(private bool $succeeds) {}

            public function getClient()
            {
                return new class($this->succeeds)
                {
                    public function __construct(private bool $succeeds) {}

                    public function listObjectsV2($args)
                    {
                        if (! $this->succeeds) {
                            throw new \RuntimeException('Access Denied');
                        }

                        return [];
                    }
                };
            }

            public function getConfig()
            {
                return ['bucket' => 'media'];
            }
        };
        R2Media::$diskFactory = fn () => $disk;
    }

    public function test_saving_a_bad_r2_key_pair_is_rejected_and_not_persisted(): void
    {
        $this->actingAsAdmin();
        WebsiteSetting::current()->update(['options' => ['r2_account_id' => str_repeat('a', 32), 'r2_bucket' => 'media']]);
        $this->fakeDisk(succeeds: false);

        Livewire::test(WebsiteSettings::class)->fillForm([
            'r2_account_id' => str_repeat('a', 32), 'r2_bucket' => 'media',
            'r2_key' => 'bad-key', 'r2_secret' => 'bad-secret',
        ])->call('save')->assertHasFormErrors(['r2_secret']);

        $this->assertNull(WebsiteSetting::current()->r2_credentials);
    }

    public function test_saving_a_working_r2_key_pair_is_persisted(): void
    {
        $this->actingAsAdmin();
        $this->fakeDisk(succeeds: true);

        Livewire::test(WebsiteSettings::class)->fillForm([
            'r2_account_id' => str_repeat('a', 32), 'r2_bucket' => 'media',
            'r2_key' => 'good-key', 'r2_secret' => 'good-secret',
        ])->call('save')->assertHasNoFormErrors();

        $this->assertSame('good-key', WebsiteSetting::current()->r2_credentials['key']);
    }
}
