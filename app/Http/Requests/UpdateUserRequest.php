<?php
// app/Http/Requests/UpdateUserRequest.php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $this->user->id,
            'password' => ['sometimes', 'confirmed', Rules\Password::defaults()],
            'role' => 'sometimes|in:admin,user,moderator',
            'status' => 'sometimes|in:active,inactive,suspended',
            'avatar' => 'nullable|image|max:2048',
        ];
    }
}
