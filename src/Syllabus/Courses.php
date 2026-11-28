<?php

namespace ErnestDefoe\Testimonials\Syllabus;

use Ernestdefoe\Syllabus\Certificates;
use Ernestdefoe\Syllabus\Courses as SyllabusCourses;
use Flarum\User\User;
use Illuminate\Database\Query\Builder;

/**
 * Syllabus courses, only through Syllabus's public contract (1.6: Certificates::courseIdsFor,
 * Courses::visibleIdsTo, Courses::labels). Only called while Syllabus is enabled
 * (Extensions::syllabus), so its classes are there; static, so nothing that merely
 * type-hints this class needs Syllabus installed.
 */
class Courses
{
    /** Course ids this member holds a certificate for, as a one-column subquery (course_id). */
    public static function graduatedIds(User $user): Builder
    {
        return resolve(Certificates::class)->courseIdsFor($user);
    }

    /** Course ids this person may open, as a one-column subquery. */
    public static function visibleIds(User $actor): Builder
    {
        return resolve(SyllabusCourses::class)->visibleIdsTo($actor);
    }

    /** Graduates only: may this member write about this course? */
    public static function canRate(User $actor, int $id): bool
    {
        // A graduate of a course they may still open (labels() with the viewer applies Syllabus's rule).
        return $id > 0 && in_array($id, self::graduated($actor), true) && self::labels([$id], $actor) !== [];
    }

    /**
     * The courses this member may write about (they hold its certificate), by title.
     *
     * @return list<array{id: int, title: string}>
     */
    public static function rateable(User $actor): array
    {
        $out = [];
        // Only courses they may still open (labels() with the viewer applies Syllabus's own rule).
        foreach (self::labels(self::graduated($actor), $actor) as $id => $course) {
            $out[] = ['id' => $id, 'title' => $course['title']];
        }
        usort($out, fn ($a, $b) => strcasecmp($a['title'], $b['title']));

        return $out;
    }

    /**
     * Titles and slugs by id (with $actor: only the courses they may open).
     *
     * @param int[] $ids
     * @return array<int, array{title: string, slug: string}>
     */
    public static function labels(array $ids, ?User $actor = null): array
    {
        if (! $ids) {
            return [];
        }
        $out = [];
        foreach (resolve(SyllabusCourses::class)->labels(array_values(array_unique($ids)), $actor) as $id => $course) {
            $out[(int) $id] = ['title' => (string) ($course['title'] ?? ''), 'slug' => (string) ($course['slug'] ?? '')];
        }

        return $out;
    }

    /** @return list<int> */
    private static function graduated(User $user): array
    {
        if ($user->isGuest()) {
            return [];
        }

        return array_map('intval', self::graduatedIds($user)->pluck('course_id')->all());
    }
}
