<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id') ?? $this->route('product');

        return [
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'required|exists:brands,id',
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'name')->ignore($id),
            ],
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'slug')->ignore($id),
            ],
            'price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0|lt:price',
            'size_up_price' => 'nullable|numeric|min:0',
            'is_customizable' => 'nullable|boolean',
            'is_best_seller' => 'nullable|boolean',
            'allow_hot' => 'nullable|boolean',
            'allow_cold' => 'nullable|boolean',
            'max_toppings' => 'nullable|integer|min:0|max:10',
            'option_config' => 'nullable',
            'topping_ids' => 'nullable|array',
            'topping_ids.*' => 'exists:toppings,id',
            'stock' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:4096',
            'status' => 'required|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Vui lòng chọn danh mục.',
            'category_id.exists' => 'Danh mục không tồn tại.',
            'brand_id.required' => 'Vui lòng chọn thương hiệu/chuỗi.',
            'brand_id.exists' => 'Thương hiệu không tồn tại.',
            'name.required' => 'Vui lòng nhập tên món/sản phẩm.',
            'name.string' => 'Tên món/sản phẩm phải là chuỗi.',
            'name.max' => 'Tên món/sản phẩm không được vượt quá 255 ký tự.',
            'name.unique' => 'Tên món/sản phẩm này đã tồn tại trong menu, vui lòng đặt tên khác!',
            'slug.required' => 'Vui lòng nhập đường dẫn slug.',
            'slug.unique' => 'Đường dẫn slug đã tồn tại.',
            'price.required' => 'Vui lòng nhập giá sản phẩm.',
            'price.numeric' => 'Giá sản phẩm phải là số.',
            'price.min' => 'Giá sản phẩm không được nhỏ hơn 0.',
            'sale_price.numeric' => 'Giá khuyến mãi phải là số.',
            'sale_price.lt' => 'Giá khuyến mãi phải nhỏ hơn giá niêm yết.',
            'size_up_price.numeric' => 'Giá nâng Size L phải là số.',
            'stock.required' => 'Vui lòng nhập số lượng tồn kho.',
            'stock.integer' => 'Số lượng tồn kho phải là số nguyên.',
            'image.image' => 'File tải lên phải là hình ảnh.',
            'image.mimes' => 'Hình ảnh chỉ chấp nhận các định dạng: JPG, JPEG, PNG, WEBP, GIF.',
            'image.max' => 'Hình ảnh không được vượt quá 4MB.',
            'status.required' => 'Vui lòng chọn trạng thái.',
            'status.boolean' => 'Trạng thái không hợp lệ.',
        ];
    }
}
