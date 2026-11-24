<?php

namespace App\Livewire\Forms;

use App\Enums\DocumentRole;
use Illuminate\Validation\Rule;
use Livewire\Form;

// the "share with someone" box: its fields and its rules, in one place
class ShareForm extends Form
{
    public string $email = '';

    public string $role = 'editor';

    protected function rules(): array
    {
        return [
            'email' => ['required', 'email', Rule::exists('users', 'email')],
            'role' => ['required', Rule::in([DocumentRole::Editor->value, DocumentRole::Viewer->value])],
        ];
    }

    protected function messages(): array
    {
        return ['email.exists' => 'Nobody with this email has a Quillmate account yet.'];
    }
}
