<?php
namespace Joomla\CMS\Access;

use Joomla\CMS\Factory;

/**
 * Minimal mock of Joomla\CMS\Access\Access for unit tests.
 *
 * getAuthorisedViewLevels() delegates to a test-settable callback so tests can
 * supply the real authorised view levels of the simulated requester. Without a
 * callback it falls back to the identity's own getAuthorisedViewLevels(), and
 * for a guest without that method to the Joomla 5/6 default guest levels
 * Public (1) and Guest (5).
 */
class Access
{
    /**
     * Test override: callback receiving the user ID and returning the
     * authorised view levels for that user
     *
     * @var callable|null
     */
    public static $authorisedViewLevelsCallback = null;

    /**
     * Get the authorised view levels for a user
     *
     * @param   int  $userId  The user ID (0 for a guest)
     *
     * @return  array  The authorised view level IDs
     */
    public static function getAuthorisedViewLevels($userId)
    {
        if (self::$authorisedViewLevelsCallback !== null)
        {
            return (self::$authorisedViewLevelsCallback)($userId);
        }

        $user = Factory::getApplication()->getIdentity();

        if (is_object($user) && method_exists($user, 'getAuthorisedViewLevels'))
        {
            return $user->getAuthorisedViewLevels();
        }

        // Joomla 5/6 seed viewlevels: 1 Public rules [1], 2 Registered,
        // 3 Special, 5 Guest rules [9] (Guest user group 9), 6 Super Users
        // rules [8]. A guest belongs to the Public (1) and Guest (9) groups,
        // so the Public (1) and Guest (5) view levels apply.
        return [1, 5];
    }
}
