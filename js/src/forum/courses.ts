import app from 'flarum/forum/app';
import { api, onChange } from './util';

export interface CourseChoice {
  id: number;
  title: string;
}

let loading: Promise<CourseChoice[]> | null = null;

/**
 * The Syllabus courses this member may write about (graduated, may still open, not written about
 * yet), asked once and shared by the course page and the form; asked again after any change.
 * A failure is silent on purpose: without the list the course choice and button just don't show.
 */
export function courseChoices(): Promise<CourseChoice[]> {
  if (!app.session.user || !app.forum.attribute('testimonialsSyllabus')) return Promise.resolve([]);
  loading ??= app
    .request<any>({ method: 'GET', url: api('testimonials/courses'), errorHandler: () => {} } as any)
    .then((body) => (body?.meta?.courses || []).map((c: any) => ({ id: Number(c.id), title: String(c.title) })))
    // Silent by design (see above): the rest of the page and form work without it.
    .catch(() => []);
  return loading;
}

onChange(() => (loading = null));
