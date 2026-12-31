<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'store_id' => $this->store_id,
            'shipper_id' => $this->shipper_id,
            'order_code' => $this->order_code,
            'receiver_name' => $this->receiver_name,
            'phone' => $this->phone,
            'address' => $this->address,
            'customer_lat' => $this->customer_lat,
            'customer_lng' => $this->customer_lng,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status ?? 'unpaid',
            'payment_expired_at' => $this->payment_expired_at,
            'order_type' => $this->order_type ?? 'delivery',
            'is_manual_pos' => (bool) ($this->is_manual_pos ?? false),
            'voucher_code' => $this->voucher_code,
            'discount_amount' => $this->discount_amount ?? 0,
            'shipping_fee' => $this->shipping_fee ?? 0,
            'delivery_distance_km' => $this->delivery_distance_km ?? 0,
            'shipper_earning' => $this->shipper_earning ?? 0,
            'total_amount' => $this->total_amount,
            'points_earned' => $this->points_earned ?? 0,
            'points_awarded' => (bool) ($this->points_awarded ?? false),
            'note' => $this->note,
            'cancel_reason' => $this->cancel_reason,
            'status' => $this->status,
            'lifecycle_status' => $this->lifecycle_status ?? 'pending',
            'ready_at' => $this->ready_at,
            'delivered_at' => $this->delivered_at,
            'user' => new UserResource($this->whenLoaded('user')),
            'store' => $this->whenLoaded('store'),
            'shipper' => $this->whenLoaded('shipper'),
            'order_details' => OrderDetailResource::collection($this->whenLoaded('orderDetails')),
            'status_histories' => $this->whenLoaded('statusHistories'),
            'delivery_assignments' => $this->whenLoaded('deliveryAssignments'),
            'delivery_failure' => $this->whenLoaded('deliveryFailure'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
