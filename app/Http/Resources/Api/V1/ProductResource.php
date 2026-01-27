<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Helpers\FileUploadHelper;

class ProductResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'image' => $this->image,
            'image_url' => FileUploadHelper::getUrl($this->image),
            'description' => $this->description,
            'price' => (string) $this->price,
            'stock' => $this->stock,
            'category' => $this->whenLoaded('category') ? new CategoryResource($this->category) : null,
            'user' => $this->whenLoaded('user') ? new \App\Http\Resources\Api\V1\UserResource($this->user) : null,
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
