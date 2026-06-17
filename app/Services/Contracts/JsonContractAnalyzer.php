<?php

namespace App\Services\Contracts;

use JsonException;
use stdClass;

final readonly class JsonContractAnalyzer
{
    public function __construct(
        private TypeScriptContractGenerator $typescript,
        private LaravelValidationRulesGenerator $laravel,
        private OpenApiSchemaGenerator $openApi,
    ) {}

    /**
     * @return array<string, mixed>
     *
     * @throws JsonException
     */
    public function analyze(string $json): array
    {
        $decoded = json_decode(
            $json,
            associative: false,
            depth: 512,
            flags: JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING,
        );

        $schema = $this->inferMergedNode('root', '$', [$decoded], 1);
        $summary = $this->summarize($schema);

        return [
            'schema' => $schema,
            'summary' => $summary,
            'artifacts' => [
                'typescript' => $this->typescript->generate($schema),
                'laravel' => $this->laravel->generate($schema),
                'openapi' => $this->openApi->generate($schema),
            ],
            'warnings' => $this->warnings($schema),
        ];
    }

    /**
     * @param  array<int, mixed>  $values
     * @return array<string, mixed>
     */
    private function inferMergedNode(string $key, string $path, array $values, int $scopeTotal): array
    {
        $types = $this->uniqueTypes($values);
        $nonNullTypes = array_values(array_filter($types, fn (string $type): bool => $type !== 'null'));
        $primaryType = count($nonNullTypes) === 1 ? $nonNullTypes[0] : (count($nonNullTypes) === 0 ? 'null' : 'mixed');
        $objectValues = $this->filterObjects($values);
        $arrayValues = $this->filterArrays($values);

        $node = [
            'key' => $key,
            'path' => $path,
            'type' => $primaryType,
            'types' => $types,
            'optional' => $scopeTotal > 0 && count($values) < $scopeTotal,
            'nullable' => in_array('null', $types, true),
            'inconsistent' => count($nonNullTypes) > 1,
            'presentCount' => count($values),
            'scopeCount' => $scopeTotal,
            'sample' => $this->sample($values),
            'children' => [],
            'item' => null,
        ];

        if ($objectValues !== []) {
            $node['children'] = $this->mergeObjectChildren($objectValues, $path);
        }

        if ($arrayValues !== []) {
            $node['item'] = $this->mergeArrayItems($arrayValues, $path);
        }

        return $node;
    }

    /**
     * @param  array<int, stdClass>  $objects
     * @return array<int, array<string, mixed>>
     */
    private function mergeObjectChildren(array $objects, string $parentPath): array
    {
        $buckets = [];

        foreach ($objects as $object) {
            foreach (get_object_vars($object) as $property => $value) {
                $buckets[$property][] = $value;
            }
        }

        ksort($buckets);

        $children = [];

        foreach ($buckets as $property => $values) {
            $children[] = $this->inferMergedNode(
                (string) $property,
                $this->appendObjectPath($parentPath, (string) $property),
                $values,
                count($objects),
            );
        }

        return $children;
    }

    /**
     * @param  array<int, array<int, mixed>>  $arrays
     * @return array<string, mixed>|null
     */
    private function mergeArrayItems(array $arrays, string $arrayPath): ?array
    {
        $items = [];

        foreach ($arrays as $array) {
            foreach ($array as $item) {
                $items[] = $item;
            }
        }

        if ($items === []) {
            return null;
        }

        return $this->inferMergedNode('items', $arrayPath.'[]', $items, count($items));
    }

    /**
     * @param  array<int, mixed>  $values
     * @return array<int, string>
     */
    private function uniqueTypes(array $values): array
    {
        $types = [];

        foreach ($values as $value) {
            $types[] = $this->typeOf($value);
        }

        $types = array_values(array_unique($types));
        sort($types);

        return $types;
    }

    private function typeOf(mixed $value): string
    {
        return match (true) {
            $value === null => 'null',
            is_bool($value) => 'boolean',
            is_int($value) => 'integer',
            is_float($value) => 'number',
            is_string($value) => 'string',
            $value instanceof stdClass => 'object',
            is_array($value) => 'array',
            default => 'unknown',
        };
    }

    /**
     * @param  array<int, mixed>  $values
     * @return array<int, stdClass>
     */
    private function filterObjects(array $values): array
    {
        return array_values(array_filter($values, fn (mixed $value): bool => $value instanceof stdClass));
    }

    /**
     * @param  array<int, mixed>  $values
     * @return array<int, array<int, mixed>>
     */
    private function filterArrays(array $values): array
    {
        return array_values(array_filter($values, fn (mixed $value): bool => is_array($value)));
    }

    private function appendObjectPath(string $parentPath, string $key): string
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key) === 1) {
            return $parentPath.'.'.$key;
        }

        return $parentPath.'["'.str_replace('"', '\"', $key).'"]';
    }

    /**
     * @param  array<int, mixed>  $values
     */
    private function sample(array $values): string
    {
        $sample = null;

        foreach ($values as $value) {
            if ($value !== null) {
                $sample = $value;
                break;
            }
        }

        if ($sample === null) {
            return 'null';
        }

        if (is_bool($sample)) {
            return $sample ? 'true' : 'false';
        }

        if (is_scalar($sample)) {
            return (string) $sample;
        }

        $encoded = json_encode($sample, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if (! is_string($encoded)) {
            return '';
        }

        return strlen($encoded) > 90 ? substr($encoded, 0, 87).'...' : $encoded;
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return array<string, int>
     */
    private function summarize(array $schema): array
    {
        $summary = [
            'fields' => 0,
            'objects' => 0,
            'arrays' => 0,
            'optional' => 0,
            'nullable' => 0,
            'inconsistent' => 0,
        ];

        $this->collectSummary($schema, $summary);

        return $summary;
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  array<string, int>  $summary
     */
    private function collectSummary(array $node, array &$summary): void
    {
        $isField = ! in_array($node['key'], ['root', 'items'], true);
        $isInspectable = $node['key'] !== 'root';

        if ($isField) {
            $summary['fields']++;
        }

        if (in_array('object', $node['types'], true)) {
            $summary['objects']++;
        }

        if (in_array('array', $node['types'], true)) {
            $summary['arrays']++;
        }

        if ($isField && $node['optional']) {
            $summary['optional']++;
        }

        if ($isField && $node['nullable']) {
            $summary['nullable']++;
        }

        if ($isInspectable && $node['inconsistent']) {
            $summary['inconsistent']++;
        }

        foreach ($node['children'] as $child) {
            $this->collectSummary($child, $summary);
        }

        if (is_array($node['item'])) {
            $this->collectSummary($node['item'], $summary);
        }
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return array<int, string>
     */
    private function warnings(array $schema): array
    {
        $warnings = [];
        $this->collectWarnings($schema, $warnings);

        return $warnings;
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  array<int, string>  $warnings
     */
    private function collectWarnings(array $node, array &$warnings): void
    {
        if ($node['inconsistent']) {
            $warnings[] = $node['path'].' has mixed types: '.implode(', ', $node['types']);
        }

        foreach ($node['children'] as $child) {
            $this->collectWarnings($child, $warnings);
        }

        if (is_array($node['item'])) {
            $this->collectWarnings($node['item'], $warnings);
        }
    }
}
