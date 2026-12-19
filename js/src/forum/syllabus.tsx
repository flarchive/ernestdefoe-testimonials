import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import Component from 'flarum/common/Component';
import Button from 'flarum/common/components/Button';
import type ItemList from 'flarum/common/utils/ItemList';
import type Mithril from 'mithril';
import TestimonialsWidget from './widgets/Widget';
import { openShare } from './share';
import { summary } from './widgets/data';
import { t } from './util';
import { courseChoices } from './courses';

/** Which courses the viewer may still write about (shared with the form: one request per page load). */
let graduatedIds: number[] = [];
function loadGraduated(): void {
  courseChoices().then((list) => {
    graduatedIds = list.map((c) => c.id);
    m.redraw();
  });
}

interface PageCourse {
  id: number;
  title: string;
  certificateCode?: string | null;
}

/**
 * A course's "Reviews and testimonials" on its Syllabus page: the rating summary and what its
 * graduates wrote, and "Share your experience" for someone who finished it. Never opens by itself:
 * Fanfare's congratulations come first; the invitation is a quiet notification hours later.
 */
class CourseReviews extends Component<{ course: PageCourse }> {
  oninit(vnode: Mithril.Vnode<{ course: PageCourse }, this>) {
    super.oninit(vnode);
    loadGraduated();
  }

  view() {
    const course = this.attrs.course;
    const settings = { source: 'course', subjectId: course.id, seeAll: false, showButton: false, count: 6, columns: 2 };
    const data = summary({ subject: 'course', subjectId: course.id });
    // Only someone who may write one, and hasn't about this course yet (the server checks both again).
    const canShare = !!app.forum.attribute('testimonialsCanCreate') && graduatedIds.includes(Number(course.id));
    return (
      <section className="TestimonialsCourse" aria-labelledby={`testimonials-course-${course.id}`}>
        <h3 className="SyllabusHeading TestimonialsCourse-title" id={`testimonials-course-${course.id}`}>
          {t('course.title')}
        </h3>
        {data && data.count > 0 ? (
          [
            <TestimonialsWidget kind="rating" host="syllabus-course" bare settings={settings} />,
            <TestimonialsWidget kind="wall" host="syllabus-course" bare settings={settings} />,
          ]
        ) : data ? (
          <p className="TestimonialsCourse-note">{t('course.empty')}</p>
        ) : null}
        {canShare ? (
          <Button
            className="Button Button--primary TestimonialsCourse-share"
            icon="fas fa-pen"
            onclick={() => openShare({ subjectType: 'course', subjectId: course.id, subjectLabel: course.title })}
          >
            {t('course.share')}
          </Button>
        ) : (
          <p className="TestimonialsCourse-note">{t('course.graduates_only')}</p>
        )}
      </section>
    );
  }
}

/** Adds the section to Syllabus's course page (its public `contentItems`, between the skills (80) and the outline (50)). */
export function registerSyllabus(): void {
  // By module name: the course page is a lazy chunk, so an imported copy would never be the one drawn.
  extend('ext:ernestdefoe/syllabus/forum/pages/CoursePage', 'contentItems', function (items: ItemList<Mithril.Children>, ...args: unknown[]) {
    const course = args[0] as PageCourse;
    // Checked here, not at start-up: the forum's attributes aren't loaded while initializers run.
    if (course?.id && app.forum.attribute('testimonialsSyllabus')) items.add('testimonials', <CourseReviews course={course} />, 60);
  });
}
