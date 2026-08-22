<?php

namespace App\Http\Requests;

use App\Enums\EventType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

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
     * Normalize SDK-specific exception and log representations before validation.
     */
    protected function prepareForValidation(): void
    {
        $events = $this->input('events');

        if (! is_array($events)) {
            return;
        }

        $this->merge([
            'events' => array_map(function (mixed $event): mixed {
                if (! is_array($event) || ! isset($event['payload']) || ! is_array($event['payload'])) {
                    return $event;
                }

                $event['payload'] = match (EventType::tryFrom((string) ($event['type'] ?? ''))) {
                    EventType::Exception => $this->normalizeExceptionPayload($event['payload']),
                    EventType::Log => $this->normalizeLogPayload($event['payload']),
                    default => $event['payload'],
                };

                return $event;
            }, $events),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $eventRules = [
            'event_id' => [
                'required',
                'uuid',
            ],

            'trace_id' => [
                'nullable',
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

            'payload.level' => [
                'required',
                'string',
            ],

            'payload.exception' => [
                'required_if:type,exception',
                'array',
            ],

            'payload.exception.values' => [
                'required_if:type,exception',
                'array',
                'min:1',
            ],

            'payload.exception.values.*.type' => [
                'required_if:type,exception',
                'string',
            ],

            'payload.exception.values.*.message' => [
                'nullable',
                'string',
            ],

            'payload.exception.values.*.mechanism' => [
                'nullable',
                'array',
            ],

            'payload.exception.values.*.handled' => [
                'nullable',
                'boolean',
            ],

            'payload.exception.values.*.stacktrace' => [
                'array',
            ],

            'payload.exception.values.*.stacktrace.*.file' => [
                'nullable',
                'string',
            ],

            'payload.exception.values.*.stacktrace.*.function' => [
                'nullable',
                'string',
            ],

            'payload.exception.values.*.stacktrace.*.module' => [
                'nullable',
                'string',
            ],

            'payload.exception.values.*.stacktrace.*.line' => [
                'nullable',
            ],

            'payload.exception.values.*.stacktrace.*.column' => [
                'nullable',
            ],

            'payload.exception.values.*.stacktrace.*.in_app' => [
                'nullable',
                'boolean',
            ],

            'payload.exception.values.*.stacktrace.*.context_line' => [
                'nullable',
                'string',
            ],

            'payload.exception.values.*.stacktrace.*.pre_context' => [
                'array',
            ],

            'payload.exception.values.*.stacktrace.*.post_context' => [
                'array',
            ],

            'payload.exception.values.*.stacktrace.*.variables' => [
                'array',
            ],

            'payload.log' => [
                'required_if:type,log',
                'array',
            ],

            'payload.log.message' => [
                'required_if:type,log',
                'string',
            ],

            'payload.log.formatted_message' => [
                'nullable',
                'string',
            ],

            'payload.log.parameters' => [
                'array',
            ],

            'payload.log.logger' => [
                'nullable',
                'string',
            ],

            'payload.metadata' => [
                'array',
            ],
        ];

        $rules = [
            'events' => [
                'required',
                'array',
                'min:1',
            ],
            'events.*' => [
                'array',
            ],
        ];

        foreach ($eventRules as $attribute => $eventRule) {
            $rules["events.*.{$attribute}"] = array_map(
                fn (ValidationRule|array|string $rule): ValidationRule|array|string => is_string($rule)
                    ? str_replace('required_if:type,', 'required_if:events.*.type,', $rule)
                    : $rule,
                $eventRule,
            );
        }

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function normalizeExceptionPayload(array $payload): array
    {
        $values = data_get($payload, 'exception.values')
            ?? $payload['exceptions']
            ?? $payload['exception']
            ?? $payload['error']
            ?? [];

        if (! is_array($values)) {
            $values = ['message' => $values];
        }

        if (! array_is_list($values)) {
            $values = [$values];
        }

        return [
            'level' => $this->stringValue($payload['level'] ?? $payload['severity'] ?? 'error'),
            'exception' => [
                'values' => array_values(array_map(
                    fn (mixed $value): array => $this->normalizeExceptionValue(
                        is_array($value) ? $value : ['message' => $value],
                    ),
                    $values,
                )),
            ],
            'metadata' => Arr::except($payload, ['level', 'severity', 'exception', 'exceptions', 'error']),
        ];
    }

    /**
     * @param  array<string, mixed>  $value
     * @return array<string, mixed>
     */
    private function normalizeExceptionValue(array $value): array
    {
        $frames = data_get($value, 'stacktrace.frames') ?? $value['frames'] ?? [];

        return [
            'type' => $this->stringValue($value['type'] ?? $value['name'] ?? $value['class'] ?? 'Error'),
            'message' => $this->nullableStringValue($value['value'] ?? $value['message'] ?? $value['error'] ?? null),
            'mechanism' => $value['mechanism'] ?? null,
            'handled' => $value['handled'] ?? data_get($value, 'mechanism.handled'),
            'stacktrace' => array_values(array_map(
                fn (mixed $frame): array => $this->normalizeStackFrame(
                    is_array($frame) ? $frame : ['function' => $frame],
                ),
                is_array($frames) ? $frames : [],
            )),
        ];
    }

    /**
     * @param  array<string, mixed>  $frame
     * @return array<string, mixed>
     */
    private function normalizeStackFrame(array $frame): array
    {
        return [
            'file' => $this->nullableStringValue($frame['filename'] ?? $frame['abs_path'] ?? $frame['file'] ?? null),
            'function' => $this->nullableStringValue($frame['function'] ?? $frame['function_name'] ?? null),
            'module' => $this->nullableStringValue($frame['module'] ?? null),
            'line' => $frame['lineno'] ?? $frame['line'] ?? $frame['line_number'] ?? null,
            'column' => $frame['colno'] ?? $frame['column'] ?? $frame['column_number'] ?? null,
            'in_app' => $frame['in_app'] ?? null,
            'context_line' => $this->nullableStringValue($frame['context_line'] ?? null),
            'pre_context' => $frame['pre_context'] ?? [],
            'post_context' => $frame['post_context'] ?? [],
            'variables' => $frame['vars'] ?? $frame['locals'] ?? [],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function normalizeLogPayload(array $payload): array
    {
        $log = $payload['logentry'] ?? $payload['log'] ?? [];
        $log = is_array($log) ? $log : ['message' => $log];

        return [
            'level' => $this->stringValue($payload['level'] ?? $payload['severity'] ?? $log['level'] ?? 'info'),
            'log' => [
                'message' => $this->stringValue(
                    $log['message']
                    ?? $payload['message']
                    ?? $log['formatted']
                    ?? $payload['formatted']
                    ?? '',
                ),
                'formatted_message' => $this->nullableStringValue(
                    $log['formatted']
                    ?? $log['formatted_message']
                    ?? $payload['formatted']
                    ?? null,
                ),
                'parameters' => $log['params'] ?? $log['parameters'] ?? $payload['parameters'] ?? [],
                'logger' => $this->nullableStringValue($log['logger'] ?? $payload['logger'] ?? null),
            ],
            'metadata' => Arr::except($payload, [
                'level',
                'severity',
                'logentry',
                'log',
                'message',
                'formatted',
                'parameters',
                'logger',
            ]),
        ];
    }

    private function stringValue(mixed $value): string
    {
        return is_string($value) ? $value : (string) $value;
    }

    private function nullableStringValue(mixed $value): ?string
    {
        return $value === null ? null : $this->stringValue($value);
    }
}
