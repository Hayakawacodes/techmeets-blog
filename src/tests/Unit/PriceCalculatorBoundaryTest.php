<?php

namespace Tests\Unit;

use App\Services\PriceCalculator;
use PHPUnit\Framework\TestCase;

class PriceCalculatorBoundaryTest extends TestCase
{
    private PriceCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new PriceCalculator();
    }

    // 境界値: 割引率0%（有効範囲の下限）
    public function test_discount_at_lower_boundary()
    {
        $result = $this->calculator->applyDiscount(1000, 0);
        $this->assertEquals(1000, $result);
    }

    // 境界値: 割引率100%（有効範囲の上限）
    public function test_discount_at_upper_boundary()
    {
        $result = $this->calculator->applyDiscount(1000, 100);
        $this->assertEquals(0, $result);
    }

    // 直前値: 割引率-1（下限の1つ手前 → 無効）
    public function test_discount_below_lower_boundary()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculator->applyDiscount(1000, -1);
    }

    // 直後値: 割引率101（上限の1つ超 → 無効）
    public function test_discount_above_upper_boundary()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calculator->applyDiscount(1000, 101);
    }

    // 境界値: 値段0（有効範囲の下限）
    public function test_total_with_price_at_lower_boundary()
    {
        // 準備
        $price = 0;
        $quantity = 2;

        // 実行
        $result = $this->calculator->calculateTotal($price, $quantity);

        // 検証
        $this->assertSame(0, $result);
    }

    // 直前値: 値段-1（下限の1つ手前 → 無効）
    public function test_total_with_price_below_lower_boundary()
    {
        // 準備
        $price = -1;
        $quantity = 2;

        // 検証（例外は、実行する前に「発生するはず」と宣言しておく）
        $this->expectException(\InvalidArgumentException::class);

        // 実行
        $this->calculator->calculateTotal($price, $quantity);
    }

    // 境界値: 個数0（有効範囲の下限）
    public function test_total_with_quantity_at_lower_boundary()
    {
        // 準備
        $price = 100;
        $quantity = 0;

        // 実行
        $result = $this->calculator->calculateTotal($price, $quantity);

        // 検証
        $this->assertSame(0, $result);
    }

    // 直前値: 個数-1（下限の1つ手前 → 無効）
    public function test_total_with_quantity_below_lower_boundary()
    {
        // 準備
        $price = 100;
        $quantity = -1;

        // 検証（例外は、実行する前に「発生するはず」と宣言しておく）
        $this->expectException(\InvalidArgumentException::class);

        // 実行
        $this->calculator->calculateTotal($price, $quantity);
    }
}
