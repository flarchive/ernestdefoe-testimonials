/**
 * Astrolabe (ernestdefoe/astrolabe) writes numbers in the forum's chosen digits. It's optional, so
 * it is looked up when a number is shown rather than imported: without it (or with Western digits)
 * every number below comes out exactly as it did before.
 */
interface AstrolabeApi {
  number(value: number | string): string;
  tag(): string;
  format?(value: number, options?: Intl.NumberFormatOptions): string | null;
}

function astrolabe(): AstrolabeApi | null {
  // Flarum's registry holds the module's default export itself (an object here); `false` without Astrolabe.
  const module = flarum.reg.checkModule('ernestdefoe-astrolabe', 'common/api') as (AstrolabeApi & { default?: AstrolabeApi }) | false;
  const api = module && (module.default || module);

  return api && typeof api.number === 'function' ? api : null;
}

/** A rating to one decimal ("4.5"), in the page's digits and decimal mark ("۴٫۵") when Astrolabe asks for them. */
export function rating(value: number): string {
  const plain = value.toFixed(1);
  const api = astrolabe();
  if (!api) return plain;

  return api.format?.(value, { minimumFractionDigits: 1, maximumFractionDigits: 1 }) ?? api.number(plain);
}

/** The year of `date` ("2024"), in the page's calendar and digits ("۱۴۰۳") when Astrolabe asks for them. */
export function year(date: Date): string {
  const plain = String(date.getFullYear());
  const api = astrolabe();
  if (!api) return plain;

  const part = new Intl.DateTimeFormat(api.tag(), { year: 'numeric' }).formatToParts(date).find((p) => p.type === 'year');

  return part ? part.value : api.number(plain);
}
