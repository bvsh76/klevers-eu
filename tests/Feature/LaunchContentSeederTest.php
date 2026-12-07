<?php

namespace Tests\Feature;

use App\Enums\PricePeriod;
use App\Models\Package;
use App\Models\Segment;
use App\Models\Service;
use Database\Seeders\LaunchContentSeeder;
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
        $this->assertNull(Service::where('key', 'tax')->first()->getTranslation('slug', 'et', false) ?: null);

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
