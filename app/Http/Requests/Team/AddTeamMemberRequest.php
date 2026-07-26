<?php

namespace App\Http\Requests\Team;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                'exists:users,id',
                // Prevent adding someone who is already on the team.
                Rule::unique('team_user', 'user_id')->where('team_id', $this->route('team')?->id),
            ],
            'role' => ['sometimes', Rule::in(['owner', 'member'])],
        ];
    }
}
