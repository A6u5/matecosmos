"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useEffect, useState, type FormEvent } from "react";
import Footer from "@/components/Footer";
import SiteHeader from "@/components/SiteHeader";
import { useCart } from "@/lib/cart";
import { money } from "@/lib/format";

const API = process.env.NEXT_PUBLIC_API_URL;

const POSTCODE = /^[A-Za-z]?\d{4}([A-Za-z]{3})?$/;

type ShippingQuote = {
  zone: string;
  label: string;
  cost: number;
  free: boolean;
  eta_days_min: number;
  eta_days_max: number;
  free_shipping_from: number;
};

/** Resultado de la última consulta, atado al código postal consultado. */
type QuoteResult = {
  postcode: string;
  total: number;
  quote?: ShippingQuote;
  error?: string;
};

type Field = {
  name: string;
  label: string;
  type?: string;
  autoComplete?: string;
  half?: boolean;
  optional?: boolean;
};

const fields: Field[] = [
  { name: "first_name", label: "Nombre", autoComplete: "given-name", half: true },
  { name: "last_name", label: "Apellido", autoComplete: "family-name", half: true },
  { name: "email", label: "Email", type: "email", autoComplete: "email" },
  {
    name: "phone",
    label: "Teléfono (opcional)",
    type: "tel",
    autoComplete: "tel",
    optional: true,
  },
  {
    name: "address_1",
    label: "Dirección (calle y número)",
    autoComplete: "street-address",
  },
  { name: "city", label: "Localidad", autoComplete: "address-level2", half: true },
  { name: "state", label: "Provincia", autoComplete: "address-level1", half: true },
  {
    name: "postcode",
    label: "Código postal",
    autoComplete: "postal-code",
    half: true,
  },
];

