<?php

namespace App\Http\Requests\Api;

class CityRequest extends CatalogRequest
{
    public function rules(): array
    {
        return [
            'name' => $this->field('string', 'max:255'),
            'photo' => $this->imageRules('photo'),
        ];
    }
}
