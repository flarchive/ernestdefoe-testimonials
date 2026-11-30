<?php

/*
 * Stand-ins for Syllabus 1.6.0's public contract (Certificates::courseIdsFor, Courses::visibleIdsTo,
 * Courses::labels, the CertificateIssued event and the Course model), so Testimonials' course
 * support is tested without Syllabus installed. A "course" here is a discussion: a member
 * "graduated" from the discussions they started, and every course is visible except #99.
 */

namespace Ernestdefoe\Syllabus {
    use Flarum\Database\AbstractModel;
    use Flarum\User\User;
    use Illuminate\Database\ConnectionInterface;
    use Illuminate\Database\Query\Builder;

    class Course extends AbstractModel
    {
        protected $table = 'discussions';
    }

    class Certificates
    {
        public function __construct(private readonly ConnectionInterface $db)
        {
        }

        public function courseIdsFor(User $user): Builder
        {
            return $this->db->table('discussions')->where('user_id', $user->id)->select('id as course_id');
        }
    }

    class Courses
    {
        public function __construct(private readonly ConnectionInterface $db)
        {
        }

        public function visibleIdsTo(User $actor): Builder
        {
            return $this->db->table('discussions')->where('id', '!=', 99)->select('id');
        }

        /** @param int[] $ids */
        public function labels(array $ids, ?User $actor = null): array
        {
            return $this->db->table('discussions')->whereIn('id', $ids)->when($actor, fn ($q) => $q->where('id', '!=', 99))->get(['id', 'title', 'slug'])
                ->mapWithKeys(fn ($d) => [(int) $d->id => ['title' => (string) $d->title, 'slug' => (string) $d->slug]])->all();
        }
    }
}

namespace Ernestdefoe\Syllabus\Event {
    use Ernestdefoe\Syllabus\Course;
    use Flarum\User\User;

    final class CertificateIssued
    {
        public function __construct(public readonly User $user, public readonly Course $course, public readonly ?object $certificate = null)
        {
        }
    }
}