export default function CheckoutPage() {
  const { items, total, count, ready, clear } = useCart();
  const [sending, setSending] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [redirecting, setRedirecting] = useState(false);
  const [postcode, setPostcode] = useState("");
  const [result, setResult] = useState<QuoteResult | null>(null);
  const router = useRouter();

  const validPostcode = POSTCODE.test(postcode.trim());
  const current =
    result && result.postcode === postcode.trim() && result.total === total
      ? result
      : null;
  const quote = current?.quote ?? null;
  const shippingCost = quote?.cost ?? 0;

  // Cotiza el envío cuando el código postal es válido (con una pequeña espera al escribir).
  useEffect(() => {
    if (!validPostcode || !ready || items.length === 0) return;

    const code = postcode.trim();
    let stale = false;

    const timer = setTimeout(async () => {
      try {
        const res = await fetch(`${API}/shipping/quote`, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
          },
          body: JSON.stringify({
            postcode: code,
            subtotal: total,
            items_count: count,
          }),
        });
        const json = await res.json();
        if (stale) return;
        setResult(
          res.ok
            ? { postcode: code, total, quote: json.data }
            : {
                postcode: code,
                total,
                error: json.message ?? "No pudimos calcular el envío",
              },
        );
      } catch {
        if (!stale)
          setResult({
            postcode: code,
            total,
            error: "No pudimos calcular el envío",
          });
      }
    }, 400);

    return () => {
      stale = true;
      clearTimeout(timer);
    };
  }, [postcode, validPostcode, total, count, ready, items.length]);

  async function onSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setError(null);
    setSending(true);

    const customer = Object.fromEntries(new FormData(e.currentTarget).entries());

    try {
      const res = await fetch(`${API}/orders`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify({
          customer,
          items: items.map((i) => ({ product_id: i.id, quantity: i.quantity })),
        }),
      });

      const json = await res.json();

      if (!res.ok) {
        const firstValidationError = json.errors
          ? (Object.values(json.errors).flat()[0] as string)
          : null;
        throw new Error(
          firstValidationError ?? json.message ?? "No se pudo crear el pedido",
        );
      }

      setRedirecting(true);
      clear();
      router.push(`/pedido/${json.data.uuid}`);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Error inesperado");
    } finally {
      setSending(false);
    }
  }

  return (
    <>
      <SiteHeader />
      <main className="mx-auto max-w-5xl px-4 py-12 sm:px-6 sm:py-16">
        {!ready || redirecting ? (
          <p className="text-tinta/70">
            {redirecting ? "Pedido creado. Te llevamos al pago…" : "Cargando…"}
          </p>
        ) : items.length === 0 ? (
          <div className="rounded-3xl bg-papel p-10 text-center">
            <p className="text-tinta/70">
              No hay productos en el carrito. Elegí algo de la tienda para
              hacer un pedido.
            </p>
            <Link
              href="/#productos"
              className="mt-6 inline-flex rounded-full bg-yerba px-7 py-3.5 font-semibold text-white transition hover:bg-yerba-osc"
            >
              Ver productos
            </Link>
          </div>
        ) : (
          <>
            <h1 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
              Datos de envío
            </h1>

            <div className="mt-10 grid items-start gap-10 lg:grid-cols-[1fr_340px]">
              <form onSubmit={onSubmit} className="space-y-6">
                <div className="grid grid-cols-2 gap-4">
                  {fields.map((f) => (
                    <label
                      key={f.name}
                      className={`flex flex-col gap-1.5 text-sm font-medium ${
                        f.half ? "col-span-1" : "col-span-2"
                      }`}
                    >
                      {f.label}
                      <input
                        name={f.name}
                        type={f.type ?? "text"}
                        autoComplete={f.autoComplete}
                        required={!f.optional}
                        onChange={
                          f.name === "postcode"
                            ? (e) => setPostcode(e.target.value)
                            : undefined
                        }
                        className="rounded-2xl border border-tinta/15 bg-papel px-4 py-3 text-base font-normal outline-none transition focus:border-yerba"
                      />
                    </label>
                  ))}
                </div>

                {error && (
                  <p
                    role="alert"
                    className="rounded-2xl bg-calabaza/20 px-4 py-3 text-sm"
                  >
                    {error.replace(/\.$/, "")}. Revisá los datos y probá de nuevo.
                  </p>
                )}

                <button
                  type="submit"
                  disabled={sending}
                  className="w-full rounded-full bg-yerba px-6 py-3.5 font-semibold text-white transition hover:bg-yerba-osc disabled:cursor-wait disabled:bg-tinta/30"
                >
                  {sending ? "Creando pedido…" : "Continuar al pago"}
                </button>
              </form>

              <aside className="rounded-3xl bg-papel p-6 lg:sticky lg:top-28">
                <h2 className="font-display text-lg font-semibold">Resumen</h2>
                <ul className="mt-5 space-y-3 text-sm">
                  {items.map((i) => (
                    <li key={i.id} className="flex justify-between gap-3">
                      <span>
                        {i.quantity} × {i.name}
                      </span>
                      <span className="font-medium">
                        {money(i.price * i.quantity)}
                      </span>
                    </li>
                  ))}
                </ul>
                <div className="mt-4 border-t border-tinta/10 pt-4 text-sm">
                  <div className="flex justify-between gap-3">
                    <span>Envío</span>
                    <span className="font-medium">
                      {quote
                        ? quote.free
                          ? "Gratis"
                          : money(quote.cost)
                        : "A calcular"}
                    </span>
                  </div>
                  <p className="mt-1.5 text-xs text-tinta/70" aria-live="polite">
                    {quote
                      ? `${quote.zone}: llega en ${quote.eta_days_min} a ${quote.eta_days_max} días hábiles.`
                      : current?.error
                        ? current.error
                        : "Ingresá tu código postal para ver el costo."}
                  </p>
                  {quote && !quote.free && total < quote.free_shipping_from && (
                    <p className="mt-1.5 text-xs text-yerba">
                      Sumá {money(quote.free_shipping_from - total)} y el envío
                      es gratis.
                    </p>
                  )}
                </div>
                <div className="mt-4 flex items-baseline justify-between border-t border-tinta/10 pt-4">
                  <span className="text-tinta/70">Total</span>
                  <span className="font-display text-2xl font-semibold">
                    {money(total + shippingCost)}
                  </span>
                </div>
                <p className="mt-3 text-xs text-tinta/70">
                  El total final lo calcula la tienda al confirmar el pedido.
                </p>
              </aside>
            </div>
          </>
        )}
      </main>
      <Footer />
    </>
  );
}
