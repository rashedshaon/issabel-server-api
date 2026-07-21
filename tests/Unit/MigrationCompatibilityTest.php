<?php
namespace Tests\Unit;
use PHPUnit\Framework\TestCase;
class MigrationCompatibilityTest extends TestCase { public function test_application_migration_uses_conservative_mariadb_types(){$source=file_get_contents(__DIR__.'/../../database/migrations/2021_01_01_000000_create_issabel_server_api_tables.php');$this->assertStringNotContainsString('->enum(',$source);$this->assertStringNotContainsString('->json(',$source);$this->assertStringContainsString("Schema::create('jobs'",$source);} }
