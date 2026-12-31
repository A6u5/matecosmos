import Link from "next/link";
import Footer from "@/components/Footer";
import SiteHeader from "@/components/SiteHeader";

export default function NotFound() {
  return (
    <>
      <SiteHeader />
      <main className="mx-auto flex max-w-xl flex-col items-center px-4 py-24 text-center">
        <p className="font-display text-7xl font-semibold text-tinta/20">404</p>
        <h1 className="mt-4 font-display text-3xl font-semibold tracking-tight">
          No encontramos esa página
        </h1>
        <p className="mt-4 text-tinta/70">
          Puede que el producto ya no esté o que el enlace tenga un error.
        </p>
        <Link
          href="/#productos"
          className="mt-8 inline-flex rounded-full bg-yerba px-7 py-3.5 font-semibold text-white transition hover:bg-yerba-osc"
        >
          Ver productos
        </Link>
      </main>
      <Footer />
    </>
  );
}
