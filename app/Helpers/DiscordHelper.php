<?php

namespace App\Helpers;

use App\Models\User;
use GuzzleHttp\Client as Guzzle;

class DiscordHelper
{
    public static function assignRoles($cid) {
        $guzzle = new Guzzle();
        $user = User::where('cid', $cid)->first();
        if ($user && $user->discord_id != null) {
            try {
                $return = $guzzle->post("https://bot.vatusa.net/assignRoles/" . $user->discord_id);
                return $return->getBody();
            } catch (\GuzzleHttp\Exception\GuzzleException $e) {
                \Log::warning("Discord role sync failed for $cid: " . $e->getMessage());
                return false;
            }
        }
        return false;
    }
}