<?php

// SPDX-FileCopyrightText: 2026 Icinga GmbH <https://icinga.com>
// SPDX-License-Identifier: GPL-3.0-or-later

namespace Icinga\Module\Authenticationtest\ProvidedHook;

use Closure;
use Icinga\Application\Hook\AuthenticationHook;
use Icinga\Authentication\Auth;
use Icinga\User;

/**
 * Authentication hook that records the state observed during session restoration
 */
class SessionAuthentication extends AuthenticationHook
{
    /** @var ?Closure(): mixed Callback to run inside the session hook */
    public static ?Closure $afterRestore = null;

    public function onAuthFromSession(User $user): void
    {
        $auth = Auth::getInstance();
        $user->setAdditional(
            'session-authentication-hook',
            $auth->isAuthenticated() && $auth->getUser() === $user ? 'authenticated' : 'unauthenticated',
        );
        static::$afterRestore?->__invoke();
    }
}
