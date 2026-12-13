<?php

namespace Restruct\BunnyStream\Tests\Stub;

use SilverStripe\Core\Extension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\Security\Member;

/**
 * An alternateAccessCheck() on VideoAdmin, the hook LeftAndMain::canView() (admin 2) and
 * AdminController::canView() (admin 3) consult first, to prove BunnyVideo's permissions honour it.
 * Returns $result (null = inert); the test resets it.
 *
 * With $requireMember set it answers false for anything that is not a Member object (a bare ID,
 * as the admin itself sometimes passes) and true for a Member, so a test can tell whether the
 * caller loaded the member before asking (#9).
 */
class VideoAdminAccessVeto extends Extension implements TestOnly
{
    public static ?bool $result = null;

    public static bool $requireMember = false;

    public function alternateAccessCheck($member = null)
    {
        if (static::$requireMember) {
            return $member instanceof Member;
        }
        return static::$result;
    }
}
