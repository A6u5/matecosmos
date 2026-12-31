import { getHomeContent } from "@/lib/content";

/** Testimonios editables desde WordPress (Testimonios > Agregar testimonio). */
export default async function Testimonials() {
  const content = await getHomeContent();
  const items = content?.testimonials ?? [];
  if (items.length === 0) return null;

  return (
    <section
      aria-labelledby="testimonios-titulo"
      className="mx-auto max-w-7xl px-4 pb-20 sm:px-6"
    >
      <h2
        id="testimonios-titulo"
        className="font-display text-3xl font-semibold tracking-tight sm:text-4xl"
      >
        Lo que dicen quienes ya cebaron
      </h2>
      <ul className="mt-10 grid gap-5 md:grid-cols-3">
        {items.map((t) => (
          <li key={t.name} className="flex flex-col rounded-3xl bg-papel p-7">
            <p
              className="text-calabaza"
              role="img"
              aria-label={`${t.rating} de 5 estrellas`}
            >
              {"★".repeat(t.rating)}
              <span className="text-tinta/20">{"★".repeat(5 - t.rating)}</span>
            </p>
            <blockquote className="mt-3 flex-1 leading-relaxed text-tinta/85">
              “{t.quote}”
            </blockquote>
            <p className="mt-5 text-sm font-semibold">
              {t.name}
              {t.location && (
                <span className="font-normal text-tinta/70"> · {t.location}</span>
              )}
            </p>
          </li>
        ))}
      </ul>
    </section>
  );
}
