<?php

namespace Modules\Reviews\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Reviews\Enums\RejectReason;

class ModerationRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'publish' => ['required', 'boolean'],
            'reason' => ['exclude_if:publish,true', 'required', Rule::enum(RejectReason::class)],
        ];
    }

    public function reason(): ?RejectReason
    {
        return $this->boolean('publish') ? null : $this->enum('reason', RejectReason::class);
    }
}
