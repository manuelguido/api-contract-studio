<?php

namespace Tests\Unit\Contracts;

use App\Services\Contracts\JsonContractAnalyzer;
use App\Services\Contracts\LaravelValidationRulesGenerator;
use App\Services\Contracts\OpenApiSchemaGenerator;
use App\Services\Contracts\TypeScriptContractGenerator;
use Tests\TestCase;

final class JsonContractAnalyzerTest extends TestCase
{
    public function test_it_detects_optional_nullable_and_inconsistent_fields(): void
    {
        $analysis = $this->analyzer()->analyze(<<<'JSON'
{
  "users": [
    {
      "id": 1,
      "email": "ada@example.com",
      "profile": {
        "name": "Ada Lovelace",
        "age": 36
      },
      "roles": ["admin", "editor"],
      "deleted_at": null
    },
    {
      "id": "usr_002",
      "email": "grace@example.com",
      "profile": {
        "name": "Grace Hopper"
      },
      "roles": [404],
      "active": true
    }
  ],
  "meta": {
    "page": 1,
    "next": null
  }
}
JSON);

        $id = $this->findNode($analysis['schema'], '$.users[].id');
        $age = $this->findNode($analysis['schema'], '$.users[].profile.age');
        $deletedAt = $this->findNode($analysis['schema'], '$.users[].deleted_at');
        $rolesItem = $this->findNode($analysis['schema'], '$.users[].roles[]');

        $this->assertTrue($id['inconsistent']);
        $this->assertSame(['integer', 'string'], $id['types']);
        $this->assertTrue($age['optional']);
        $this->assertTrue($deletedAt['optional']);
        $this->assertTrue($deletedAt['nullable']);
        $this->assertTrue($rolesItem['inconsistent']);
        $this->assertSame(2, $analysis['summary']['inconsistent']);
        $this->assertSame(3, $analysis['summary']['optional']);
        $this->assertSame(2, $analysis['summary']['nullable']);
    }

    public function test_it_generates_copyable_contract_artifacts(): void
    {
        $analysis = $this->analyzer()->analyze(<<<'JSON'
{
  "items": [
    { "id": 1, "name": "Notebook", "discount": null },
    { "id": 2, "name": "Pen", "sku": "PEN-01" }
  ]
}
JSON);

        $this->assertStringContainsString('export interface ApiContract', $analysis['artifacts']['typescript']);
        $this->assertStringContainsString('sku?: string;', $analysis['artifacts']['typescript']);
        $this->assertStringContainsString("'items.*.sku' => ['sometimes', 'string']", $analysis['artifacts']['laravel']);
        $this->assertStringContainsString('"required": [', $analysis['artifacts']['openapi']);
        $this->assertStringContainsString('"discount"', $analysis['artifacts']['openapi']);
    }

    private function analyzer(): JsonContractAnalyzer
    {
        return new JsonContractAnalyzer(
            new TypeScriptContractGenerator,
            new LaravelValidationRulesGenerator,
            new OpenApiSchemaGenerator,
        );
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private function findNode(array $node, string $path): array
    {
        if ($node['path'] === $path) {
            return $node;
        }

        foreach ($node['children'] as $child) {
            $match = $this->findNode($child, $path);

            if ($match !== []) {
                return $match;
            }
        }

        if (is_array($node['item'])) {
            $match = $this->findNode($node['item'], $path);

            if ($match !== []) {
                return $match;
            }
        }

        return [];
    }
}
