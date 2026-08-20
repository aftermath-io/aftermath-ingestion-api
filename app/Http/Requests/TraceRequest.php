<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TraceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'trace_id' => [
                'required',
                'uuid',
            ],

            'started_at' => [
                'required',
                'numeric',
            ],

            'spans' => [
                'required',
                'array',
            ],

            'spans.*.span_id' => [
                'required',
                'uuid',
            ],

            'spans.*.parent_span_id' => [
                'nullable',
                'uuid',
            ],

            'spans.*.name' => [
                'required',
                'string',
            ],

            'spans.*.kind' => [
                'required',
                'string'
            ],

            'spans.*.status' => [
                'required',
                'string',
            ],

            'spans.*.started_at' => [
                'required',
                'numeric',
            ],

            'spans.*.finished_at' => [
                'nullable',
                'numeric',
            ],

            'spans.*.attributes' => [
                'nullable',
                'array',
            ],
        ];
    }
}
