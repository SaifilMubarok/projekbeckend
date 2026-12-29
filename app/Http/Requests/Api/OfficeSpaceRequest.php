<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class OfficeSpaceRequest extends CatalogRequest
{
    public function rules(): array
    {
        return [
            'name' => $this->field('string', 'max:255'),
            'city_id' => [...$this->field('integer', 'min:1'), Rule::exists('cities', 'id')->withoutTrashed()],
            'thumbnail' => $this->imageRules('thumbnail'),
            'address' => $this->field('string', 'max:255'),
            'about' => [...$this->field('string'), function ($key, $value, $fail) {
                if (strlen($value) > 65535) {
                    $fail('Deskripsi maksimal 65535 byte.');
                }
            }],
            'price' => $this->field('integer', 'min:1', 'max:4294967295'),
            'duration' => $this->field('integer', 'min:1', 'max:4294967295'),
            'is_open' => $this->field('boolean'),
            'is_full_booked' => $this->field('boolean'),
            'is_popular' => ['sometimes', 'boolean'],
            'rating' => ['sometimes', 'nullable', 'numeric', 'between:0,5', 'decimal:0,1'],
        ];
    }
}
