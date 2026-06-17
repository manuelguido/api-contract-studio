<?php

namespace Tests\Feature\Contracts;

use Tests\TestCase;

final class AnalyzeContractControllerTest extends TestCase
{
    public function test_it_returns_contract_analysis_for_valid_json(): void
    {
        $response = $this->postJson(route('contracts.analyze'), [
            'json' => '{"id": 1, "name": "Ada"}',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('schema.type', 'object')
            ->assertJsonPath('summary.fields', 2);
    }

    public function test_it_returns_clear_validation_errors_for_invalid_json(): void
    {
        $response = $this->postJson(route('contracts.analyze'), [
            'json' => '{"id": 1,',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['json']]);
    }
}
