<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // team_id is deliberately not updatable here - moving a project to
        // a different team is a bigger operation (it would orphan the
        // access rights of everyone currently working its tasks) and is
        // out of scope for a simple PATCH.
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['sometimes', Rule::in(['active', 'on_hold', 'completed', 'cancelled'])],
            'deadline' => ['nullable', 'date'],
        ];
    }
}
