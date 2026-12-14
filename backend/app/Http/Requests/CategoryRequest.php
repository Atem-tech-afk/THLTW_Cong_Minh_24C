<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; //quyen admin do middware ktra
    }
    //Chay truoc rules(): chuan hoa slug
    //Co gui slug thi chuan hoa slug, khong co thi tao slug tu name 
    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug($this->input('slug') ?: (string) $this->input('name')),
        ]);
    }
    public function rules(): array
    {
        //Khi sua: route co {category} lay id de bo qua chinh no
        //Khi them: route khong co {category} => $id = null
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
    //Thong bao loi tieng viet}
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