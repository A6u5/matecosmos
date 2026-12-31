import Link from "next/link";
import CartLink from "@/components/CartLink";

export default function SiteHeader() {
  return (
    <header className="sticky top-0 z-40 border-b border-tinta/10 bg-cielo/80 backdrop-blur-lg">
      <div className="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6">
        <Link href="/" className="flex items-center gap-2.5">
          <svg viewBox="0 0 32 32" className="size-8" aria-hidden="true" fill="none">
            <circle cx="16" cy="16" r="7" fill="#2c6a3b" />
            <ellipse
              cx="16"
              cy="16"
              rx="14"
              ry="5.5"
              transform="rotate(-24 16 16)"
              stroke="#e8731a"
              strokeWidth="2"
            />
            <circle cx="28" cy="10.5" r="2" fill="#e8731a" />
          </svg>
          <span className="font-display text-lg font-semibold tracking-tight">
            Matecosmos
          </span>
        </Link>

        <nav className="flex items-center gap-6">
          <Link
            href="/#productos"
            className="hidden text-sm font-medium text-tinta/75 transition hover:text-tinta sm:block"
          >
            Productos
          </Link>
          <Link
            href="/blog"
            className="text-sm font-medium text-tinta/75 transition hover:text-tinta"
          >
            Blog
          </Link>
          <CartLink />
        </nav>
      </div>
    </header>
  );
}
