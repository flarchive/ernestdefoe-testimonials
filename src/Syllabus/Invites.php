<?php

namespace ErnestDefoe\Testimonials\Syllabus;

use Carbon\Carbon;
use ErnestDefoe\Syllabus\Course;
use ErnestDefoe\Syllabus\Event\CertificateIssued;
use ErnestDefoe\Testimonials\Access;
use ErnestDefoe\Testimonials\Settings;
use ErnestDefoe\Testimonials\Testimonial;
use Flarum\Notification\NotificationSyncer;
use Flarum\User\User;
use Illuminate\Database\ConnectionInterface;

/**
 * The invitation to write about a finished course. Fanfare celebrates the completion at once;
 * this waits (course_invite_hours, 24 by default) and then sends one quiet alert, never a popup,
 * and only if the member hasn't written about the course yet. Nothing here runs in the request
 * that completes the course, so it can't overlap the celebration, whatever the queue driver.
 */
class Invites
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly Settings $settings,
        private readonly NotificationSyncer $notifications,
        private readonly Access $access,
    ) {
    }

    /** `CertificateIssued` (Syllabus's public event): note the invitation, due later. */
    public function issued(CertificateIssued $event): void
    {
        $this->db->table('testimonial_course_invites')->insertOrIgnore([
            'user_id' => (int) $event->user->id,
            'course_id' => (int) $event->course->id,
            'due_at' => Carbon::now()->addHours(min(336, max(1, $this->settings->int('course_invite_hours')))),
        ]);
    }

    /** Sends the invitations that are due (hourly, from the scheduler). @return int sent */
    public function sendDue(): int
    {
        $sent = 0;
        $this->db->table('testimonial_course_invites')->whereNull('sent_at')->where('due_at', '<=', Carbon::now())
            ->orderBy('id')->chunkById(100, function ($rows) use (&$sent) {
                $users = User::query()->whereIn('id', $rows->pluck('user_id')->all())->get()->keyBy('id');
                $courses = Course::query()->whereIn('id', $rows->pluck('course_id')->all())->get()->keyBy('id');
                // One query for the whole batch: who already wrote about which course.
                $written = Testimonial::query()->where('source', 'native')->where('subject_type', 'course')
                    ->whereIn('user_id', $rows->pluck('user_id')->all())->where('status', '!=', 'removed')
                    ->get(['user_id', 'subject_id'])->map(fn ($t) => $t->user_id.':'.$t->subject_id)->flip();

                foreach ($rows as $row) {
                    $user = $users->get($row->user_id);
                    $course = $courses->get($row->course_id);
                    // Only someone who may write one now (permission, posts, days, trust level): no
                    // invitation the form would then refuse. Marked sent either way.
                    if ($user && $course && ! $written->has($row->user_id.':'.$row->course_id) && $this->access->canCreate($user)) {
                        $this->notifications->sync(new CourseInviteBlueprint($course, (int) $user->id), [$user]);
                        $sent++;
                    }
                }
                $this->db->table('testimonial_course_invites')->whereIn('id', $rows->pluck('id')->all())->update(['sent_at' => Carbon::now()]);
            });

        return $sent;
    }
}
