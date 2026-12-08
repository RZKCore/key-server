<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

/** @internal */
final class StorefrontCompatibilityTest extends CIUnitTestCase
{
    use FeatureTestTrait;
    use DatabaseTestTrait;

    protected $migrate = false;
    protected $refresh = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db = db_connect('tests');
        $this->resetLicenseSchema();
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testPlainRootRequestServesPublicStorefront(): void
    {
        $result = $this->get('/');

        $result->assertStatus(200);
        $result->assertSee('Produtos publicados');
        $result->assertSee('Loja em preparação');
        $result->assertSee('Dooplay');
        $result->assertSee('ZetaFlix');
        $result->assertSee('2.5.5');
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testLegacyApiActionDoesNotRenderStorefront(): void
    {
        $result = $this->get('/?edd_action=unknown_contract_test&url=example.com');

        $result->assertStatus(400);
        $result->assertJSONFragment(['error' => 'unknown_action']);
        $result->assertDontSee('RZKSTORE');
        self::assertStringContainsString('no-store, private', $result->response()->getHeaderLine('Cache-Control'));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testApiPreflightStillReturnsCorsWithoutCache(): void
    {
        $result = $this->options('/');

        $result->assertStatus(204);
        $result->assertHeader('Access-Control-Allow-Origin', '*');
        self::assertStringContainsString('no-store', $result->response()->getHeaderLine('Cache-Control'));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testPostWithoutLegacyActionIsRejected(): void
    {
        $result = $this->post('/');

        $result->assertStatus(405);
        $result->assertJSONFragment(['error' => 'method_not_allowed']);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testVersionCheckKeepsLegacyDooplayProductDefault(): void
    {
        $result = $this->get('/?edd_action=get_version&license=DOO-TEST-KEY&url=example.com');

        $result->assertStatus(200);
        $result->assertJSONFragment(['new_version' => '2.5.5', 'package' => '']);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testVersionCheckSelectsRequestedProduct(): void
    {
        $result = $this->get('/?edd_action=get_version&url=example.com&product=zetaflix');

        $result->assertStatus(200);
        $result->assertJSONFragment(['new_version' => '1.4.8', 'package' => '']);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testLicenseCheckDoesNotCrossProductBoundaries(): void
    {
        $result = $this->get('/?edd_action=check_license&license=DOO-TEST-KEY&url=example.com&product=zetaflix');

        $result->assertStatus(200);
        $result->assertJSONFragment(['license' => 'invalid', 'site_count' => 0, 'license_limit' => 0]);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testDeactivateRemovesOnlyMatchingSiteActivation(): void
    {
        $result = $this->get('/?edd_action=deactivate_license&license=DOO-TEST-KEY&url=https%3A%2F%2Fexample.com%2F');

        $result->assertStatus(200);
        $result->assertJSONFragment(['license' => 'deactivated', 'site_count' => 0]);
        self::assertSame(0, $this->db->table('license_sites')->countAllResults());
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testActivationIsIdempotentAndEnforcesTheSiteLimit(): void
    {
        $activationUrl = '/?edd_action=activate_license&license=DOO-TEST-KEY&url=second.example.com';
        $first = $this->get($activationUrl);
        $first->assertStatus(200);
        $first->assertJSONFragment(['license' => 'valid', 'site_count' => 2, 'license_limit' => 2]);

        $repeat = $this->get($activationUrl);
        $repeat->assertStatus(200);
        $repeat->assertJSONFragment(['license' => 'valid', 'site_count' => 2, 'license_limit' => 2]);
        self::assertSame(2, $this->db->table('license_sites')->countAllResults());

        $overLimit = $this->get('/?edd_action=activate_license&license=DOO-TEST-KEY&url=third.example.com');
        $overLimit->assertStatus(200);
        $overLimit->assertJSONFragment(['license' => 'invalid', 'error' => 'no_activations_left', 'site_count' => 2]);
    }

    private function resetLicenseSchema(): void
    {
        $prefix = $this->db->getPrefix();
        $sqlite = $this->db->DBDriver === 'SQLite3';
        $idColumn = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $engine = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';

        foreach (['license_logs', 'license_sites', 'licenses', 'blocked_targets', 'theme_products', 'app_settings'] as $table) {
            $this->db->query('DROP TABLE IF EXISTS ' . $prefix . $table);
        }

        $this->db->query("CREATE TABLE {$prefix}blocked_targets (id {$idColumn}, target VARCHAR(255) NOT NULL UNIQUE, reason VARCHAR(255) NOT NULL DEFAULT '', created_at DATETIME DEFAULT CURRENT_TIMESTAMP){$engine}");
        $this->db->query("CREATE TABLE {$prefix}theme_products (id {$idColumn}, product_slug VARCHAR(48) NOT NULL UNIQUE, name VARCHAR(128) NOT NULL, version VARCHAR(32) NOT NULL DEFAULT '1.0.0', info_url VARCHAR(2048) NOT NULL DEFAULT '', changelog VARCHAR(5000) NOT NULL DEFAULT '', package_url VARCHAR(2048) NOT NULL DEFAULT '', package_file VARCHAR(255) NOT NULL DEFAULT '', github_owner VARCHAR(39) NOT NULL DEFAULT '', github_repo VARCHAR(100) NOT NULL DEFAULT '', github_prefix VARCHAR(80) NOT NULL DEFAULT '', active INTEGER NOT NULL DEFAULT 1, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP){$engine}");
        $this->db->query("CREATE TABLE {$prefix}licenses (id {$idColumn}, license_key VARCHAR(128) NOT NULL UNIQUE, product_slug VARCHAR(48) NOT NULL DEFAULT 'dooplay', status VARCHAR(20) NOT NULL DEFAULT 'valid', license_limit INTEGER NOT NULL DEFAULT 1, expires_at DATETIME NULL, customer_name VARCHAR(128) NOT NULL DEFAULT '', customer_email VARCHAR(160) NOT NULL DEFAULT '', payment_id VARCHAR(64) NOT NULL DEFAULT '', created_at DATETIME DEFAULT CURRENT_TIMESTAMP){$engine}");
        $this->db->query("CREATE TABLE {$prefix}license_sites (id {$idColumn}, license_id INTEGER NOT NULL, site_url VARCHAR(255) NOT NULL, activated_at DATETIME DEFAULT CURRENT_TIMESTAMP, UNIQUE(license_id, site_url)){$engine}");
        $this->db->query("CREATE TABLE {$prefix}license_logs (id {$idColumn}, license_key VARCHAR(128) NOT NULL, action VARCHAR(32) NOT NULL, site_url VARCHAR(255) NOT NULL DEFAULT '', ip_address VARCHAR(45) NOT NULL DEFAULT '', status VARCHAR(32) NOT NULL DEFAULT '', created_at DATETIME DEFAULT CURRENT_TIMESTAMP){$engine}");
        $this->db->query("CREATE TABLE {$prefix}app_settings (setting_key VARCHAR(64) PRIMARY KEY, setting_value VARCHAR(5000) NOT NULL, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP){$engine}");

        $this->db->table('theme_products')->insert([
            'product_slug' => 'dooplay', 'name' => 'Dooplay', 'version' => '2.5.5', 'active' => 1,
        ]);
        $this->db->table('theme_products')->insert([
            'product_slug' => 'zetaflix', 'name' => 'ZetaFlix', 'version' => '1.4.8', 'active' => 1,
        ]);
        $this->db->table('licenses')->insert([
            'license_key' => 'DOO-TEST-KEY', 'product_slug' => 'dooplay', 'status' => 'valid', 'license_limit' => 2,
            'customer_name' => 'Test Customer', 'customer_email' => 'test@example.com',
        ]);
        $this->db->table('license_sites')->insert([
            'license_id' => 1, 'site_url' => 'example.com',
        ]);
    }
}
