<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use App\Enums\EventType;
use Illuminate\Foundation\Http\FormRequest;

class EventRequest extends FormRequest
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
            'event_id' => [
                'required',
                'uuid',
            ],

            'type' => [
                'required',
                'string',
                Rule::enum(EventType::class),
            ],

            'timestamp' => [
                'required',
                'date',
            ],

            'environment' => [
                'required',
                'string',
                'max:100',
            ],

            'payload' => [
                'required',
                'array',
            ],
        ];
    }
}
