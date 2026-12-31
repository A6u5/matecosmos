"use client";

import { useCart } from "@/lib/cart";

export default function CartLink() {
  const { count, ready, openCart } = useCart();
  const n = ready ? count : 0;

  return (
    <button
      type="button"
      onClick={openCart}
      aria-label={n > 0 ? `Abrir carrito, ${n} productos` : "Abrir carrito"}
      className="relative grid size-11 place-items-center rounded-full bg-tinta text-papel transition hover:bg-yerba-osc active:scale-95"
    >
      <svg
        viewBox="0 0 24 24"
        className="size-5"
        fill="none"
        stroke="currentColor"
        strokeWidth="1.8"
        strokeLinecap="round"
        strokeLinejoin="round"
        aria-hidden="true"
      >
        <path d="M5.5 8h13l-1.1 12H6.6L5.5 8Z" />
        <path d="M9 8a3 3 0 0 1 6 0" />
      </svg>
      {n > 0 && (
        <span
          key={n}
          className="bump absolute -right-1 -top-1 grid min-w-5 place-items-center rounded-full bg-calabaza px-1 text-[11px] font-bold leading-5 text-tinta"
        >
          {n}
        </span>
      )}
    </button>
  );
}
