<?php

use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

/*
 * One quiet invitation per member and course, written when Syllabus issues the certificate and
 * sent hours later (Syllabus\Invites), so it never lands on top of the completion celebration.
 * 🚨 No hand-named indexes or keys: generated names carry the table prefix.
 */
return Migration::createTableIfNotExists('testimonial_course_invites', function (Blueprint $table) {
    $table->increments('id');
    $table->unsignedInteger('user_id');
    $table->unsignedInteger('course_id');
    $table->dateTime('due_at');
    $table->dateTime('sent_at')->nullable();

    $table->unique(['user_id', 'course_id']);
    $table->index(['sent_at', 'due_at']);
    $table->index('course_id');
    $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
});
