<?php

namespace Modules\Groups\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Checks the answers against the questions the store set. */
class GroupApplicationRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['answers' => ['nullable', 'array'], ...collect($this->route('group')->questions)->mapWithKeys(fn (array $question, int $number): array => [
            "answers.{$number}" => [
                $question['is_required'] ? 'required' : 'nullable',
                ...$question['type'] === 'file' ? ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'] : ['string', 'max:2000'],
            ],
        ])];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'answers.*.required' => 'Please fill this in.',
            'answers.*.mimes' => 'Add a PDF, JPG or PNG file.',
            'answers.*.max' => 'This is too long, or the file is over 10 MB.',
        ];
    }
}
