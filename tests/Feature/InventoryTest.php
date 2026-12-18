<?php

namespace Tests\Feature;

use App\Inventory\Inventory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    private const PRODUCT = [
        'product_name' => 'Coffee mug',
        'quantity_in_stock' => '3',
        'price_per_item' => '0.10',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $disk = Storage::fake('local');
        $this->app->instance(Inventory::class, new Inventory($disk->path('')));
    }

    public function test_first_visit_is_empty_and_has_the_required_fields(): void
    {
        $this->get('/')->assertOk()
            ->assertSeeInOrder(['Product name', 'Quantity in stock', 'Price per item', 'Datetime submitted', 'Total value number', 'Grand total'])
            ->assertViewHas('inventory', [
                'products' => [],
                'total_quantity' => 0,
                'total_value' => '0.00',
            ]);
    }

    public function test_products_persist_as_json_and_return_newest_first_with_exact_totals(): void
    {
        $this->freezeTime();
        $first = $this->postJson('/products', self::PRODUCT + ['total_value' => '100'])
            ->assertCreated()
            ->assertJsonPath('products.0.total_value', '0.30')
            ->json('products.0');

        $this->travel(1)->second();
        $response = $this->postJson('/products', [
            'product_name' => '  पेन & Paper  ',
            'quantity_in_stock' => '12',
            'price_per_item' => '1.2',
            'submitted_at' => '2000-01-01',
        ])->assertCreated()
            ->assertJsonCount(2, 'products')
            ->assertJsonPath('products.0.product_name', 'पेन & Paper')
            ->assertJsonPath('products.0.price_per_item', '1.20')
            ->assertJsonPath('products.0.total_value', '14.40')
            ->assertJsonPath('products.1.id', $first['id'])
            ->assertJsonPath('total_quantity', 15)
            ->assertJsonPath('total_value', '14.70');

        $file = json_decode(Storage::disk('local')->get('inventory.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(2, $file);
        $this->assertSame('पेन & Paper', $file[0]['product_name']);
        $this->assertSame('0.10', $file[1]['price_per_item']);
        $this->assertArrayNotHasKey('total_value', $file[1]);
        $this->get('/')->assertOk()->assertViewHas('inventory', $response->json());
    }

    public function test_edit_preserves_the_id_submission_time_and_position_even_for_duplicate_names(): void
    {
        $this->freezeTime();
        $original = $this->postJson('/products', self::PRODUCT)->json('products.0');
        $this->travel(2)->minutes();
        $other = $this->postJson('/products', self::PRODUCT)->json('products.0');
        $this->travel(2)->minutes();

        $response = $this->patchJson('/products/'.$original['id'], [
            'id' => $other['id'],
            'product_name' => 'New mug',
            'quantity_in_stock' => '4',
            'price_per_item' => '8.75',
            'submitted_at' => '2100-02-01',
        ])->assertOk()
            ->assertJsonCount(2, 'products')
            ->assertJsonPath('products.0', $other)
            ->assertJsonPath('products.1.id', $original['id'])
            ->assertJsonPath('products.1.submitted_at', $original['submitted_at'])
            ->assertJsonPath('products.1.product_name', 'New mug')
            ->assertJsonPath('products.1.total_value', '35.00')
            ->assertJsonPath('total_value', '35.30');

        $this->get('/')->assertViewHas('inventory', $response->json());
    }

    public function test_empty_stock_and_free_items_are_allowed(): void
    {
        $this->postJson('/products', [
            'product_name' => 'Sample',
            'quantity_in_stock' => '0',
            'price_per_item' => '.99',
        ])->assertCreated()
            ->assertJsonPath('products.0.price_per_item', '0.99')
            ->assertJsonPath('total_value', '0.00');

        $this->postJson('/products', [
            'product_name' => 'Free item',
            'quantity_in_stock' => '5',
            'price_per_item' => '0',
        ])->assertCreated()
            ->assertJsonPath('products.0.price_per_item', '0.00')
            ->assertJsonPath('total_quantity', 5)
            ->assertJsonPath('total_value', '0.00');
    }

    public function test_missing_product_cannot_be_edited(): void
    {
        $this->patchJson('/products/'.Str::uuid(), self::PRODUCT)->assertNotFound();
        Storage::disk('local')->assertMissing('inventory.json');
    }

    #[DataProvider('invalidFields')]
    public function test_invalid_submissions_do_not_change_saved_products(string $key, mixed $value): void
    {
        $id = $this->postJson('/products', self::PRODUCT)->json('products.0.id');
        $before = Storage::disk('local')->get('inventory.json');
        $bad = array_replace(self::PRODUCT, [$key => $value]);

        $this->postJson('/products', $bad)->assertUnprocessable()->assertJsonValidationErrors($key);
        $this->patchJson('/products/'.$id, $bad)->assertUnprocessable()->assertJsonValidationErrors($key);
        $this->assertSame($before, Storage::disk('local')->get('inventory.json'));
    }

    public static function invalidFields(): array
    {
        return [
            ['product_name', '  '],
            ['product_name', str_repeat('x', 121)],
            ['quantity_in_stock', '1.2'],
            ['quantity_in_stock', '-1'],
            ['quantity_in_stock', '1000000'],
            ['price_per_item', '-2'],
            ['price_per_item', '1.001'],
            ['price_per_item', '3e2'],
            ['price_per_item', null],
        ];
    }
}
