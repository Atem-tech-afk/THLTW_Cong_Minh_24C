<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_variant_id' => [$this->isMethod('post') ? 'required' : 'prohibited', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_variant_id.required' => 'Vui lòng chọn phân loại sản phẩm.',
            'product_variant_id.integer' => 'Mã phân loại sản phẩm không hợp lệ.',
            'product_variant_id.prohibited' => 'Không được đổi phân loại của dòng giỏ hàng.',
            'quantity.required' => 'Vui lòng nhập số lượng.',
            'quantity.integer' => 'Số lượng phải là số nguyên.',
            'quantity.min' => 'Số lượng tối thiểu là 1.',
            'quantity.max' => 'Mỗi lần chỉ mua tối đa 100 sản phẩm.',
        ];
    }
}
