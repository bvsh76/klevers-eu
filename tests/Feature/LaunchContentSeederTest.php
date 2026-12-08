<?php

namespace Tests\Feature;

use App\Enums\PricePeriod;
use App\Models\Package;
use App\Models\Page;
use App\Models\Segment;
use App\Models\Service;
use Database\Seeders\LaunchContentSeeder;
use Database\Seeders\SystemPagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaunchContentSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_approved_structure(): void
    {
        $this->seed(LaunchContentSeeder::class);

        $this->assertSame(
            ['tax', 'business', 'budget', 'accounting', 'financial-management', 'non-resident', 'aml-kyc'],
            Service::orderBy('sort')->pluck('key')->all(),
        );
        $this->assertSame(['starting', 'running', 'international'], Segment::orderBy('sort')->pluck('key')->all());
        $this->assertSame(
            ['start', 'start-plus', 'business', 'business-plus', 'consultation'],
            Package::orderBy('sort')->pluck('key')->all(),
        );

        $this->assertSame(7, Service::where('is_published', true)->count());
        $this->assertSame('Бюджетное планирование', Service::where('key', 'budget')->first()->getTranslation('title', 'ru'));
        $this->assertSame('maksunoustamine', Service::where('key', 'tax')->first()->getTranslation('slug', 'et'));
        $this->assertSame('Konsultatsioon', Package::where('key', 'consultation')->first()->getTranslation('title', 'et'));

        $this->assertSame(
            ['budget', 'accounting', 'financial-management', 'aml-kyc'],
            Segment::where('key', 'running')->first()->services->pluck('key')->all(),
        );

        $this->assertSame(5, Package::where('show_on_home', true)->where('is_active', true)->count());
        $this->assertSame(['start-plus'], Package::where('is_featured', true)->pluck('key')->all());

        $consultation = Package::where('key', 'consultation')->first();
        $this->assertSame('tax', $consultation->service->key);
        $this->assertSame(PricePeriod::Hour, $consultation->price_period);

        $onRequest = Package::where('key', 'business-plus')->first();
        $this->assertTrue($onRequest->isOnRequest());
        $this->assertNull($onRequest->price_period);
    }

    public function test_fills_empty_system_pages_only(): void
    {
        $this->seed(SystemPagesSeeder::class);
        Page::where('key', 'about')->first()->setTranslation('body', 'ru', '<p>Свой текст</p>')->save();

        $this->seed(LaunchContentSeeder::class);

        $home = Page::where('key', 'home')->first();
        $this->assertSame('Финансовый партнёр для вашего бизнеса в Эстонии', $home->getTranslation('title', 'ru'));
        $this->assertSame('Your financial partner for business in Estonia', $home->getTranslation('title', 'en'));
        $this->assertStringContainsString('<h2>Почему Klevers</h2>', $home->getTranslation('body', 'ru'));
        $this->assertStringContainsString('<li>Телефон: +372 53402513</li>', Page::where('key', 'contacts')->first()->getTranslation('body', 'ru'));

        $about = Page::where('key', 'about')->first();
        $this->assertSame('<p>Свой текст</p>', $about->getTranslation('body', 'ru'));
        $this->assertNotSame('О Klevers', $about->getTranslation('title', 'ru'));

        $this->get('/ru')->assertOk()
            ->assertSee('Финансовый партнёр для вашего бизнеса в Эстонии')
            ->assertSee('60+ клиентов · 8 лет на рынке')
            ->assertSee('Бесплатная консультация 15–30 минут')
            ->assertSee('Почему Klevers')
            ->assertSee('Start+')
            ->assertSee('Цены указаны без НДС');
    }

    public function test_rerun_fills_only_missing_translations(): void
    {
        $this->seed(SystemPagesSeeder::class);
        $this->seed(LaunchContentSeeder::class);

        $service = Service::where('key', 'budget')->first();
        $service->setTranslation('title', 'ru', 'Правка из админки');
        $service->forgetTranslation('title', 'et');
        $service->forgetTranslation('slug', 'et');
        $service->save();

        $home = Page::where('key', 'home')->first();
        foreach (['title', 'intro', 'body'] as $field) {
            $home->forgetTranslation($field, 'et');
        }
        $home->setTranslation('title', 'et', 'Avaleht')->save();

        $this->seed(LaunchContentSeeder::class);

        $service->refresh();
        $this->assertSame('Правка из админки', $service->getTranslation('title', 'ru'));
        $this->assertSame('Eelarve planeerimine', $service->getTranslation('title', 'et'));
        $this->assertSame('eelarve-planeerimine', $service->getTranslation('slug', 'et'));
        $this->assertSame('Teie finantspartner äriks Eestis', $home->fresh()->getTranslation('title', 'et'));

        $this->get('/et')->assertOk()
            ->assertSee('Teie finantspartner äriks Eestis')
            ->assertSee('60+ klienti · 8 aastat turul')
            ->assertSee('Miks Klevers')
            ->assertSee('Hinnad ei sisalda käibemaksu.');
    }

    public function test_rerun_does_not_overwrite_admin_edits(): void
    {
        $this->seed(LaunchContentSeeder::class);

        $service = Service::where('key', 'tax')->first();
        $service->setTranslation('title', 'ru', 'Правка из админки')->save();
        Segment::where('key', 'starting')->first()->services()->detach();

        $this->seed(LaunchContentSeeder::class);

        $this->assertSame(7, Service::count());
        $this->assertSame(3, Segment::count());
        $this->assertSame(5, Package::count());
        $this->assertSame('Правка из админки', $service->fresh()->getTranslation('title', 'ru'));
        $this->assertSame(0, Segment::where('key', 'starting')->first()->services()->count());
    }
}
