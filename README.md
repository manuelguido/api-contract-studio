# API Contract Studio

API Contract Studio turns an example JSON response into a practical contract review workspace. It helps backend and frontend developers understand the shape of an API payload, spot risky inconsistencies, and generate initial contract artifacts without leaving the browser.

The tool is useful when a team has a real payload before it has a formal schema. Paste a response, run the analyzer, inspect the inferred structure, review warnings, and copy TypeScript, Laravel validation, or OpenAPI output as a starting point.

## Why It Exists

Sample responses are common during integration work. They are not a complete contract, but they can still answer the questions that usually block implementation:

- Which fields exist?
- Which fields appear optional inside arrays of objects?
- Which fields are nullable?
- Which fields have inconsistent types?
- What TypeScript shape would describe this sample?
- What Laravel validation rules would catch the obvious shape constraints?
- What OpenAPI schema can start the documentation process?

API Contract Studio keeps the scope focused on analysis and handoff. It does not try to become a contract registry, collaboration tool, or API management platform.

## Analysis Model

The analyzer recursively builds a schema tree from the submitted JSON. It records type information, example values, field presence, and JSON paths, then uses that model to drive both the UI and generated artifacts.

It detects:

- objects
- arrays
- strings
- integers
- numbers
- booleans
- null values
- optional fields inside object arrays
- nullable fields
- mixed-type fields
- representative sample values
- field presence counts
- root and nested JSON paths

It also produces a summary:

- total fields
- object count
- array count
- optional field count
- nullable field count
- inconsistent field count

Mixed-type fields produce warnings such as:

```text
$.users[].id has mixed types: integer, string
```

## Generated Outputs

### TypeScript

Object roots become an `ApiContract` interface. Non-object roots become an `ApiContract` type alias. Optional fields use `?`, nullable values include `null`, and mixed values become union types where possible.

### Laravel Validation Rules

The generator emits a PHP array suitable as a starting point for Laravel request validation:

- optional fields use `sometimes`
- required fields use `required`
- nullable fields include `nullable`
- arrays and objects map to `array`
- integers, numbers, booleans, and strings map to their Laravel validation rule equivalents
- mixed-type fields receive comments instead of pretending to have a single safe type

### OpenAPI

The OpenAPI output is a JSON Schema fragment:

- object properties
- required fields
- array item schemas
- nullable values
- `oneOf` for mixed non-null types

It is meant as a starting schema, not a fully authored API document.

## Studio Workflow

The studio screen has three main areas:

- sample payloads and JSON input
- analysis summary and detected structure tree
- generated output tabs

The bundled examples cover commerce responses, user sync payloads, and webhook events. You can load an example, mutate the JSON, and run analysis again.

Generated outputs are copyable from the active output tab, so the tool works as a short feedback loop rather than a long setup process.

## API Endpoint

```text
POST /analyze
```

The request must contain:

```json
{
  "json": "{ \"id\": 1 }"
}
```

The controller validates:

- `json` is required
- `json` is a string
- `json` is at most `200000` characters

Invalid JSON returns a 422 JSON response with a Laravel-style `errors.json` payload.

## Code Map

```text
app/Http/Controllers/Contracts/AnalyzeContractController.php
    Validates input, handles JSON exceptions, and returns analysis JSON.

app/Services/Contracts/JsonContractAnalyzer.php
    Decodes JSON, builds the merged schema tree, creates summaries,
    warnings, and generated artifacts.

app/Services/Contracts/TypeScriptContractGenerator.php
    Generates interface/type output.

app/Services/Contracts/LaravelValidationRulesGenerator.php
    Generates Laravel validation rule arrays.

app/Services/Contracts/OpenApiSchemaGenerator.php
    Generates an OpenAPI-compatible JSON schema fragment.

resources/js/pages/Studio.vue
    JSON input, sample payloads, analysis calls, summary, and layout.

resources/js/components/contract/ContractTree.vue
    Recursive schema tree with optional, nullable, and mixed badges.

resources/js/components/contract/OutputPanel.vue
    TypeScript, Laravel, and OpenAPI output tabs with copy action.
```

## Stack

| Layer | Tools |
| --- | --- |
| Backend | Laravel 13, PHP 8.3+, Inertia Laravel |
| Frontend | Vue 3, TypeScript, Vite, Tailwind CSS 4 |
| Analysis | PHP service classes |
| Quality | PHPUnit, Pint, Larastan, ESLint, Prettier, vue-tsc |

## Local Setup

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

Configure the database connection in `.env` before running migrations.

```bash
php artisan migrate
```

Run the development stack:

```bash
composer dev
```

Or run Laravel and Vite separately:

```bash
php artisan serve
npm run dev
```

## Build

```bash
npm run build
```

The repository also includes:

```bash
npm run build:ssr
```

## Tests And Quality

Run the backend test script:

```bash
composer test
```

The script clears config, runs Pint in check mode, runs PHPStan through `composer types:check`, and then runs PHPUnit.

Run individual checks:

```bash
composer lint:check
composer types:check
npm run lint:check
npm run format:check
npm run types:check
```

Apply formatting fixes:

```bash
composer lint
npm run lint
npm run format
```

Run the combined check script:

```bash
composer ci:check
```

## Test Coverage

The current tests cover:

- valid `/analyze` responses
- invalid JSON validation errors
- optional field detection
- nullable field detection
- inconsistent type detection
- generated TypeScript, Laravel, and OpenAPI artifacts

## Accuracy Notes

The analyzer infers from examples. It cannot know fields that are absent from the sample. It treats optional fields based on whether they are missing from sibling objects in the same array/object scope.

If an API has polymorphic envelopes, conditional fields, versioned shapes, or undocumented enum values, the generated contracts should be reviewed by a developer before use.

## Current Limits

- No saved contract library.
- No OpenAPI import.
- No enum inference.
- No format inference for dates, UUIDs, emails, or URLs.
- No comparison between two payloads.
- No shared workspace or persistent project history.

## Contributing

The analyzer is deliberately split into small services. New inference behavior should be covered with unit tests before expanding the UI.

Useful next steps:

- enum candidate detection
- date/email/URL format hints
- schema diff between two payloads
- downloadable artifact files
- improved OpenAPI component naming
- frontend tests around error states and copy behavior

Before opening a pull request, run:

```bash
composer test
npm run lint:check
npm run format:check
npm run types:check
npm run build
```

## License

API Contract Studio is open-sourced under the MIT license. See `LICENSE`.
