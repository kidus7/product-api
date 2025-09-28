<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'page'        => ['sometimes','integer','min:1'],
            'limit'       => ['sometimes','integer','min:1','max:100'],

            'min_price'   => ['sometimes','numeric','min:0'],
            'max_price'   => ['sometimes','numeric','min:0','gte:min_price'],

            // Accept YYYY-MM-DD
            'created_from'=> ['sometimes','date'],
            'created_to'  => ['sometimes','date','after_or_equal:created_from'],
        ];
    }
}
