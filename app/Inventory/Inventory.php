<?php

namespace App\Inventory;

use Illuminate\Support\Str;
use RuntimeException;

final class Inventory
{
    public function __construct(private readonly string $directory) {}

    public function all(): array
    {
        return $this->withLock(LOCK_SH, fn () => $this->summary($this->read()));
    }

    public function save(array $product, ?string $id = null): array
    {
        return $this->withLock(LOCK_EX, function () use ($product, $id) {
            $rows = $this->read();

            if ($id === null) {
                array_unshift($rows, [
                    'id' => (string) Str::uuid(),
                    ...$product,
                    'submitted_at' => now('UTC')->toISOString(),
                ]);
            } else {
                $index = array_search($id, array_column($rows, 'id'), true);
                abort_if($index === false, 404, 'This product no longer exists.');
                $rows[$index] = array_replace($rows[$index], $product);
            }

            $summary = $this->summary($rows);
            $this->write($rows);

            return $summary;
        });
    }

    // Lock a stable file because the JSON file itself is replaced after every write.
    private function withLock(int $mode, callable $operation): array
    {
        $lock = fopen($this->directory.'/inventory.lock', 'c');

        try {
            if (! flock($lock, $mode)) {
                throw new RuntimeException('Could not lock the inventory.');
            }

            return $operation();
        } finally {
            fclose($lock);
        }
    }

    private function read(): array
    {
        $path = $this->directory.'/inventory.json';
        if (! is_file($path)) {
            return [];
        }

        $json = file_get_contents($path);
        $rows = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        if (! str_starts_with(ltrim($json), '[') || ! is_array($rows) || ! array_is_list($rows)) {
            throw new RuntimeException('Invalid inventory file.');
        }

        return $rows;
    }

    private function write(array $rows): void
    {
        $json = json_encode($rows, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n";
        $temporary = tempnam($this->directory, 'inventory-');

        try {
            if (file_put_contents($temporary, $json) !== strlen($json)
                || ! rename($temporary, $this->directory.'/inventory.json')) {
                throw new RuntimeException('Could not save the inventory.');
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }

    private function summary(array $rows): array
    {
        usort($rows, fn ($a, $b) => $b['submitted_at'] <=> $a['submitted_at']);

        // Prices are stored as decimal strings. All arithmetic uses integer cents.
        $total = 0;
        foreach ($rows as $index => $row) {
            $price = (int) str_replace('.', '', $row['price_per_item']);
            $value = $row['quantity_in_stock'] * $price;
            $rows[$index]['total_value'] = $this->decimal($value);
            $total += $value;
        }

        return [
            'products' => $rows,
            'total_quantity' => array_sum(array_column($rows, 'quantity_in_stock')),
            'total_value' => $this->decimal($total),
        ];
    }

    private function decimal(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }
}
