<?php

namespace ErnestDefoe\Testimonials\Astrolabe;

use Carbon\Carbon;
use ErnestDefoe\Astrolabe\Formatter;
use ErnestDefoe\Testimonials\JoinYear;
use Flarum\User\User;

/** The join year in the reader's calendar and digits (Astrolabe 1.1+): "1403", "۱۴۰۳". */
class AstrolabeJoinYear extends JoinYear
{
    public function __construct(private readonly Formatter $formatter)
    {
    }

    public function of(Carbon $joined, User $reader): string
    {
        return $this->formatter->year($joined, $reader);
    }
}
