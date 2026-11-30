<?php

namespace ErnestDefoe\Testimonials\Tests\integration\api;

use Carbon\Carbon;
use Ernestdefoe\Syllabus\Course;
use Ernestdefoe\Syllabus\Event\CertificateIssued;
use ErnestDefoe\Testimonials\Extend\Integration;
use ErnestDefoe\Testimonials\Syllabus\Invites;
use Flarum\Extend;
use Flarum\Group\Group;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use PHPUnit\Framework\Attributes\Test;

/**
 * Syllabus courses as a subject: graduates only, their own rating aspects, visible only where the
 * course is, and the quiet invitation hours after the certificate. Syllabus is stood in for by
 * tests/fixtures/Syllabus.php (its 1.6.0 public contract).
 */
class CourseTestimonialsTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    private const QUOTE = 'The course took me from never having heard of photogrammetry to scanning my own workshop in a month.';

    protected function setUp(): void
    {
        parent::setUp();
        require_once __DIR__.'/../../fixtures/Syllabus.php';

        $this->extension('ernestdefoe-testimonials');
        $this->extend(
            new Integration('syllabus'),
            (new Extend\Routes('forum'))->get('/courses/{id}', 'syllabus.course', \Flarum\Forum\Controller\IndexController::class),
            // extend.php registers it only while Syllabus is enabled.
            (new Extend\Notification())->type(\ErnestDefoe\Testimonials\Syllabus\CourseInviteBlueprint::class, ['alert']),
        );
        $discussion = fn (int $id, int $user, string $title) => ['id' => $id, 'title' => $title, 'slug' => strtolower(str_replace(' ', '-', $title)), 'created_at' => Carbon::now(), 'user_id' => $user, 'comment_count' => 1];
        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                ['id' => 3, 'username' => 'dana', 'email' => 'dana@machine.local', 'is_email_confirmed' => 1],
                ['id' => 5, 'username' => 'mod', 'email' => 'mod@machine.local', 'is_email_confirmed' => 1],
            ],
            'group_user' => [
                ['user_id' => 3, 'group_id' => Group::MEMBER_ID],
                ['user_id' => 5, 'group_id' => Group::MODERATOR_ID],
            ],
            // Member 2 graduated from courses 10 and 99 (99 is hidden from everyone); Dana from 11.
            'discussions' => [$discussion(10, 2, 'Photogrammetry basics'), $discussion(11, 3, 'Lighting'), $discussion(99, 2, 'Hidden course')],
        ]);
    }

    /** @return array{int, array<string, mixed>|null} */
    private function call(string $method, string $path, ?int $as, array $body = []): array
    {
        $options = $as ? ['authenticatedAs' => $as] : [];
        [$route, $query] = array_pad(explode('?', $path, 2), 2, '');
        if ($method === 'POST' && $route === '/api/testimonials') {
            $options['json'] = ['data' => ['type' => 'testimonials', 'attributes' => $body]];
        }
        parse_str($query, $params);
        $response = $this->send($this->request($method, $route, $options)->withQueryParams($params));

        return [$response->getStatusCode(), json_decode((string) $response->getBody(), true)];
    }

    /** @param array<string, mixed> $extra */
    private function write(int $as, int $course, array $extra = []): array
    {
        return $this->call('POST', '/api/testimonials', $as, $extra + ['body' => self::QUOTE, 'consent' => true, 'subjectType' => 'course', 'subjectId' => $course]);
    }

    #[Test]
    public function only_a_graduate_writes_about_a_course_and_only_once(): void
    {
        [, $json] = $this->call('GET', '/api/testimonials/courses', 2);
        $this->assertSame([10], array_column($json['meta']['courses'] ?? [], 'id'), 'the picker offers the courses they graduated from and may still open');

        [$status, $json] = $this->write(2, 11);
        $this->assertSame(422, $status);
        $this->assertSame('subject', $json['errors'][0]['code'] ?? null, 'not a graduate of this course');

        [$status, $json] = $this->write(2, 10);
        $this->assertSame(201, $status);
        $this->assertSame(['type' => 'course', 'id' => 10, 'label' => 'Photogrammetry basics'], array_intersect_key($json['data']['attributes']['subject'], ['type' => 1, 'id' => 1, 'label' => 1]));

        [, $json] = $this->write(2, 10);
        $this->assertSame('already_written', $json['errors'][0]['code'] ?? null);

        [, $json] = $this->call('GET', '/api/testimonials/courses', 2);
        $this->assertSame([], $json['meta']['courses'], 'a course they wrote about is no longer offered');
    }

    #[Test]
    public function course_ratings_use_the_course_aspects_and_stay_out_of_the_others(): void
    {
        [$status] = $this->write(5, 10);
        $this->assertSame(422, $status, 'the moderator did not graduate either');

        [$status, $json] = $this->write(2, 10, ['rating' => 5, 'aspects' => [['id' => 101, 'rating' => 5], ['id' => 1, 'rating' => 1]]]);
        $this->assertSame(201, $status);
        $this->assertSame([['id' => 101, 'rating' => 5]], $json['data']['attributes']['aspects'], 'a general aspect id is not a course aspect');

        $this->call('POST', '/api/testimonials/'.$json['data']['id'].'/moderate', 5, ['action' => 'approve']);
        $this->database()->table('testimonials')->where('id', $json['data']['id'])->update(['status' => 'approved', 'approved_at' => Carbon::now()]);

        [, $course] = $this->call('GET', '/api/testimonials/summary?filter[subject]=course&filter[subjectId]=10', null);
        $this->assertSame('Content and materials', $course['meta']['aspects'][0]['name'] ?? null);

        [, $all] = $this->call('GET', '/api/testimonials/summary', null);
        $this->assertSame([], $all['meta']['aspects'], 'course ratings never count toward the general aspects');
    }

    #[Test]
    public function a_course_testimonial_shows_only_where_the_course_does(): void
    {
        $this->write(2, 10);
        $this->write(2, 99);
        $this->database()->table('testimonials')->update(['status' => 'approved', 'approved_at' => Carbon::now()]);

        [, $json] = $this->call('GET', '/api/testimonials?filter[subject]=course', null);
        $this->assertSame([10], array_map(fn ($d) => $d['attributes']['subject']['id'], $json['data']));
    }

    #[Test]
    public function the_invitation_comes_hours_after_the_certificate_once_and_only_if_not_written(): void
    {
        $invites = $this->app()->getContainer()->make(Invites::class);
        $issue = fn (int $user, int $course) => $invites->issued(new CertificateIssued(User::findOrFail($user), Course::findOrFail($course)));
        $sent = fn () => $this->database()->table('notifications')->where('type', 'testimonialCourseInvite')->pluck('user_id')->all();

        $issue(2, 10);
        $issue(3, 11);
        $issue(2, 10);
        $issue(5, 10);
        $this->assertSame(3, $this->database()->table('testimonial_course_invites')->count(), 'one per member and course');
        $this->assertSame(0, $invites->sendDue(), 'nothing during the celebration');

        $this->write(3, 11);
        Carbon::setTestNow(Carbon::now()->addHours(25));

        try {
            $this->assertSame(2, $invites->sendDue());
            $sorted = $sent();
            sort($sorted);
            // Two graduates of one course each keep their own invitation; Dana already wrote about hers.
            $this->assertSame([2, 5], $sorted);
            $this->assertSame(0, $invites->sendDue(), 'never twice');
        } finally {
            Carbon::setTestNow();
        }
    }

    #[Test]
    public function no_invitation_for_someone_who_may_not_write_one_yet(): void
    {
        // Members need a post first; moderators don't. Member 2 has none.
        $this->setting('ernestdefoe-testimonials.min_posts', '1');
        $invites = $this->app()->getContainer()->make(Invites::class);
        $invites->issued(new CertificateIssued(User::findOrFail(2), Course::findOrFail(10)));
        $invites->issued(new CertificateIssued(User::findOrFail(5), Course::findOrFail(10)));

        Carbon::setTestNow(Carbon::now()->addHours(25));

        try {
            $this->assertSame(1, $invites->sendDue());
            $this->assertSame([5], $this->database()->table('notifications')->where('type', 'testimonialCourseInvite')->pluck('user_id')->all());
            $this->assertSame(0, $this->database()->table('testimonial_course_invites')->whereNull('sent_at')->count(), 'the skipped one is done with too');
        } finally {
            Carbon::setTestNow();
        }
    }
}
