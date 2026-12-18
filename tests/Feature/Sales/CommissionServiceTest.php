<?php
namespace Tests\Feature\Sales;

use App\Services\CommissionService;
use Tests\TestCase;

class CommissionServiceTest extends TestCase
{
    private CommissionService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = app(CommissionService::class);
    }

    public function test_missing_or_incomplete_config_returns_null(): void
    {
        $this->assertNull($this->svc->calculate([1], '111000.00', '100000.00', null));
        $this->assertNull($this->svc->calculate([1], '111000.00', '100000.00', []));
        $this->assertNull($this->svc->calculate([1], '111000.00', '100000.00', ['rate_percent' => 5]));
        $this->assertNull($this->svc->calculate([1], '111000.00', '100000.00', ['basis' => 'revenue_excl_tax']));
        $this->assertNull($this->svc->calculate([1], '111000.00', '100000.00', ['basis' => 'unknown', 'rate_percent' => 5]));
        $this->assertNull($this->svc->calculate([1], '111000.00', '100000.00', ['basis' => 'revenue_excl_tax', 'rate_percent' => -1]));
        $this->assertNull($this->svc->calculate([1], '111000.00', '100000.00', ['basis' => 'revenue_excl_tax', 'rate_percent' => 'abc']));
    }

    public function test_single_salesperson_excl_tax_default_share_100(): void
    {
        $result = $this->svc->calculate([1], '111000.00', '100000.00', [
            'basis' => 'revenue_excl_tax', 'rate_percent' => 5,
        ]);
        $this->assertSame('5000.00', $result);
    }

    public function test_single_salesperson_incl_tax_with_share_percent(): void
    {
        $result = $this->svc->calculate([1], '111000.00', '100000.00', [
            'basis' => 'revenue_incl_tax', 'rate_percent' => 10, 'share_percent' => 50,
        ]);
        $this->assertSame('5550.00', $result);
    }

    public function test_single_salesperson_invalid_share_returns_null(): void
    {
        $this->assertNull($this->svc->calculate([1], '111000.00', '100000.00', [
            'basis' => 'revenue_excl_tax', 'rate_percent' => 5, 'share_percent' => 0,
        ]));
        $this->assertNull($this->svc->calculate([1], '111000.00', '100000.00', [
            'basis' => 'revenue_excl_tax', 'rate_percent' => 5, 'share_percent' => 101,
        ]));
    }

    public function test_multiple_salespeople_require_shares_map_entry(): void
    {
        $config = [
            'basis' => 'revenue_excl_tax', 'rate_percent' => 5,
            'shares' => ['1' => 60, '2' => 40],
        ];
        $this->assertSame('3000.00', $this->svc->calculate([1, 2], '111000.00', '100000.00', $config, 1));
        $this->assertSame('2000.00', $this->svc->calculate([1, 2], '111000.00', '100000.00', $config, 2));
        $this->assertNull($this->svc->calculate([1, 2], '111000.00', '100000.00', $config));
        $this->assertNull($this->svc->calculate([1, 2], '111000.00', '100000.00', $config, 99));
        $this->assertNull($this->svc->calculate([1, 2], '111000.00', '100000.00', [
            'basis' => 'revenue_excl_tax', 'rate_percent' => 5,
        ], 1));
        $this->assertNull($this->svc->calculate([1, 2], '111000.00', '100000.00', [
            'basis' => 'revenue_excl_tax', 'rate_percent' => 5, 'shares' => ['1' => 'abc', '2' => 40],
        ], 1));
    }
}
