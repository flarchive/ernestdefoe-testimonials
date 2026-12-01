<?php

namespace ErnestDefoe\Testimonials\Syllabus;

use ErnestDefoe\Syllabus\Course;
use Flarum\Database\AbstractModel;
use Flarum\Notification\AlertableInterface;
use Flarum\Notification\Blueprint\BlueprintInterface;
use Flarum\User\User;

/**
 * "How was <course>? Share your experience": a graduate's quiet invitation, hours after the
 * course (Syllabus\Invites). The subject is the Syllabus course, which has Syllabus's own
 * `syllabus-courses` API resource; registered only while Syllabus is enabled.
 */
class CourseInviteBlueprint implements BlueprintInterface, AlertableInterface
{
    public function __construct(public Course $course, public int $userId)
    {
    }

    public function getFromUser(): ?User
    {
        return null;
    }

    public function getSubject(): ?AbstractModel
    {
        return $this->course;
    }

    /**
     * Who it's for. 🚨 Not shown, but it keeps each graduate's invitation its own: the syncer
     * replaces every notification matching type + subject + data, so without it inviting one
     * graduate of a course would delete the invitation another one already had.
     */
    public function getData(): mixed
    {
        return ['for' => $this->userId];
    }

    public static function getType(): string
    {
        return 'testimonialCourseInvite';
    }

    public static function getSubjectModel(): string
    {
        return Course::class;
    }
}
