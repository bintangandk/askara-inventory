<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'initial_stock' => ['sometimes', 'required', 'integer', 'min:0'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Product name is required.',
            'name.max' => 'Product name may not be greater than 255 characters.',
            'initial_stock.required' => 'Initial stock is required.',
            'initial_stock.integer' => 'Initial stock must be an integer.',
            'initial_stock.min' => 'Initial stock must be at least 0.',
            'photo.image' => 'The photo file must be an image.',
            'photo.mimes' => 'The photo must be a file of type: jpg, jpeg, png, webp.',
            'photo.max' => 'The photo may not be greater than 2 MB.',
        ];
    }
}
