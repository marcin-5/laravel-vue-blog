<?php

namespace App\Http\Requests\Blogger;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GroupMembersIndexRequest extends FormRequest
{
    private const int MAX_ITEMS_PER_PAGE = 500;

    private const array SORTABLE_COLUMNS = ['email', 'name', 'joined_at', 'role'];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $perPageRules = $this->query('per_page') === 'all'
            ? ['required', Rule::in(['all'])]
            : ['required', 'integer', 'min:1'];

        return [
            'per_page' => $perPageRules,
            'sort_by' => ['required', 'string', Rule::in(self::SORTABLE_COLUMNS)],
            'sort_dir' => ['required', 'string', Rule::in(['asc', 'desc'])],
        ];
    }

    /**
     * Prepare the filters for validation, falling back instead of rejecting malformed values.
     */
    protected function prepareForValidation(): void
    {
        $perPage = $this->query('per_page', 10);
        if ((!is_string($perPage) && !is_int($perPage))
            || ($perPage !== 'all' && (!ctype_digit((string) $perPage) || (int) $perPage < 1))) {
            $perPage = 10;
        }

        if ($perPage !== 'all' && (int) $perPage > self::MAX_ITEMS_PER_PAGE) {
            $perPage = self::MAX_ITEMS_PER_PAGE;
        }

        $sortBy = $this->query('sort_by', 'email');
        if (!is_string($sortBy) || !in_array($sortBy, self::SORTABLE_COLUMNS, true)) {
            $sortBy = 'email';
        }

        $sortDirection = $this->query('sort_dir', 'asc');
        if (!in_array($sortDirection, ['asc', 'desc'], true)) {
            $sortDirection = 'asc';
        }

        $this->merge([
            'per_page' => $perPage,
            'sort_by' => $sortBy,
            'sort_dir' => $sortDirection,
        ]);
    }
}
