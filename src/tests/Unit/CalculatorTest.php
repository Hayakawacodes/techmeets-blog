<?php // ここからPHPのコードが始まることを示す

// このファイルの「住所」（名前空間）。tests/Unit フォルダに対応している
namespace Tests\Unit;

// PHPUnitが用意しているテスト用の親クラスを読み込む
use PHPUnit\Framework\TestCase;

// TestCase を継承（extends）すると、assertEquals などの確認用メソッドが使えるようになる
class CalculatorTest extends TestCase
{
    // 足し算のテスト。メソッド名を「test」で始めると、PHPUnitがテストとして自動で実行する
    // 「: void」は、このメソッドが値を何も返さないという意味
    public function test_addition(): void
    {
        // 2 + 2 を計算して、結果を変数 $result に入れる
        $result = 2 + 2;

        // 1つ目の「期待する値（4）」と、2つ目の「実際の値（$result）」が等しいか確認する
        // 等しければテスト成功、違っていればテスト失敗になる
        $this->assertEquals(4, $result);
    }

    // 引き算のテスト
    public function test_subtraction(): void
    {
        // 5 - 3 を計算して、結果を変数 $result に入れる
        $result = 5 - 3;

        // 期待する値（2）と、実際の値（$result）が等しいか確認する
        $this->assertEquals(2, $result);
    }
}
