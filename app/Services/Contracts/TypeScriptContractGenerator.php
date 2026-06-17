<?php

namespace App\Services\Contracts;

final class TypeScriptContractGenerator
{
    /**
     * @param  array<string, mixed>  $schema
     */
    public function generate(array $schema): string
    {
        if ($schema['type'] === 'object') {
            return 'export interface ApiContract '.$this->objectShape($schema, 0).PHP_EOL;
        }

        return 'export type ApiContract = '.$this->typeFor($schema, 0).';'.PHP_EOL;
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function typeFor(array $node, int $level): string
    {
        $parts = [];

        foreach ($this->nonNullTypes($node) as $type) {
            $parts[] = match ($type) {
                'object' => $this->objectShape($node, $level),
                'array' => 'Array<'.(is_array($node['item']) ? $this->typeFor($node['item'], $level) : 'unknown').'>',
                'integer', 'number' => 'number',
                'boolean' => 'boolean',
                'string' => 'string',
                default => 'unknown',
            };
        }

        if ($node['nullable']) {
            $parts[] = 'null';
        }

        return implode(' | ', array_values(array_unique($parts)));
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function objectShape(array $node, int $level): string
    {
        if ($node['children'] === []) {
            return 'Record<string, unknown>';
        }

        $indent = str_repeat('    ', $level);
        $childIndent = str_repeat('    ', $level + 1);
        $lines = ['{'];

        foreach ($node['children'] as $child) {
            $optional = $child['optional'] ? '?' : '';
            $lines[] = $childIndent.$this->propertyName($child['key']).$optional.': '.$this->typeFor($child, $level + 1).';';
        }

        $lines[] = $indent.'}';

        return implode(PHP_EOL, $lines);
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<int, string>
     */
    private function nonNullTypes(array $node): array
    {
        return array_values(array_filter($node['types'], fn (string $type): bool => $type !== 'null'));
    }

    private function propertyName(string $key): string
    {
        if (preg_match('/^[A-Za-z_$][A-Za-z0-9_$]*$/', $key) === 1) {
            return $key;
        }

        return "'".str_replace("'", "\\'", $key)."'";
    }
}
