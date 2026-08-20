# Trace Payload Contract

Send traces to:

```text
POST /api/ingest/{dsn}/trace
```

Every request requires a trace UUID, a numeric start timestamp, and an array of spans. A successful request returns `202 Accepted`. The API publishes the validated request body to the configured Kafka traces topic, using the route DSN as the message key.

```json
{
  "trace_id": "9c2a8d2e-b5af-4fce-8d2e-6c02d77b707e",
  "started_at": 1773576000.123,
  "spans": [
    {
      "span_id": "2b7e1516-28ae-4e2d-a6ab-f7158809cf4f",
      "parent_span_id": null,
      "name": "GET /orders/{id}",
      "kind": "server",
      "status": "ok",
      "started_at": 1773576000.123,
      "finished_at": 1773576000.456,
      "attributes": {
        "http.method": "GET",
        "http.status_code": 200
      }
    }
  ]
}
```

## Trace fields

| Field | Required | Type | Notes |
| --- | --- | --- | --- |
| `trace_id` | Yes | UUID | Identifies the trace. |
| `started_at` | Yes | Number | Trace start timestamp. |
| `spans` | Yes | Array | May be empty. |

## Span fields

Each item in `spans` has the following fields:

| Field | Required | Type | Notes |
| --- | --- | --- | --- |
| `span_id` | Yes | UUID | Identifies the span. |
| `parent_span_id` | No | UUID or `null` | Identifies the parent span when applicable. |
| `name` | Yes | String | Human-readable operation name. |
| `started_at` | Yes | Number | Span start timestamp. |
| `finished_at` | No | Number or `null` | Span end timestamp. |
| `attributes` | No | Object | Additional span attributes. |
