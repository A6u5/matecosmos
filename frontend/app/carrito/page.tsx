"use client";

import Link from "next/link";
import Footer from "@/components/Footer";
import SiteHeader from "@/components/SiteHeader";
import { useCart } from "@/lib/cart";
import { money } from "@/lib/format";

export default function CartPage() {
  const { items, total, count, ready, setQuantity, remove } = useCart();

  return (
    <>
      <SiteHeader />
      <main className="mx-auto max-w-5xl px-4 py-12 sm:px-6 sm:py-16">
        <h1 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
          Tu carrito
        </h1>

        {!ready ? (
          <p className="mt-10 text-tinta/70">Cargando carrito…</p>
        ) : items.length === 0 ? (
          <div className="mt-10 rounded-3xl bg-papel p-10 text-center">
            <p className="text-tinta/70">
              Tu carrito está vacío. Elegí algo de la tienda para empezar.
            </p>
            <Link
              href="/#productos"
              className="mt-6 inline-flex rounded-full bg-yerba px-7 py-3.5 font-semibold text-white transition hover:bg-yerba-osc"
            >
              Ver productos
            </Link>
          </div>
        ) : (
          <div className="mt-10 grid items-start gap-8 lg:grid-cols-[1fr_320px]">
            <ul className="divide-y divide-tinta/10 rounded-3xl bg-papel px-6">
              {items.map((item) => (
                <li key={item.id} className="flex items-center gap-4 py-6">
                  <div className="size-20 shrink-0 overflow-hidden rounded-full bg-cielo ring-1 ring-tinta/10">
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
                      {money(item.price)} c/u
                    </p>
                    <button
                      type="button"
                      onClick={() => remove(item.id)}
                      className="mt-2 text-sm text-tinta/70 underline-offset-4 hover:text-tinta hover:underline"
                    >
                      Quitar
                    </button>
                  </div>

                  <div className="flex items-center rounded-full border border-tinta/15">
                    <button
                      type="button"
                      aria-label="Restar uno"
                      onClick={() => setQuantity(item.id, item.quantity - 1)}
                      disabled={item.quantity <= 1}
                      className="grid size-9 place-items-center rounded-full hover:bg-tinta/10 disabled:opacity-30"
                    >
                      −
                    </button>
                    <span className="w-7 text-center font-semibold">
                      {item.quantity}
                    </span>
                    <button
                      type="button"
                      aria-label="Sumar uno"
                      onClick={() => setQuantity(item.id, item.quantity + 1)}
                      className="grid size-9 place-items-center rounded-full hover:bg-tinta/10"
                    >
                      +
                    </button>
                  </div>

                  <p className="hidden w-28 text-right font-display font-medium sm:block">
                    {money(item.price * item.quantity)}
                  </p>
                </li>
              ))}
            </ul>

            <aside className="rounded-3xl bg-papel p-6 lg:sticky lg:top-28">
              <h2 className="font-display text-lg font-semibold">Resumen</h2>
              <dl className="mt-5 space-y-3 text-sm">
                <div className="flex justify-between">
                  <dt className="text-tinta/70">Productos</dt>
                  <dd>{count}</dd>
                </div>
                <div className="flex items-baseline justify-between border-t border-tinta/10 pt-4">
                  <dt className="text-tinta/70">Total</dt>
                  <dd className="font-display text-2xl font-semibold">
                    {money(total)}
                  </dd>
                </div>
              </dl>
              <Link
                href="/checkout"
                className="mt-6 block rounded-full bg-yerba px-6 py-3.5 text-center font-semibold text-white transition hover:bg-yerba-osc"
              >
                Finalizar pedido
              </Link>
              <Link
                href="/#productos"
                className="mt-4 block text-center text-sm font-medium text-tinta/70 underline-offset-4 hover:text-tinta hover:underline"
              >
                Seguir comprando
              </Link>
            </aside>
          </div>
        )}
      </main>
      <Footer />
    </>
  );
}
