<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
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

    // Quy tắc kiểm tra dữ liệu đầu vào khi thêm hoặc cập nhật danh mục
    public function rules(): array
    {
        // Khi sửa: route có {category} thì lấy id để bỏ qua chính nó khi kiểm tra unique/parent_id
        // Khi thêm: route không có {category} => $id = null
        $id = $this->route('category')?->id;
        return [
            'parent_id' => ['nullable', 'integer', 'exists:categories,id', Rule::notIn([$id])],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:170', Rule::unique('categories', 'slug')->ignore($id)],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean']
        ];
    }

    // Thông báo lỗi tiếng Việt
    public function messages(): array
    {
        return [
            'parent_id.exists' => 'Danh mục cha không tồn tại.',
            'parent_id.not_in' => 'Danh mục cha không thể là chính nó.',
            'name.required' => 'Tên danh mục là bắt buộc.',
            'name.max' => 'Tên danh mục không được vượt quá :max ký tự.',
            'slug.unique' => 'Slug đã tồn tại, vui lòng chọn slug khác.',
            'is_active.boolean' => 'Trạng thái phải là giá trị boolean (0 hoặc 1).',
        ];
    }
}