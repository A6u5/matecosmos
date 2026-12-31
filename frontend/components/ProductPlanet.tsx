import Link from "next/link";
import type { CSSProperties } from "react";
import MateIcon from "@/components/MateIcon";
import { money } from "@/lib/format";
import type { Product } from "@/lib/types";

export default function ProductPlanet({
  product: p,
  index,
}: {
  product: Product;
  index: number;
}) {
  return (
    <Link
      href={`/productos/${p.slug}`}
      className="planet card-in group block text-center"
      style={{ "--i": index } as CSSProperties}
    >
      <div className="relative mx-auto aspect-square w-full max-w-[250px]">
        <span
          aria-hidden="true"
          className="planet-ring absolute -inset-3 rounded-full border border-dashed border-yerba"
        />
        <div className="absolute inset-0 overflow-hidden rounded-full bg-papel shadow-[0_22px_38px_-20px_rgba(15,34,56,0.55)] ring-1 ring-tinta/10">
          {p.image ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img
              src={p.image}
              srcSet={p.image_srcset ?? undefined}
              sizes="(min-width: 1024px) 250px, (min-width: 640px) 33vw, 50vw"
              alt={p.name}
              width={300}
              height={300}
              loading={index < 4 ? "eager" : "lazy"}
              fetchPriority={index < 4 ? "high" : "auto"}
              decoding="async"
              className="h-full w-full object-cover transition duration-500 group-hover:scale-105"
            />
          ) : (
            <div className="grid h-full place-items-center">
              <MateIcon className="w-1/2" />
            </div>
          )}
        </div>
        {p.on_sale && (
          <span className="absolute -right-1 top-3 grid size-14 rotate-12 place-items-center rounded-full bg-calabaza text-xs font-bold text-tinta shadow-md">
            Oferta
          </span>
        )}
      </div>

      <p className="mt-5 text-sm text-tinta/70">{p.categories[0]}</p>
      <h3 className="mt-0.5 line-clamp-2 font-medium leading-snug">{p.name}</h3>
      <p className="mt-2 font-display font-medium">
        {p.on_sale && (
          <span className="mr-2 text-sm font-normal text-tinta/70 line-through">
            {money(p.regular_price)}
          </span>
        )}
        {money(p.price)}
      </p>
    </Link>
  );
}
