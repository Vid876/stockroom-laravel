<?php

namespace Tests\Unit;

use App\Inventory\Inventory;
use JsonException;
use PHPUnit\Framework\TestCase;

class InventoryFileTest extends TestCase
{
    private string $directory;

    private Inventory $inventory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/stockroom-'.bin2hex(random_bytes(8));
        mkdir($this->directory);
        $this->inventory = new Inventory($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (['inventory.json', 'inventory.lock'] as $file) {
            if (is_file($this->directory.'/'.$file)) {
                unlink($this->directory.'/'.$file);
            }
        }
        rmdir($this->directory);
    }

    public function test_unordered_records_are_sorted_by_timestamp_and_summed_in_cents(): void
    {
        $rows = [
            ['id' => 'a', 'product_name' => 'A', 'quantity_in_stock' => 999999, 'price_per_item' => '999999.99', 'submitted_at' => '2026-01-01T00:00:00.000001Z'],
            ['id' => 'b', 'product_name' => 'B', 'quantity_in_stock' => 1, 'price_per_item' => '0.09', 'submitted_at' => '2026-01-01T00:00:00.000002Z'],
        ];
        file_put_contents($this->directory.'/inventory.json', json_encode($rows));

        $inventory = $this->inventory->all();
        $this->assertSame(['b', 'a'], array_column($inventory['products'], 'id'));
        $this->assertSame('999998990000.01', $inventory['products'][1]['total_value']);
        $this->assertSame('999998990000.10', $inventory['total_value']);
    }

    public function test_invalid_json_is_never_overwritten(): void
    {
        $path = $this->directory.'/inventory.json';
        file_put_contents($path, '[{');

        $this->expectException(JsonException::class);
        try {
            $this->inventory->save(['product_name' => 'A', 'quantity_in_stock' => 1, 'price_per_item' => '1.00']);
        } finally {
            $this->assertSame('[{', file_get_contents($path));
        }
    }
}
