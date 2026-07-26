<?php

namespace App\Http\Requests\Task;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['sometimes', Rule::in(['todo', 'in_progress', 'in_review', 'done'])],
            'priority' => ['sometimes', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id', $this->assigneeMustBeTeamMember()],
            'due_date' => ['nullable', 'date'],
        ];
    }

    protected function assigneeMustBeTeamMember(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (! $value) {
                return;
            }

            $task = $this->route('task');

            if ($task && ! $task->project->team->members()->whereKey($value)->exists()) {
                $fail('The selected user is not a member of this task\'s team.');
            }
        };
    }
}
