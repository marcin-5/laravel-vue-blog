<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('group'));
    }

    public function rules(): array
    {
        $config = config('blogger');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'footer' => ['nullable', 'string'],
            'is_published' => ['sometimes', 'boolean'],
            'allow_registration' => ['sometimes', 'boolean'],
            'locale' => ['sometimes', 'string', 'in:' . implode(',', $config['supported_locales'])],
            'sidebar' => [
                'sometimes',
                'integer',
                'between:' . $config['limits']['sidebar']['min'] . ',' . $config['limits']['sidebar']['max']
            ],
            'page_size' => [
                'sometimes',
                'integer',
                'min:' . $config['limits']['page_size']['min'],
                'max:' . $config['limits']['page_size']['max']
            ],
            'theme' => ['nullable', 'array:light,dark'],
            'theme.light' => ['nullable', 'array'],
            'theme.light.*' => ['string'],
            'theme.dark' => ['nullable', 'array'],
            'theme.dark.*' => ['string'],
        ];
    }

    public function getGroupData(): array
    {
        $validated = $this->validated();
        $data = [];

        $fields = [
            'name',
            'content',
            'footer',
            'is_published',
            'allow_registration',
            'locale',
            'sidebar',
            'page_size',
            'theme'
        ];

        foreach ($fields as $field) {
            if (array_key_exists($field, $validated)) {
                $data[$field] = $validated[$field];
                if (in_array($field, ['is_published', 'allow_registration'])) {
                    $data[$field] = (bool) $validated[$field];
                }
                if (in_array($field, ['sidebar', 'page_size'])) {
                    $data[$field] = (int) $validated[$field];
                }
            }
        }

        return $data;
    }
}
