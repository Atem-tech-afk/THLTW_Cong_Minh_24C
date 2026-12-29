<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    // Cho phép mọi request đi qua bước này (quyền admin do middleware kiểm tra)
    public function authorize(): bool
    {
        return true;
    }

    // Chạy trước rules(): chuẩn hóa slug
    // Có gửi slug thì chuẩn hóa slug, không có thì tạo slug từ name
    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug($this->input('slug') ?: (string) $this->input('name')),
        ]);
    }

    // Quy tắc kiểm tra dữ liệu đầu vào khi thêm hoặc cập nhật sản phẩm
    public function rules(): array
    {
        // Khi sửa: route có {product} lấy id để bỏ qua chính nó
        // Khi thêm: route không có {product} => $id = null
        $id = $this->route('product')?->id;

        return [
            'category_id'       => ['required', 'integer', 'exists:categories,id'],
            'name'              => ['required', 'string', 'max:255'],
            'slug'              => ['required', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($id)],
            'sku'               => ['required', 'string', 'max:255', Rule::unique('products', 'sku')->ignore($id)],
            'thumbnail'         => ['nullable', 'string', 'max:255'],
            'short_description' => ['nullable', 'string'],
            'description'       => ['nullable', 'string'],
            'price'             => ['required', 'numeric', 'min:0'],
            'sale_price'        => ['nullable', 'numeric', 'min:0', 'lte:price'],
            'is_featured'       => ['sometimes', 'boolean'],
            'is_active'         => ['sometimes', 'boolean'],
        ];
    }

    // Thông báo lỗi tiếng Việt
    public function messages(): array
    {
        return [
            'category_id.required' => 'Danh mục là bắt buộc.',
            'category_id.integer'  => 'Danh mục không hợp lệ.',
            'category_id.exists'   => 'Danh mục không tồn tại.',
            'name.required'        => 'Tên sản phẩm là bắt buộc.',
            'name.max'             => 'Tên sản phẩm không được vượt quá :max ký tự.',
            'slug.required'        => 'Slug là bắt buộc.',
            'slug.max'             => 'Slug không được vượt quá :max ký tự.',
            'slug.unique'          => 'Slug đã tồn tại, vui lòng chọn slug khác.',
            'sku.required'         => 'Mã SKU là bắt buộc.',
            'sku.max'              => 'Mã SKU không được vượt quá :max ký tự.',
            'sku.unique'           => 'Mã SKU đã tồn tại, vui lòng chọn mã khác.',
            'thumbnail.max'        => 'Đường dẫn ảnh đại diện không được vượt quá :max ký tự.',
            'price.required'       => 'Giá sản phẩm là bắt buộc.',
            'price.numeric'        => 'Giá sản phẩm phải là số.',
            'price.min'            => 'Giá sản phẩm không được nhỏ hơn :min.',
            'sale_price.numeric'   => 'Giá khuyến mãi phải là số.',
            'sale_price.min'       => 'Giá khuyến mãi không được nhỏ hơn :min.',
            'sale_price.lte'       => 'Giá khuyến mãi không được lớn hơn giá gốc.',
            'is_featured.boolean'  => 'Trạng thái nổi bật phải là giá trị boolean (0 hoặc 1).',
            'is_active.boolean'    => 'Trạng thái phải là giá trị boolean (0 hoặc 1).',
        ];
    }
}
