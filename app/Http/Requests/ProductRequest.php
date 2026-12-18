<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'product_name' => ['bail', 'required', 'string', 'max:120', 'not_regex:/[\x00-\x1F\x7F]/u'],
            'quantity_in_stock' => ['bail', 'required', 'regex:/\A[0-9]{1,6}\z/'],
            'price_per_item' => ['bail', 'required', 'regex:/\A(?:[0-9]{1,6}(?:\.[0-9]{1,2})?|\.[0-9]{1,2})\z/'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_name.not_regex' => 'Use a single line of text.',
            'quantity_in_stock.regex' => 'Enter a whole number from 0 to 999,999.',
            'price_per_item.regex' => 'Enter a price from 0 to 999,999.99 with up to two decimal places.',
        ];
    }

    public function product(): array
    {
        $fields = $this->validated();
        [$dollars, $cents] = array_pad(explode('.', (string) $fields['price_per_item']), 2, '');

        return [
            'product_name' => $fields['product_name'],
            'quantity_in_stock' => (int) $fields['quantity_in_stock'],
            'price_per_item' => (int) $dollars.'.'.str_pad($cents, 2, '0'),
        ];
    }
}
