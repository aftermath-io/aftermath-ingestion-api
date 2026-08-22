# Event Payload Contract

Send events to:

```text
POST /api/ingest/{dsn}
```

Every request requires a non-empty `events` array. Each event requires an `event_id` UUID, a valid date `timestamp`, an `environment`, an event `type`, and a `payload`. There is also the option to add a `trace_id` to group events into traces. Each event is published as an individual Kafka message. See the [trace payload contract](trace-payload.md) to submit the corresponding trace and span data.

```json
{
  "events": [
    {
      "event_id": "9c2a8d2e-b5af-4fce-8d2e-6c02d77b707e",
      "trace_id": "9c2a8d2e-b5af-4fce-8d2e-6c02d77b707e",
      "type": "exception",
      "timestamp": "2026-08-17T12:00:00Z",
      "environment": "production",
      "payload": {}
    }
  ]
}
```

`type` is either `exception` or `log`. The API accepts the common Sentry SDK field names and publishes the normalized payload below to Kafka.

## Exception events

Exception payloads are normalized to a severity and one or more exception values:

```json
{
  "level": "error",
  "exception": {
    "values": [
      {
        "type": "RuntimeException",
        "message": "Unable to connect",
        "mechanism": {
          "type": "generic",
          "handled": false
        },
        "handled": false,
        "stacktrace": [
          {
            "file": "/app/Worker.php",
            "function": "handle",
            "module": "App\\Jobs\\Worker",
            "line": 42,
            "column": 9,
            "in_app": true,
            "context_line": "throw $exception;",
            "pre_context": [],
            "post_context": [],
            "variables": {
              "job_id": "123"
            }
          }
        ]
      }
    ]
  },
  "metadata": {
    "tags": {
      "service": "worker"
    },
    "contexts": {
      "runtime": {
        "name": "PHP"
      }
    }
  }
}
```

The API accepts exceptions from `payload.exception.values`, `payload.exceptions`, `payload.exception`, or `payload.error`. Each normalized exception has:

| Field | Source fields | Notes |
| --- | --- | --- |
| `type` | `type`, `name`, `class` | Defaults to `Error`. |
| `message` | `value`, `message`, `error` | Nullable. |
| `mechanism` | `mechanism` | Preserved as an object. |
| `handled` | `handled`, `mechanism.handled` | Nullable boolean. |
| `stacktrace` | `stacktrace.frames`, `frames` | Always an array. |

Stack-frame fields are normalized as follows: `filename`, `abs_path`, or `file` becomes `file`; `function` or `function_name` becomes `function`; and `lineno`/`line`/`line_number` and `colno`/`column`/`column_number` become `line` and `column`. Frame locals from `vars` or `locals` become `variables`.

## Log events

Log payloads are normalized to a severity and a log entry:

```json
{
  "level": "warning",
  "log": {
    "message": "Could not process order %s",
    "formatted_message": "Could not process order 42",
    "parameters": [
      42
    ],
    "logger": "orders"
  },
  "metadata": {
    "contexts": {
      "runtime": {
        "name": "PHP"
      }
    }
  }
}
```

The API reads log content from `payload.logentry`, `payload.log`, or top-level fields in `payload`.

| Normalized field | Source fields | Default |
| --- | --- | --- |
| `level` | `level`, `severity`, `log.level` | `info` |
| `log.message` | `logentry.message`, `log.message`, `message`, `formatted` | Empty string |
| `log.formatted_message` | `formatted`, `formatted_message` | `null` |
| `log.parameters` | `params`, `parameters` | Empty array |
| `log.logger` | `logger` | `null` |

## Metadata

For both event types, source fields that are not part of the normalized exception or log structure are retained under `payload.metadata`. This includes SDK context such as `tags`, `contexts`, user data, request data, and breadcrumbs.
