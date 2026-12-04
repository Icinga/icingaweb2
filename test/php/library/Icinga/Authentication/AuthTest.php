<?php

// SPDX-FileCopyrightText: 2026 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: GPL-3.0-or-later

namespace Tests\Icinga\Authentication;

use Fiber;
use Icinga\Application\Hook;
use Icinga\Authentication\Auth;
use Icinga\Authentication\Role;
use Icinga\Module\Authenticationtest\ProvidedHook\SessionAuthentication;
use Icinga\Test\BaseTestCase;
use Icinga\User;
use Icinga\Web\Session;
use ReflectionProperty;

class AuthTest extends BaseTestCase
{
    protected ?Auth $originalAuth = null;

    protected User $user;

    public function setUp(): void
    {
        parent::setUp();

        require_once __DIR__ . '/Fixtures/SessionAuthentication.php';

        $instance = new ReflectionProperty(Auth::class, 'instance');
        $this->originalAuth = $instance->getValue();
        $instance->setValue(null, null);

        Hook::clean();
        SessionAuthentication::register();

        $this->user = new User('session-user');
        Session::getSession()->set('user', $this->user);
    }

    public function tearDown(): void
    {
        (new ReflectionProperty(Auth::class, 'instance'))->setValue(null, $this->originalAuth);
        Hook::clean();
        SessionAuthentication::$afterRestore = null;

        parent::tearDown();
    }

    public function testRunsSessionHookWithModulePermission(): void
    {
        $this->user->setRoles([(new Role())->setPermissions(['module/authenticationtest'])]);

        Auth::getInstance()->authenticate();

        $this->assertSame('authenticated', $this->user->getAdditional('session-authentication-hook'));
    }

    public function testSkipsSessionHookWithoutModulePermission(): void
    {
        $auth = Auth::getInstance()->authenticate();

        $this->assertSame($this->user, $auth->getUser());
        $this->assertNull($this->user->getAdditional('session-authentication-hook'));
    }

    public function testDirectSessionRestoreLeavesFiberWaitingForAuthentication(): void
    {
        $this->user->setRoles([(new Role())->setPermissions(['module/authenticationtest'])]);
        $auth = Auth::getInstance();
        $fiber = new Fiber($auth->isAuthenticated(...));
        SessionAuthentication::$afterRestore = $fiber->start(...);

        $restoration = new Fiber(static function () use ($auth): bool {
            $auth->authenticateFromSession();

            return $auth->isAuthenticated();
        });
        $restoration->start();

        $this->assertSame('authenticated', $this->user->getAdditional('session-authentication-hook'));
        $this->assertTrue($fiber->isSuspended());
        $this->assertTrue($restoration->isSuspended());

        SessionAuthentication::$afterRestore = null;
        $auth->authenticate();

        $this->assertTrue($fiber->getReturn());
        $this->assertTrue($restoration->getReturn());
    }
}
