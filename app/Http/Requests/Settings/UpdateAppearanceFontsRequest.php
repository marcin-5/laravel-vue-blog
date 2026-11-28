<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAppearanceFontsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $fontOptions = 'data/font-options.json'
                |> resource_path(...)
                |> file_get_contents(...)
                |> (static fn($x) => json_decode($x, true, flags: JSON_THROW_ON_ERROR));
        $fontValues = array_column($fontOptions, 'value');

        return [
            'font_nav' => ['sometimes', 'nullable', 'string', Rule::in($fontValues)],
            'font_body' => ['sometimes', 'nullable', 'string', Rule::in($fontValues)],
        ];
    }
}
