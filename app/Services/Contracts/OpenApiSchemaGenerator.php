<?php

namespace App\Services\Contracts;

final class OpenApiSchemaGenerator
{
    /**
     * @param  array<string, mixed>  $schema
     */
    public function generate(array $schema): string
    {
        return json_encode($this->schemaFor($schema), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private function schemaFor(array $node): array
    {
        $nonNullTypes = array_values(array_filter($node['types'], fn (string $type): bool => $type !== 'null'));

        if (count($nonNullTypes) > 1) {
            $schemas = array_map(fn (string $type): array => $this->simpleSchema($type, $node), $nonNullTypes);

            if ($node['nullable']) {
                $schemas[] = ['type' => 'null'];
            }

            return ['oneOf' => $schemas];
        }

        $type = $nonNullTypes[0] ?? 'null';
        $schema = $this->simpleSchema($type, $node);

        if ($node['nullable'] && $type !== 'null') {
            $schema['type'] = [$schema['type'], 'null'];
        }

        return $schema;
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private function simpleSchema(string $type, array $node): array
    {
        return match ($type) {
            'object' => $this->objectSchema($node),
            'array' => [
                'type' => 'array',
                'items' => is_array($node['item']) ? $this->schemaFor($node['item']) : new \stdClass,
            ],
            'integer' => ['type' => 'integer'],
            'number' => ['type' => 'number'],
            'boolean' => ['type' => 'boolean'],
            'string' => ['type' => 'string'],
            'null' => ['type' => 'null'],
            default => ['description' => 'Unknown schema'],
        };
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private function objectSchema(array $node): array
    {
        $properties = [];
        $required = [];

        foreach ($node['children'] as $child) {
            $properties[$child['key']] = $this->schemaFor($child);

            if (! $child['optional']) {
                $required[] = $child['key'];
            }
        }

        $schema = [
            'type' => 'object',
            'properties' => $properties,
        ];

        if ($required !== []) {
            $schema['required'] = $required;
        }

        return $schema;
    }
}
