<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VisitorSubmissionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'message' => ['required', 'string', 'max:5000'],
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        if (! app()->isLocale('dv')) {
            return [];
        }

        return [
            'name.required' => 'ނަން ލިޔުއްވާ.',
            'email.required' => 'އީމެއިލް އެޑްރެސް ލިޔުއްވާ.',
            'email.email' => 'ރަނގަޅު އީމެއިލް އެޑްރެހެއް ލިޔުއްވާ.',
            'message.required' => 'މެސެޖު ލިޔުއްވާ.',
            'max.string' => 'އަކުރުގެ ޢަދަދު :max އަށްވުރެ ގިނަވެގެން ނުވާނެއެވެ.',
            'string' => 'ލިޔުމަކުން ފުރުއްވާ.',
            'website.prohibited' => 'މެސެޖު ފޮނުވޭކަށް ނެތެވެ.',
        ];
    }
}
