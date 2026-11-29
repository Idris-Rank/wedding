<?php

namespace Application\Tests;

defined('DS') or exit('No direct access.');

class AdminCredentialsTest extends \PHPUnit\Framework\TestCase
{
    /**
     * The seed must not ship a usable credential in source control.
     *
     * @group application
     */
    public function testSeedShipsNoUsablePassword()
    {
        $seed = file_get_contents(path('app').'migrations'.DS.'2026_10_26_000006_seed_admin_user.php');
        $this->assertStringNotContainsString('$2y$', $seed, 'Seed must not contain a committed password hash');
        $this->assertStringContainsString('admin@gmail.com', $seed, 'The historical migration must remain immutable');
        $this->assertStringContainsString('Str::random', $seed);
        $this->assertStringContainsString('Hash::make', $seed);
        $migration = file_get_contents(path('app').'migrations'.DS.'2026_10_27_000007_migrate_admin_email.php');
        $this->assertStringContainsString('admin@gmail.com', $migration);
        $this->assertStringContainsString('admin@example.com', $migration);
    }

    /**
     * Rotation command must hash random passwords via the framework APIs.
     *
     * @group application
     */
    public function testPasswordRotationCommandUsesFrameworkApis()
    {
        $command = file_get_contents(path('app').'commands'.DS.'adminpassword.php');
        $this->assertStringContainsString('class Adminpassword_Command', $command);
        $this->assertStringContainsString('Str::random', $command);
        $this->assertStringContainsString('Hash::make', $command);
        $this->assertStringContainsString('get_cli_option', $command);
        $this->assertStringContainsString('Opsi --email wajib diisi', $command);
        $this->assertStringNotContainsString("order_by('id')->first()", $command);
    }

    public function testDatabaseConfigContainsNoCommittedCredential()
    {
        $config = file_get_contents(path('app').'config'.DS.'database.php');
        $this->assertStringNotContainsString("'password' => '123456'", $config);
        $this->assertStringContainsString("'username' => isset(\$mysql['username'])", $config);
        $this->assertStringContainsString('DB_PASSWORD', $config);
        $entry = file_get_contents(path('base').'index.php');
        $this->assertStringContainsString("'.env'", $entry);
        $this->assertStringContainsString('putenv(', $entry);
    }
}
