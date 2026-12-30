<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// 商品の操作には、まだ認可がない（未ログインでも操作できる）
// 後で認可を付けても使えるように、どのテストもログインした状態で実行する
class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    // ===== 正常系 =====

    public function test_index_shows_products()
    {
        // 準備
        $this->createProduct(['name' => 'りんご', 'price' => 1200, 'stock' => 5]);
        $this->createProduct(['name' => 'みかん', 'stock' => 0]);

        // 実行
        $response = $this->get(route('products.index'));

        // 検証
        $response->assertOk();
        $response->assertViewIs('products.index');
        $response->assertSee('りんご');
        $response->assertSee('1,200円');
        $response->assertSee('5個');
        $response->assertSee('みかん');
        $response->assertSee('在庫切れ');
    }

    public function test_index_shows_10_products_per_page()
    {
        // 準備（1ページの件数より1件多く作る）
        for ($i = 1; $i <= 11; $i++) {
            $this->createProduct(['name' => "商品{$i}"]);
        }

        // 実行
        $firstPage = $this->get(route('products.index'));
        $secondPage = $this->get(route('products.index', ['page' => 2]));

        // 検証
        $firstPage->assertOk();
        $secondPage->assertOk();
        $this->assertCount(10, $firstPage->viewData('products'));
        $this->assertCount(1, $secondPage->viewData('products'));
        $this->assertSame(11, $firstPage->viewData('products')->total());
    }

    public function test_product_detail_shows_product()
    {
        // 準備
        $product = $this->createProduct([
            'name' => '詳細の商品',
            'price' => 3000,
            'description' => '詳細の説明です。',
        ]);

        // 実行
        $response = $this->get(route('products.show', $product));

        // 検証
        $response->assertOk();
        $response->assertViewIs('products.show');
        $response->assertSee('詳細の商品');
        $response->assertSee('3,000円');
        $response->assertSee('詳細の説明です。');
    }

    public function test_create_page_shows_categories()
    {
        // 準備
        $categories = ['食品', '日用品', '家電', '本'];

        // 実行
        $response = $this->get(route('products.create'));

        // 検証
        $response->assertOk();
        $response->assertViewIs('products.create');
        $response->assertSeeInOrder($categories);
    }

    public function test_product_can_be_created()
    {
        // 準備
        $data = $this->validData();

        // 実行
        $response = $this->post(route('products.store'), $data);

        // 検証
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('products.index'));
        $response->assertSessionHas('success', '商品を登録しました');
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseHas('products', $data);
    }

    public function test_description_can_be_empty()
    {
        // 準備（説明は任意の項目）
        $data = $this->validData(['description' => '']);

        // 実行
        $response = $this->post(route('products.store'), $data);

        // 検証
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', ['name' => $data['name'], 'description' => null]);
    }

    public function test_edit_page_shows_current_values()
    {
        // 準備
        $product = $this->createProduct(['name' => '編集前の商品']);

        // 実行
        $response = $this->get(route('products.edit', $product));

        // 検証
        $response->assertOk();
        $response->assertViewIs('products.edit');
        $response->assertSee('編集前の商品');
    }

    public function test_product_can_be_updated()
    {
        // 準備
        $product = $this->createProduct();
        $data = [
            'name' => '更新後の商品',
            'price' => 999,
            'description' => '更新後の説明',
            'stock' => 7,
            'category' => '家電',
        ];

        // 実行
        $response = $this->put(route('products.update', $product), $data);

        // 検証
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('products.show', $product));
        $response->assertSessionHas('success', '商品を更新しました');
        $this->assertDatabaseHas('products', ['id' => $product->id] + $data);
    }

    public function test_product_can_be_deleted()
    {
        // 準備（消す商品と、残す商品を作る）
        $product = $this->createProduct();
        $remainingProduct = $this->createProduct();

        // 実行
        $response = $this->delete(route('products.destroy', $product));

        // 検証
        $response->assertRedirect(route('products.index'));
        $response->assertSessionHas('success', '商品を削除しました');
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseHas('products', ['id' => $remainingProduct->id]);
    }

    // ===== 異常系 =====

    public function test_required_fields_must_be_filled_when_creating()
    {
        // 準備
        $data = $this->validData(['name' => '', 'price' => '', 'stock' => '', 'category' => '']);

        // 実行
        $response = $this->post(route('products.store'), $data);

        // 検証
        $response->assertSessionHasErrors(['name', 'price', 'stock', 'category']);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_required_fields_must_be_filled_when_updating()
    {
        // 準備
        $product = $this->createProduct();
        $data = $this->validData(['name' => '', 'price' => '', 'stock' => '', 'category' => '']);

        // 実行
        $response = $this->put(route('products.update', $product), $data);

        // 検証
        $response->assertSessionHasErrors(['name', 'price', 'stock', 'category']);
        $this->assertDatabaseHas('products', ['id' => $product->id] + $this->validData());
    }

    public function test_price_and_stock_must_be_integers()
    {
        // 準備
        $data = $this->validData(['price' => '10.5', 'stock' => 'たくさん']);

        // 実行
        $response = $this->post(route('products.store'), $data);

        // 検証
        $response->assertSessionHasErrors(['price', 'stock']);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_category_must_be_in_the_list()
    {
        // 準備
        $data = $this->validData(['category' => '存在しないカテゴリー']);

        // 実行
        $response = $this->post(route('products.store'), $data);

        // 検証
        $response->assertSessionHasErrors(['category']);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_missing_product_returns_404()
    {
        // 準備（存在しないIDを使う）
        $missingId = 999;

        // 実行
        $showResponse = $this->get(route('products.show', $missingId));
        $editResponse = $this->get(route('products.edit', $missingId));
        $updateResponse = $this->put(route('products.update', $missingId), $this->validData());
        $deleteResponse = $this->delete(route('products.destroy', $missingId));

        // 検証
        $showResponse->assertNotFound();
        $editResponse->assertNotFound();
        $updateResponse->assertNotFound();
        $deleteResponse->assertNotFound();
    }

    // ===== 境界値 =====

    // 境界値: 商品名255文字・説明1000文字（どちらも有効範囲の上限）
    public function test_name_and_description_at_max_length_are_valid()
    {
        // 準備
        $data = $this->validData([
            'name' => str_repeat('あ', 255),
            'description' => str_repeat('い', 1000),
        ]);

        // 実行
        $response = $this->post(route('products.store'), $data);

        // 検証
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', $data);
    }

    // 直後値: 商品名256文字（上限の1つ超 → 無効）
    public function test_name_with_256_characters_is_invalid()
    {
        // 準備
        $data = $this->validData(['name' => str_repeat('あ', 256)]);

        // 実行
        $response = $this->post(route('products.store'), $data);

        // 検証
        $response->assertSessionHasErrors(['name']);
        $this->assertDatabaseCount('products', 0);
    }

    // 直後値: 説明1001文字（上限の1つ超 → 無効）
    public function test_description_with_1001_characters_is_invalid()
    {
        // 準備
        $data = $this->validData(['description' => str_repeat('い', 1001)]);

        // 実行
        $response = $this->post(route('products.store'), $data);

        // 検証
        $response->assertSessionHasErrors(['description']);
        $this->assertDatabaseCount('products', 0);
    }

    // 境界値: 価格0円・在庫0個（どちらも有効範囲の下限）
    public function test_price_and_stock_of_zero_are_valid()
    {
        // 準備
        $data = $this->validData(['price' => 0, 'stock' => 0]);

        // 実行
        $response = $this->post(route('products.store'), $data);

        // 検証
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', $data);
    }

    // 直前値: 価格 -1円（下限の1つ下 → 無効）
    public function test_price_of_minus_one_is_invalid()
    {
        // 準備
        $data = $this->validData(['price' => -1]);

        // 実行
        $response = $this->post(route('products.store'), $data);

        // 検証
        $response->assertSessionHasErrors(['price']);
        $this->assertDatabaseCount('products', 0);
    }

    // 直前値: 在庫 -1個（下限の1つ下 → 無効）
    public function test_stock_of_minus_one_is_invalid()
    {
        // 準備
        $data = $this->validData(['stock' => -1]);

        // 実行
        $response = $this->post(route('products.store'), $data);

        // 検証
        $response->assertSessionHasErrors(['stock']);
        $this->assertDatabaseCount('products', 0);
    }

    // ===== テストで共通に使う処理 =====

    // 正しい入力データ。変えたい項目だけを渡すと上書きできる
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => '正しい商品',
            'price' => 500,
            'description' => '正しい説明',
            'stock' => 10,
            'category' => '食品',
        ], $overrides);
    }

    // 商品を作る（Factory がないので create() を使う）
    private function createProduct(array $overrides = []): Product
    {
        return Product::create($this->validData($overrides));
    }
}
