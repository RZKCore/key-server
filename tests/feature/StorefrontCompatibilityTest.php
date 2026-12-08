<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/** @internal */
final class StorefrontCompatibilityTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testPlainRootRequestServesPublicStorefront(): void
    {
        $result = $this->get('/');

        $result->assertStatus(200);
        $result->assertSee('Produtos publicados');
        $result->assertSee('Loja em preparação');
    }

    public function testLegacyApiActionDoesNotRenderStorefront(): void
    {
        $result = $this->get('/?edd_action=unknown_contract_test&url=example.com');

        $result->assertStatus(400);
        $result->assertJSONFragment(['error' => 'unknown_action']);
        $result->assertDontSee('RZKSTORE');
        self::assertStringContainsString('no-store, private', $result->response()->getHeaderLine('Cache-Control'));
    }

    public function testApiPreflightStillReturnsCorsWithoutCache(): void
    {
        $result = $this->options('/');

        $result->assertStatus(204);
        $result->assertHeader('Access-Control-Allow-Origin', '*');
        self::assertStringContainsString('no-store', $result->response()->getHeaderLine('Cache-Control'));
    }

    public function testPostWithoutLegacyActionIsRejected(): void
    {
        $result = $this->post('/');

        $result->assertStatus(405);
        $result->assertJSONFragment(['error' => 'method_not_allowed']);
    }
}
