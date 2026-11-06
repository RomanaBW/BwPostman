<?php
namespace Joomla\CMS\Access;

class Rules
{
    public static function getAssetRules($assetId = null, $recursive = true)
    {
        return [];
    }

    public static function check($assetId, $action, $userId = null)
    {
        return true;
    }
}
