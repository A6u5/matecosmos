import Link from "next/link";
import { getHomeContent } from "@/lib/content";

/** Banner editable desde WordPress (Banners > Agregar banner). */
export default async function PromoBanner() {
  const content = await getHomeContent();
  const banner = content?.banner;
  if (!banner) return null;

  return (
    <section
      aria-label="Novedad"
      className="mx-auto mt-10 max-w-7xl px-4 sm:px-6"
    >
      <div className="flex flex-col items-start justify-between gap-5 rounded-3xl bg-papel px-7 py-6 sm:flex-row sm:items-center">
        <div>
          <h2 className="font-display text-xl font-semibold tracking-tight">
            {banner.title}
          </h2>
          {banner.subtitle && (
            <p className="mt-1.5 text-tinta/75">{banner.subtitle}</p>
          )}
        </div>
        {banner.cta_text && banner.cta_url && (
          <Link
            href={banner.cta_url}
            className="shrink-0 rounded-full bg-yerba px-6 py-3 font-semibold text-white transition hover:bg-yerba-osc"
          >
            {banner.cta_text}
          </Link>
        )}
      </div>
    </section>
  );
}
