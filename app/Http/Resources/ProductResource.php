<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * بيانات المنتج: يستخدمها مسؤول المشتل، وتصفح العملاء.
 * العلاقات (الفئة، نوع النبات، التربة، البذور، المشتل) تظهر فقط إذا حُمّلت.
 *
 * @mixin \App\Models\Product
 */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'product_type' => $this->product_type?->value,
            'price' => (float) $this->price,
            'stock_quantity' => $this->stock_quantity,
            'in_stock' => $this->stock_quantity > 0,
            'is_active' => $this->is_active,
            'image_url' => $this->image_path ? Storage::disk('public')->url($this->image_path) : null,
            'package' => $this->package_amount !== null ? [
                'amount' => (float) $this->package_amount,
                'unit' => $this->package_unit,
            ] : null,

            'nursery' => $this->whenLoaded('nursery', fn () => [
                'id' => $this->nursery->id,
                'name' => $this->nursery->name,
            ]),
            'category' => $this->whenLoaded('category', fn () => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ] : null),
            'plant_type' => $this->whenLoaded('plantType', fn () => $this->plantType ? [
                'id' => $this->plantType->id,
                'common_name' => $this->plantType->common_name,
                'light_level' => $this->plantType->light_level?->value,
                'space_size' => $this->plantType->space_size?->value,
                'care_level' => $this->plantType->care_level?->value,
            ] : null),
            'soil_type' => $this->whenLoaded('soilType', fn () => $this->soilType ? [
                'id' => $this->soilType->id,
                'name' => $this->soilType->name,
            ] : null),
            'seed_details' => $this->whenLoaded('seedDetail', fn () => $this->seedDetail ? [
                'sowing_instructions' => $this->seedDetail->sowing_instructions,
                'planting_season' => $this->seedDetail->planting_season,
                'germination_days' => $this->seedDetail->germination_days,
                'germination_care' => $this->seedDetail->germination_care,
                'germination_soil_id' => $this->seedDetail->germination_soil_id,
            ] : null),

            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
