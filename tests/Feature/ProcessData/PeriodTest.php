<?php
namespace Tests\Feature\ProcessData;

use App\Models\AccountingPeriod;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class PeriodTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->user = \App\Models\User::where('email', 'admin@ipos.local')->firstOrFail();
    }
    private $user;

    public function test_monthly_sequential(): void
    {
        // Feb before Jan (Jan exists open) should fail sequential when earlier open exists
        AccountingPeriod::create(['year' => 2026, 'month' => 1, 'status' => 'open']);
        $this->actingAs($this->user)->post('/process-data/monthly', ['year' => 2026, 'month' => 2])
            ->assertSessionHasErrors('period');
    }

    public function test_monthly_idempotent(): void
    {
        $this->actingAs($this->user)->post('/process-data/monthly', ['year' => 2026, 'month' => 1])->assertRedirect();
        $snap1 = \App\Models\PeriodSnapshot::count();
        $this->actingAs($this->user)->post('/process-data/monthly', ['year' => 2026, 'month' => 1])->assertRedirect();
        $this->assertSame($snap1, \App\Models\PeriodSnapshot::count());
        $this->assertSame('closed', AccountingPeriod::where('year', 2026)->where('month', 1)->value('status'));
    }

    public function test_yearly_requires_12_months(): void
    {
        $this->actingAs($this->user)->post('/process-data/yearly', ['year' => 2026])
            ->assertSessionHasErrors('period');
    }
}
