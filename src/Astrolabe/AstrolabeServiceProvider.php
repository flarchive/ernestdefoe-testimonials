<?php

namespace ErnestDefoe\Testimonials\Astrolabe;

use ErnestDefoe\Testimonials\JoinYear;
use Flarum\Foundation\AbstractServiceProvider;

/** Registered only while Astrolabe is enabled (extend.php), so its classes are there. */
class AstrolabeServiceProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->bind(JoinYear::class, AstrolabeJoinYear::class);
    }
}
