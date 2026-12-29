<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BrandRequest extends FormRequest
{
    // Cho phép mọi request đi qua bước này (quyền admin do middleware kiểm tra)
    public function authorize(): bool
    {
        return true; // quyền admin do middleware kiểm tra
    }

    // Chạy trước rules(): chuẩn hóa slug
    // Có gửi slug thì chuẩn hóa slug, không có thì tạo slug từ name
    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug($this->input('slug') ?: (string) $this->input('name')),
        ]);
    }

    // Quy tắc kiểm tra dữ liệu đầu vào khi thêm hoặc cập nhật thương hiệu
    public function rules(): array
    {
        // Khi sửa: route có {brand} lấy id để bỏ qua chính nó
        // Khi thêm: route không có {brand} => $id = null
        $id = $this->route('brand')?->id;

        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:170', Rule::unique('brands', 'slug')->ignore($id)],
            'logo' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    // Thông báo lỗi tiếng Việt
    public function messages(): array
    {
        return [
            'name.required' => 'Tên thương hiệu là bắt buộc.',
            'name.max' => 'Tên thương hiệu không được vượt quá :max ký tự.',
            'slug.required' => 'Slug là bắt buộc.',
            'slug.unique' => 'Slug đã tồn tại, vui lòng chọn slug khác.',
            'sort_order.integer' => 'Thứ tự sắp xếp phải là số nguyên.',
            'sort_order.min' => 'Thứ tự sắp xếp không được nhỏ hơn :min.',
            'is_active.boolean' => 'Trạng thái phải là giá trị boolean (0 hoặc 1).',
        ];
    }
}
