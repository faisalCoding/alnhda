<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VisitorResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'phone' => $this->phone,
            'email' => $this->email,
            'form_name' => $this->form_name,
            'message' => $this->message,
            'ai_category' => $this->ai_category?->value,
            'ai_category_label' => $this->ai_category?->label(),
            'ai_priority' => $this->ai_priority?->value,
            'ai_priority_label' => $this->ai_priority?->label(),
            'ai_summary' => $this->ai_summary,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
