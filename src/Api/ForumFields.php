<?php

namespace ErnestDefoe\Testimonials\Api;

use ErnestDefoe\Testimonials\Access;
use ErnestDefoe\Testimonials\Extensions;
use ErnestDefoe\Testimonials\Nudge;
use ErnestDefoe\Testimonials\Settings;
use ErnestDefoe\Testimonials\Summary;
use ErnestDefoe\Testimonials\Testimonial;
use Flarum\Api\Context;
use Flarum\Api\Schema;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * What the forum payload carries for Testimonials: what the viewer may do (their groups and user
 * row are already loaded: no queries), the queue count for moderators (one COUNT, cached until something changes, only for them),
 * and the nudge (queries only when the admin turned it on and the member passed its thresholds).
 */
class ForumFields
{
    public function __construct(
        private readonly Access $access,
        private readonly Nudge $nudge,
        private readonly Settings $settings,
        private readonly Extensions $extensions,
        private readonly Cache $cache,
    ) {
    }

    /** @return array<int, Schema\Attribute> */
    public function __invoke(): array
    {
        return [
            Schema\Boolean::make('testimonialsCanCreate')
                ->get(fn ($forum, Context $context) => $this->access->canCreate($context->getActor())),
            Schema\Str::make('testimonialsCreateRefusal')->nullable()
                ->visible(fn ($forum, Context $context) => ! $context->getActor()->isGuest())
                ->get(fn ($forum, Context $context) => $this->access->createRefusal($context->getActor())),
            Schema\Integer::make('testimonialsPending')
                ->visible(fn ($forum, Context $context) => $this->canModerate($context))
                ->get(fn () => $this->pending()),
            Schema\Boolean::make('testimonialsNudge')
                ->visible(fn ($forum, Context $context) => ! $context->getActor()->isGuest() && $this->settings->bool('nudge'))
                ->get(fn ($forum, Context $context) => $this->nudge->shows($context->getActor())),
            Schema\Arr::make('testimonialsAspects')
                ->get(fn () => $this->settings->aspects()),
            Schema\Arr::make('testimonialsCourseAspects')
                ->visible(fn () => $this->extensions->syllabus())
                ->get(fn () => $this->settings->aspects('course')),
            Schema\Boolean::make('testimonialsSyllabus')
                ->get(fn () => $this->extensions->syllabus()),
            Schema\Boolean::make('testimonialsDepot')
                ->get(fn () => $this->extensions->depot()),
            Schema\Boolean::make('testimonialsCanModerate')
                ->get(fn ($forum, Context $context) => $this->canModerate($context)),
        ];
    }

    /**
     * The queue count, cached under the same version every change bumps (Moderation::changed), so
     * moderators' page loads share one COUNT until something is written, approved or declined.
     */
    private function pending(): int
    {
        $version = (int) $this->cache->get(Summary::VERSION_KEY, 0);

        return (int) $this->cache->remember('ernestdefoe-testimonials.pending.'.$version, 600, fn () => Testimonial::query()->where('status', 'pending')->count());
    }

    private function canModerate(Context $context): bool
    {
        return $context->getActor()->hasPermission('testimonials.moderate');
    }
}
