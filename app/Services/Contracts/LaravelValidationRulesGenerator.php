<?php

namespace App\Services\Contracts;

final class LaravelValidationRulesGenerator
{
    /**
     * @param  array<string, mixed>  $schema
     */
    public function generate(array $schema): string
    {
        $entries = [];
        $this->walk($schema, '', $entries);

        $lines = ['return ['];

        foreach ($entries as $entry) {
            if ($entry['comment'] !== null) {
                $lines[] = '    // '.$entry['comment'];
            }

            $rules = implode(', ', array_map(fn (string $rule): string => "'".$rule."'", $entry['rules']));
            $lines[] = "    '".$entry['path']."' => [".$rules.'],';
        }

        $lines[] = '];';

        return implode(PHP_EOL, $lines).PHP_EOL;
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  array<int, array<string,mixed>>  $entries
     */
    private function walk(array $node, string $path, array &$entries): void
    {
        if ($path !== '') {
            $entries[] = [
                'path' => $path,
                'rules' => $this->rulesFor($node),
                'comment' => $node['inconsistent']
                    ? $node['path'].' has mixed types: '.implode(', ', $node['types'])
                    : null,
            ];
        }

        if (in_array('object', $node['types'], true)) {
            foreach ($node['children'] as $child) {
                $this->walk($child, $this->appendPath($path, $child['key']), $entries);
            }
        }

        if (in_array('array', $node['types'], true) && is_array($node['item'])) {
            $itemPath = $path === '' ? '*' : $path.'.*';
            $this->walk($node['item'], $itemPath, $entries);
        }
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<int, string>
     */
    private function rulesFor(array $node): array
    {
        $rules = [$node['optional'] ? 'sometimes' : 'required'];

        if ($node['nullable']) {
            $rules[] = 'nullable';
        }

        if (! $node['inconsistent']) {
            $type = $this->primaryType($node);

            if ($type !== null) {
                $rules[] = $type;
            }
        }

        return array_values(array_unique($rules));
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function primaryType(array $node): ?string
    {
        $types = array_values(array_filter($node['types'], fn (string $type): bool => $type !== 'null'));

        if (count($types) !== 1) {
            return null;
        }

        return match ($types[0]) {
            'object', 'array' => 'array',
            'integer' => 'integer',
            'number' => 'numeric',
            'boolean' => 'boolean',
            'string' => 'string',
            default => null,
        };
    }

    private function appendPath(string $path, string $key): string
    {
        $segment = str_contains($key, '.') ? str_replace('.', '\\.', $key) : $key;

        return $path === '' ? $segment : $path.'.'.$segment;
    }
}
