<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            // Optional label for the issued token (e.g. "iphone-15",
            // "postman"), so a user can later revoke one device without
            // logging every device out.
            'device_name' => ['sometimes', 'string', 'max:255'],
        ];
    }
}
