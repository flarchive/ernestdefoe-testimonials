<?php

namespace ErnestDefoe\Testimonials;

use Carbon\Carbon;
use Flarum\User\User;

/**
 * The year a member joined, for "Member since {year}": Gregorian, as stored. With Astrolabe on,
 * Astrolabe\AstrolabeJoinYear names it in the reader's calendar and digits instead.
 */
class JoinYear
{
    public function of(Carbon $joined, User $reader): string
    {
        return $joined->format('Y');
    }
}
