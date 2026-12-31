"use client";

import { useState } from "react";
import { useCart } from "@/lib/cart";
import { money } from "@/lib/format";
import type { Variation } from "@/lib/types";

type Props = {
  product: {
    id: number;
    name: string;
    price: number;
    image: string | null;
    variations: Variation[];
  };
};

const variationLabel = (v: Variation) => Object.values(v.attributes).join(" / ");

export default function AddToCart({ product }: Props) {
  const { add } = useCart();
  const hasVariations = product.variations.length > 0;
  const attributeName = hasVariations
    ? (Object.keys(product.variations[0].attributes)[0] ?? "Opciones")
    : "";

  const [variationId, setVariationId] = useState<number | null>(null);
  const [quantity, setQuantity] = useState(1);
  const [justAdded, setJustAdded] = useState(false);

  const selected =
    product.variations.find((v) => v.id === variationId) ?? null;
  const canAdd = hasVariations ? selected !== null && selected.in_stock : true;

  function handleAdd() {
    if (!canAdd) return;

    if (selected) {
      add(
        {
          id: selected.id,
          name: `${product.name} (${variationLabel(selected)})`,
          price: selected.price,
          image: product.image,
        },
        quantity,
      );
    } else {
      add(
        {
          id: product.id,
          name: product.name,
          price: product.price,
          image: product.image,
        },
        quantity,
      );
    }

    setJustAdded(true);
    setTimeout(() => setJustAdded(false), 1800);
  }

  return (
    <div className="mt-8 space-y-6">
      {hasVariations && (
        <fieldset>
          <legend className="mb-3 font-medium">{attributeName}</legend>
          <div className="flex flex-wrap gap-3">
            {product.variations.map((v) => {
              const active = v.id === variationId;
              return (
                <button
                  key={v.id}
                  type="button"
                  aria-pressed={active}
                  disabled={!v.in_stock}
                  onClick={() => setVariationId(v.id)}
                  className={`rounded-2xl border px-4 py-2.5 text-left transition disabled:cursor-not-allowed disabled:opacity-40 ${
                    active
                      ? "border-yerba bg-yerba/10"
                      : "border-tinta/15 bg-papel hover:border-tinta/40"
                  }`}
                >
                  <span
                    className={`block font-medium ${
                      v.in_stock ? "" : "line-through"
                    }`}
                  >
                    {variationLabel(v)}
                  </span>
                  <span className="block text-sm text-tinta/70">
                    {v.in_stock ? money(v.price) : "Sin stock"}
                  </span>
                </button>
              );
            })}
          </div>
        </fieldset>
      )}

      <div className="flex items-center gap-4">
        <div className="flex items-center rounded-full border border-tinta/20 bg-papel">
          <button
            type="button"
            aria-label="Restar uno"
            onClick={() => setQuantity((q) => Math.max(1, q - 1))}
            disabled={quantity <= 1}
            className="grid size-11 place-items-center rounded-full text-lg hover:bg-tinta/10 disabled:opacity-30"
          >
            −
          </button>
          <span className="w-8 text-center font-semibold" aria-live="polite">
            {quantity}
          </span>
          <button
            type="button"
            aria-label="Sumar uno"
            onClick={() => setQuantity((q) => Math.min(10, q + 1))}
            className="grid size-11 place-items-center rounded-full text-lg hover:bg-tinta/10"
          >
            +
          </button>
        </div>

        <button
          type="button"
          onClick={handleAdd}
          disabled={!canAdd}
          className="flex-1 rounded-full bg-yerba px-6 py-3.5 font-semibold text-white transition hover:bg-yerba-osc active:scale-[0.98] disabled:cursor-not-allowed disabled:bg-tinta/25"
        >
          {hasVariations && !selected
            ? `Elegí ${attributeName.toLowerCase()}`
            : justAdded
              ? "Agregado"
              : "Agregar al carrito"}
        </button>
      </div>
    </div>
  );
}
