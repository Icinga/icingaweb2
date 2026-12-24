<?php

// SPDX-FileCopyrightText: 2026 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: GPL-3.0-or-later

namespace Tests\Icinga\Module\Setup\Steps;

use Icinga\Application\Config;
use Icinga\Data\ConfigObject;
use Icinga\Module\Setup\Steps\AuthenticationStep;
use Icinga\Test\BaseTestCase;

class AuthenticationStepTest extends BaseTestCase
{
    /** @var string */
    protected $oldConfigDir;

    public function setUp(): void
    {
        parent::setUp();

        $this->oldConfigDir = Config::$configDir;
        Config::$configDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('icingaweb2-setup-', true);
        mkdir(Config::$configDir);
    }

    public function tearDown(): void
    {
        array_map('unlink', glob(Config::$configDir . DIRECTORY_SEPARATOR . '*.ini'));
        rmdir(Config::$configDir);
        Config::$configDir = $this->oldConfigDir;

        parent::tearDown();
    }

    public function testAdminIsWrittenWithTheDomainOfTheBackend()
    {
        $this->assertSame('aklimov@NETWAYS', $this->applyStep('aklimov', 'NETWAYS')->get('users'));
    }

    public function testAdminIsWrittenAsIsIfTheBackendHasNoDomain()
    {
        $this->assertSame('aklimov', $this->applyStep('aklimov', null)->get('users'));
        $this->assertSame('aklimov', $this->applyStep('aklimov', '')->get('users'));
        $this->assertSame('aklimov@NETWAYS', $this->applyStep('aklimov@NETWAYS', null)->get('users'));
    }

    public function testDomainIsNotAddedTwiceToTheAdmin()
    {
        $this->assertSame('aklimov@NETWAYS', $this->applyStep('aklimov@NETWAYS', 'NETWAYS')->get('users'));
        $this->assertSame('aklimov@NETWAYS', $this->applyStep('NETWAYS\\aklimov', 'NETWAYS')->get('users'));
    }

    /**
     * Apply the step for an LDAP backend and return the resulting role
     *
     * @param string  $username
     * @param ?string $domain
     *
     * @return ConfigObject
     */
    protected function applyStep($username, $domain)
    {
        $step = new AuthenticationStep([
            'adminAccountData'  => ['username' => $username],
            'backendConfig'     => ['name' => 'icingaweb2', 'backend' => 'msldap', 'domain' => $domain],
            'resourceName'      => 'icingaweb_ldap'
        ]);
        $this->assertTrue((bool) $step->apply(), 'Unable to apply the step');

        return Config::fromIni(Config::resolvePath('roles.ini'))->getSection('Administrators');
    }
}
