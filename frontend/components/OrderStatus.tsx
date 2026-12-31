"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import MateIcon from "@/components/MateIcon";
import { money } from "@/lib/format";

const API = process.env.NEXT_PUBLIC_API_URL;
const POLL_MS = 4000;

type Order = {
  uuid: string;
  wc_order_id: number;
  status: string;
  payment_status: string | null;
  payment_url: string | null;
  total: number;
  currency: string;
  shipping_total: number;
  shipping_label: string | null;
  items: { name: string; quantity: number; total: number }[];
};

type Load = { kind: "loading" } | { kind: "error" } | { kind: "ok"; order: Order };

const PAID = new Set(["processing", "completed", "on-hold"]);

async function fetchOrder(uuid: string): Promise<Order> {
  const res = await fetch(`${API}/orders/${uuid}`, {
    headers: { Accept: "application/json" },
    cache: "no-store",
  });
  if (!res.ok) throw new Error("Pedido no encontrado");
  return (await res.json()).data;
}

export default function OrderStatus({ uuid }: { uuid: string }) {
  const [state, setState] = useState<Load>({ kind: "loading" });

  const paid = state.kind === "ok" && PAID.has(state.order.status);

  useEffect(() => {
    let cancelled = false;

    const poll = async () => {
      try {
        const order = await fetchOrder(uuid);
        if (!cancelled) setState({ kind: "ok", order });
      } catch {
        // Si ya teníamos datos del pedido, los conservamos y reintentamos en el próximo ciclo.
        if (!cancelled) setState((s) => (s.kind === "ok" ? s : { kind: "error" }));
      }
    };

    void poll();
    if (paid) return () => { cancelled = true; };

    const timer = setInterval(poll, POLL_MS);
    window.addEventListener("focus", poll);
    return () => {
      cancelled = true;
      clearInterval(timer);
      window.removeEventListener("focus", poll);
    };
  }, [uuid, paid]);

  if (state.kind === "loading") {
    return <p className="text-tinta/70">Cargando pedido…</p>;
  }

  if (state.kind === "error") {
    return (
      <div role="alert" className="rounded-3xl bg-papel p-10 text-center">
        <p className="text-tinta/75">
          No encontramos este pedido. Revisá el link o volvé a la tienda.
        </p>
        <Link
          href="/"
          className="mt-6 inline-flex rounded-full bg-yerba px-7 py-3.5 font-semibold text-white transition hover:bg-yerba-osc"
        >
          Volver a la tienda
        </Link>
      </div>
    );
  }

  const { order } = state;
  const rejected = order.payment_status === "rejected";

  return (
    <div className="rounded-3xl bg-papel p-8 sm:p-10">
      <div className="mx-auto grid size-24 place-items-center rounded-full bg-cielo">
        <MateIcon className="w-14" />
      </div>

      <h1 className="mt-6 text-center font-display text-3xl font-semibold tracking-tight">
        {paid ? "¡Pago recibido!" : "Falta el pago"}
      </h1>
      <p className="mt-3 text-center leading-relaxed text-tinta/75" aria-live="polite">
        {paid
          ? `Tu pedido #${order.wc_order_id} está confirmado y lo estamos preparando.`
          : `Tu pedido #${order.wc_order_id} está reservado. Pagalo con Mercado Pago para confirmarlo.`}
      </p>

      <ul className="mt-8 space-y-2 border-y border-tinta/10 py-5 text-sm">
        {order.items.map((i) => (
          <li key={i.name} className="flex justify-between gap-3">
            <span>
              {i.quantity} × {i.name}
            </span>
            <span className="font-medium">{money(i.total)}</span>
          </li>
        ))}
      </ul>
      {order.shipping_label && (
        <div className="mt-4 flex justify-between gap-3 text-sm">
          <span>{order.shipping_label}</span>
          <span className="font-medium">
            {order.shipping_total > 0 ? money(order.shipping_total) : "Gratis"}
          </span>
        </div>
      )}
      <div className="mt-4 flex items-baseline justify-between">
        <span className="text-tinta/70">Total</span>
        <span className="font-display text-2xl font-semibold">
          {money(order.total)}
        </span>
      </div>

      {!paid && (
        <div className="mt-8 text-center">
          {rejected && (
            <p role="alert" className="mb-4 rounded-2xl bg-calabaza/20 px-4 py-3 text-sm">
              Mercado Pago rechazó el último pago. Probá con otro medio de pago.
            </p>
          )}
          {order.payment_url ? (
            <a
              href={order.payment_url}
              target="_blank"
              rel="noopener noreferrer"
              className="inline-flex rounded-full bg-yerba px-7 py-3.5 font-semibold text-white transition hover:bg-yerba-osc"
            >
              Pagar con Mercado Pago
            </a>
          ) : (
            <p className="text-sm text-tinta/70">
              Estamos preparando el link de pago. Esta página se actualiza sola.
            </p>
          )}
          <p className="mt-4 text-xs text-tinta/70">
            Se abre en otra pestaña. Cuando termines de pagar, volvé acá: el
            estado se actualiza solo.
          </p>
        </div>
      )}

      {paid && (
        <div className="mt-8 text-center">
          <Link
            href="/"
            className="inline-flex rounded-full bg-yerba px-7 py-3.5 font-semibold text-white transition hover:bg-yerba-osc"
          >
            Volver a la tienda
          </Link>
        </div>
      )}
    </div>
  );
}
