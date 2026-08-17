# Aftermath Ingestion API

## Commands

- Install and initialize a local checkout: `composer run setup`. This creates `.env`, generates the app key, runs migrations, installs frontend dependencies, and builds assets.
- Run the application development processes: `composer run dev` (Laravel's `artisan dev` command).
- Build frontend assets: `npm run build`; run the Vite watcher: `npm run dev`.
- Run the complete PHP test suite: `composer test`. It clears cached configuration first.
- Run one test file: `php artisan test tests/Feature/ExampleTest.php`.
- Run one test method: `php artisan test --filter=test_the_application_returns_a_successful_response`.
- Check PHP formatting: `vendor/bin/pint --test`; apply formatting: `vendor/bin/pint`.

Tests use PHPUnit. `phpunit.xml` configures an in-memory SQLite database, synchronous queues, and array-backed cache, session, and mail drivers.

## Architecture

This is a Laravel 13 API that accepts ingestion events and publishes them directly to Kafka:

1. `routes/api.php` registers `POST /api/ingest/{dsn}` with the invokable `IngestController`.
2. `EventRequest` authorizes, validates, and normalizes the event envelope: `event_id` (UUID), `type`, `timestamp`, `environment`, and array `payload`.
3. `IngestController` passes only `$request->validated()` and the route `dsn` to `KafkaEventPublisher`, then returns `202 Accepted`.
4. `KafkaEventPublisher` serializes the validated envelope as the Kafka message body and uses the DSN as the Kafka message key. It publishes synchronously to the configured events topic.

Kafka configuration is centralized in `config/kafka.php`. Local defaults in `.env.example` point at `kafka:29092` and the `aftermath-events` topic. `php artisan test:check-kafka-publish` is a long-running consumer for observing messages on that topic.

## Repository Conventions

- Keep HTTP controllers thin: request-specific validation belongs in `app/Http/Requests`, while Kafka integration stays in `app/Services`.
- `EventRequest` normalizes SDK-specific payloads before validation. Exception events use `payload.level` and `payload.exception.values[]`; log events use `payload.level` and `payload.log`. Keep unmodeled SDK context under `payload.metadata`.
- Add supported event types as backed cases in `App\Enums\EventType`; update the matching payload normalizer and validation rules in `EventRequest` with each new type.
- Preserve the Kafka message contract: the route DSN is the message key, and the full validated event envelope is the JSON message body.
- API failures are rendered as JSON by the exception configuration in `bootstrap/app.php` for `api/*` requests.
- Follow `.editorconfig`: UTF-8, LF endings, four-space indentation for PHP and JavaScript, and two-space indentation for YAML.
