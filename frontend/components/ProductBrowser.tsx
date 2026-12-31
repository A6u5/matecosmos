"use client";

import { useMemo, useState } from "react";
import ProductPlanet from "@/components/ProductPlanet";
import type { Product } from "@/lib/types";

type Sort = "default" | "price-asc" | "price-desc";

const fieldClass =
  "rounded-full border border-tinta/15 bg-papel px-4 py-2 text-sm outline-none transition focus:border-yerba";

export default function ProductBrowser({ products }: { products: Product[] }) {
  const [category, setCategory] = useState("Todos");
  const [query, setQuery] = useState("");
  const [sort, setSort] = useState<Sort>("default");

  const categories = useMemo(() => {
    const counts = new Map<string, number>();
    for (const p of products) {
      for (const c of p.categories) counts.set(c, (counts.get(c) ?? 0) + 1);
    }
    const list: [string, number][] = [["Todos", products.length], ...counts];
    return list;
  }, [products]);

  const visible = useMemo(() => {
    const q = query.trim().toLowerCase();
    const list = products.filter(
      (p) =>
        (category === "Todos" || p.categories.includes(category)) &&
        (!q || p.name.toLowerCase().includes(q)),
    );
    if (sort === "price-asc") return [...list].sort((a, b) => a.price - b.price);
    if (sort === "price-desc") return [...list].sort((a, b) => b.price - a.price);
    return list;
  }, [products, category, query, sort]);

  return (
    <div>
      <div className="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
        <nav
          aria-label="Categorías"
          className="flex flex-wrap gap-x-6 border-b border-tinta/15 md:flex-1"
        >
          {categories.map(([name, count]) => {
            const active = category === name;
            return (
              <button
                key={name}
                type="button"
                aria-pressed={active}
                onClick={() => setCategory(name)}
                className={`-mb-px whitespace-nowrap border-b-2 pb-3 text-base transition ${
                  active
                    ? "border-yerba font-semibold"
                    : "border-transparent text-tinta/70 hover:text-tinta"
                }`}
              >
                {name}{" "}
                <span className="text-sm font-normal text-tinta/70">{count}</span>
              </button>
            );
          })}
        </nav>

        <div className="flex gap-3">
          <label className="sr-only" htmlFor="buscar">
            Buscar productos
          </label>
          <input
            id="buscar"
            type="search"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder="Buscar"
            className={`${fieldClass} w-full md:w-44`}
          />
          <label className="sr-only" htmlFor="orden">
            Ordenar por
          </label>
          <select
            id="orden"
            value={sort}
            onChange={(e) => setSort(e.target.value as Sort)}
            className={fieldClass}
          >
            <option value="default">Destacados</option>
            <option value="price-asc">Menor precio</option>
            <option value="price-desc">Mayor precio</option>
          </select>
        </div>
      </div>

      <p className="sr-only" aria-live="polite">
        {visible.length} productos
      </p>

      {visible.length === 0 ? (
        <p className="py-24 text-center text-tinta/70">
          No encontramos productos con esa búsqueda. Probá con otra palabra o
          elegí otra categoría.
        </p>
      ) : (
        <div
          key={`${category}-${sort}`}
          className="mt-12 grid grid-cols-2 gap-x-4 gap-y-14 sm:grid-cols-3 lg:grid-cols-4"
        >
          {visible.map((p, i) => (
            <ProductPlanet key={p.id} product={p} index={i} />
          ))}
        </div>
      )}
    </div>
  );
}
