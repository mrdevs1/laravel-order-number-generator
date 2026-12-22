
<?php

namespace Tests\Feature;

use App\Services\OrderNumberGenerator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderNumberGeneratorTest extends TestCase
{
    use RefreshDatabase;

    private OrderNumberGenerator $generator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->generator = app(OrderNumberGenerator::class);

        $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));
    }

    public function test_it_generates_a_sequential_order_number(): void
    {
        $first = $this->generator->generate();
        $second = $this->generator->generate();

        $this->assertSame('ORD-20261222-000001', $first);
        $this->assertSame('ORD-20261222-000002', $second);
    }

    public function test_it_supports_custom_prefixes(): void
    {
        $orderNumber = $this->generator->generate('INV');

        $this->assertSame(
            'INV-20261222-000001',
            $orderNumber
        );
    }

    public function test_it_keeps_separate_sequences_for_different_prefixes(): void
    {
        $orderNumber = $this->generator->generate('INV');

        $this->generator->generate('ORD');

        $this->assertSame(
            'INV-20261222-000001',
            $orderNumber
        );
    }

    public function test_it_starts_a_new_sequence_on_a_new_date(): void
    {
        $first = $this->generator->generate();

        $this->travelTo(Carbon::parse('2026-12-23 09:00:00'));

        $second = $this->generator->generate();

        $this->assertSame('ORD-20261222-000001', $first);
        $this->assertSame('ORD-20261223-000001', $second);
    }

    public function test_it_normalizes_lowercase_prefixes(): void
    {
        $orderNumber = $this->generator->generate('inv');

        $this->assertSame(
            'INV-20261222-000001',
            $orderNumber
        );
    }

    public function test_it_rejects_an_invalid_prefix(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->generator->generate('123-INVALID');
    }

    public function test_it_rejects_a_prefix_longer_than_ten_characters(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->generator->generate('TOOLONGPREFIX');
    }

    public function test_it_stores_the_latest_sequence_value(): void
    {
        $this->generator->generate('ORD');
        $this->generator->generate('ORD');

        $this->assertDatabaseHas('order_number_sequences', [
            'sequence_key' => 'ORD:20261222',
            'current_value' => 2,
        ]);
    }
}
