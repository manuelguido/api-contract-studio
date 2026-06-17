# API Contract Studio

Developer-facing Laravel/Inertia/Vue demo for analyzing JSON API responses and generating reusable contract artifacts.

## Features

- Paste or load sample JSON payloads.
- Validate JSON with clear error messages.
- Infer nested objects, arrays, nullable fields, optional fields inside arrays of objects, and mixed-type inconsistencies.
- Visualize the inferred structure as a tree.
- Generate copy-ready TypeScript, Laravel validation rules, and a basic OpenAPI schema.

## Stack

- Laravel 13
- Inertia.js 3
- Vue 3 + TypeScript
- Tailwind CSS 4
- PHPUnit, Pint, Larastan, vue-tsc

## Local Setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
```

Run the full local dev stack:

```bash
composer dev
```

Or run the pieces separately:

```bash
php artisan serve
npm run dev
```

## Quality Checks

```bash
php artisan test
composer lint:check
composer types:check
npm run types:check
npm run build
```

## Architecture Notes

The analyzer is intentionally stateless and service-based:

- `App\Services\Contracts\JsonContractAnalyzer`
- `TypeScriptContractGenerator`
- `LaravelValidationRulesGenerator`
- `OpenApiSchemaGenerator`

The controller only validates the request, calls the analyzer, and returns JSON for the Vue UI.
