<?php

namespace App\Http\Requests\Blogger;

use App\Enums\GroupRole;
use App\Models\Group;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGroupMemberRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $group = $this->route('group');
        $member = $this->route('user');

        return $group instanceof Group
            && $member instanceof User
            && ($this->user()?->can('manageMember', [$group, $member]) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::enum(GroupRole::class)],
        ];
    }
}
