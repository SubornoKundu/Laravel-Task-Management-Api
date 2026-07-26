<?php

namespace App\Http\Requests\Task;

use App\Models\Project;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Membership in the parent project's team is checked in the
        // controller via TaskPolicy::create().
        return true;
    }

    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['sometimes', Rule::in(['todo', 'in_progress', 'in_review', 'done'])],
            'priority' => ['sometimes', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id', $this->assigneeMustBeTeamMember()],
            'due_date' => ['nullable', 'date'],
        ];
    }

    /**
     * A task can only be assigned to someone who actually belongs to the
     * project's team - assigning it to an unrelated user would be a
     * silent, confusing access-control bug.
     */
    protected function assigneeMustBeTeamMember(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (! $value) {
                return;
            }

            $project = Project::find($this->input('project_id'));

            if ($project && ! $project->team->members()->whereKey($value)->exists()) {
                $fail('The selected user is not a member of this project\'s team.');
            }
        };
    }
}
