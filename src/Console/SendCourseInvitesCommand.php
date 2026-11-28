<?php

namespace ErnestDefoe\Testimonials\Console;

use ErnestDefoe\Testimonials\Syllabus\Invites;
use Illuminate\Console\Command;

/** Sends the course invitations that are due. Hourly; registered only while Syllabus is enabled. */
class SendCourseInvitesCommand extends Command
{
    protected $signature = 'testimonials:course-invites';

    protected $description = 'Invite graduates to share their experience of a course they finished, once the celebration is over.';

    public function handle(Invites $invites): int
    {
        $this->info($invites->sendDue().' course invitations sent.');

        return 0;
    }
}
