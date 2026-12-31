<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Khi tạo đơn hàng mới
        if ($this->isMethod('post')) {
            return [
                'receiver_name' => 'required|string|max:255',
                'phone' => 'required|string|max:20',
                'address' => 'required_unless:order_type,pickup|nullable|string|max:255',
                'store_id' => 'nullable|exists:stores,id',
                'payment_method' => 'required|string|max:100',
                'order_type' => 'nullable|in:delivery,pickup',
                'is_manual_pos' => 'nullable|boolean',
                'auto_dispatch_now' => 'nullable|boolean',
                'customer_lat' => 'nullable|numeric',
                'customer_lng' => 'nullable|numeric',
                'delivery_distance_km' => 'nullable|numeric|min:0',
                'voucher_code' => 'nullable|string|max:50',
                'discount_amount' => 'nullable|numeric|min:0',
                'shipping_fee' => 'nullable|numeric|min:0',
                'note' => 'nullable|string',
                'items' => 'required|array|min:1',
                'items.*.product_id' => 'required|exists:products,id',
                'items.*.quantity' => 'required|integer|min:1',
                'items.*.size' => 'nullable|string|max:30',
                'items.*.sugar_level' => 'nullable|string|max:60',
                'items.*.ice_level' => 'nullable|string|max:60',
                'items.*.toppings' => 'nullable|array',
                'items.*.note' => 'nullable|string',
            ];
        }

        // Khi cập nhật đơn hàng
        return [
            'receiver_name' => 'sometimes|required|string|max:255',
            'phone' => 'sometimes|required|string|max:20',
            'address' => 'sometimes|required|string|max:255',
            'payment_method' => 'sometimes|required|string|max:100',
            'order_type' => 'nullable|in:delivery,pickup',
            'voucher_code' => 'nullable|string|max:50',
            'discount_amount' => 'nullable|numeric|min:0',
            'shipping_fee' => 'nullable|numeric|min:0',
            'total_amount' => 'sometimes|required|numeric|min:0',
            'note' => 'nullable|string',
            'status' => 'sometimes|required|integer|in:0,1,2,3,4',
        ];
    }

    public function messages(): array
    {
        return [
            'receiver_name.required' => 'Vui lòng nhập tên người nhận.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'address.required' => 'Vui lòng nhập địa chỉ giao hàng.',
            'address.required_unless' => 'Vui lòng nhập địa chỉ khi chọn giao hàng tận nơi.',
            'store_id.exists' => 'Chi nhánh cửa hàng không tồn tại.',
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',
            'items.required' => 'Đơn hàng phải có ít nhất một sản phẩm.',
            'items.*.product_id.required' => 'Mã sản phẩm là bắt buộc.',
            'items.*.product_id.exists' => 'Sản phẩm không tồn tại.',
            'items.*.quantity.required' => 'Số lượng là bắt buộc.',
            'items.*.quantity.min' => 'Số lượng sản phẩm tối thiểu là 1.',
        ];
    }
}
