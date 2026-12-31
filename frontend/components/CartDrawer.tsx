"use client";

import Link from "next/link";
import { useEffect } from "react";
import { useCart } from "@/lib/cart";
import { money } from "@/lib/format";

export default function CartDrawer() {
  const { items, total, count, isOpen, closeCart, setQuantity, remove } =
    useCart();

  useEffect(() => {
    if (!isOpen) return;

    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") closeCart();
    };
    window.addEventListener("keydown", onKey);

    const previous = document.body.style.overflow;
    document.body.style.overflow = "hidden";

    return () => {
      window.removeEventListener("keydown", onKey);
      document.body.style.overflow = previous;
    };
  }, [isOpen, closeCart]);

  return (
    <div
      inert={!isOpen}
      className={`fixed inset-0 z-[60] ${isOpen ? "" : "pointer-events-none"}`}
    >
      <div
        onClick={closeCart}
        className={`absolute inset-0 bg-noche/55 backdrop-blur-[2px] transition-opacity duration-300 ${
          isOpen ? "opacity-100" : "opacity-0"
        }`}
      />

      <aside
        role="dialog"
        aria-modal="true"
        aria-label="Carrito"
        className={`absolute right-0 top-0 flex h-full w-full max-w-md flex-col bg-papel shadow-2xl transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] ${
          isOpen ? "translate-x-0" : "translate-x-full"
        }`}
      >
        <div className="flex items-center justify-between border-b border-tinta/10 px-6 py-5">
          <h2 className="font-display text-xl font-semibold tracking-tight">
            Tu carrito
            {count > 0 && (
              <span className="ml-2 text-base font-normal text-tinta/70">
                {count}
              </span>
            )}
          </h2>
          <button
            type="button"
            onClick={closeCart}
            aria-label="Cerrar carrito"
            className="grid size-10 place-items-center rounded-full transition hover:bg-tinta/10"
          >
            <svg
              viewBox="0 0 24 24"
              className="size-5"
              fill="none"
              stroke="currentColor"
              strokeWidth="2"
              strokeLinecap="round"
              aria-hidden="true"
            >
              <path d="M6 6l12 12M18 6L6 18" />
            </svg>
          </button>
        </div>

        {items.length === 0 ? (
          <div className="flex flex-1 flex-col items-center justify-center gap-4 px-8 text-center">
            <p className="text-tinta/70">
              Tu carrito está vacío. Elegí algo de la tienda para empezar.
            </p>
            <button
              type="button"
              onClick={closeCart}
              className="rounded-full bg-tinta px-6 py-3 font-semibold text-papel transition hover:bg-yerba-osc"
            >
              Seguir mirando
            </button>
          </div>
        ) : (
          <>
            <ul className="flex-1 divide-y divide-tinta/10 overflow-y-auto px-6">
              {items.map((item) => (
                <li key={item.id} className="flex gap-4 py-5">
                  <div className="size-16 shrink-0 overflow-hidden rounded-full bg-cielo ring-1 ring-tinta/10">
                    {item.image && (
                      // eslint-disable-next-line @next/next/no-img-element
                      <img
                        src={item.image}
                        alt=""
                        loading="lazy"
                        decoding="async"
                        className="h-full w-full object-cover"
                      />
                    )}
                  </div>

                  <div className="flex-1">
                    <p className="font-medium leading-snug">{item.name}</p>
                    <p className="mt-0.5 text-sm text-tinta/70">
                      {money(item.price)}
                    </p>

                    <div className="mt-3 flex items-center justify-between">
                      <div className="flex items-center rounded-full border border-tinta/15">
                        <button
                          type="button"
                          aria-label="Restar uno"
                          onClick={() => setQuantity(item.id, item.quantity - 1)}
                          disabled={item.quantity <= 1}
                          className="grid size-8 place-items-center rounded-full hover:bg-tinta/10 disabled:opacity-30"
                        >
                          −
                        </button>
                        <span className="w-7 text-center text-sm font-semibold">
                          {item.quantity}
                        </span>
                        <button
                          type="button"
                          aria-label="Sumar uno"
                          onClick={() => setQuantity(item.id, item.quantity + 1)}
                          className="grid size-8 place-items-center rounded-full hover:bg-tinta/10"
                        >
                          +
                        </button>
                      </div>
                      <button
                        type="button"
                        onClick={() => remove(item.id)}
                        className="text-sm text-tinta/70 underline-offset-4 hover:text-tinta hover:underline"
                      >
                        Quitar
                      </button>
                    </div>
                  </div>
                </li>
              ))}
            </ul>

            <div className="space-y-4 border-t border-tinta/10 px-6 py-6">
              <div className="flex items-baseline justify-between">
                <span className="text-tinta/70">Total</span>
                <span className="font-display text-2xl font-semibold">
                  {money(total)}
                </span>
              </div>
              <Link
                href="/checkout"
                onClick={closeCart}
                className="block rounded-full bg-yerba px-6 py-3.5 text-center font-semibold text-white transition hover:bg-yerba-osc"
              >
                Finalizar pedido
              </Link>
              <Link
                href="/carrito"
                onClick={closeCart}
                className="block text-center text-sm font-medium text-tinta/70 underline-offset-4 hover:text-tinta hover:underline"
              >
                Ver carrito completo
              </Link>
            </div>
          </>
        )}
      </aside>
    </div>
  );
}
