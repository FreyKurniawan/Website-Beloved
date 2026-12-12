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
        $current = $this->route('product');
 
        return [
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['required', 'string', 'max:40', Rule::unique('products', 'sku')->ignore($current)],
            'category_id' => ['required', 'exists:categories,id'],
            'drop_id' => ['nullable', 'exists:drops,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'material' => ['nullable', 'string', 'max:150'],
            'gsm' => ['nullable', 'integer', 'min:50', 'max:1500'],
            'price' => ['required', 'integer', 'min:0'],
            'cost_price' => ['required', 'integer', 'min:0'],
            'discount_percent' => ['required', 'integer', 'min:0', 'max:90'],
            'status' => ['required_without:intent', 'nullable', 'in:draft,live,locked,archived'],
            'intent' => ['nullable', 'in:draft,publish'],
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:60'],
            'edition_no' => ['nullable', 'integer', 'min:1', 'max:999'],
            'max_per_account' => ['nullable', 'integer', 'min:1', 'max:10'],
            'release_at' => ['nullable', 'date'],
            'color' => [Rule::requiredIf(! $current), 'nullable', 'string', 'max:40'],
            'stock' => ['nullable', 'array'],
            'stock.*' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
