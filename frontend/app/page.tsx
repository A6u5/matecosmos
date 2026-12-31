import { Suspense } from "react";
import Footer from "@/components/Footer";
import Hero from "@/components/Hero";
import ProductBrowser from "@/components/ProductBrowser";
import PromoBanner from "@/components/PromoBanner";
import SiteHeader from "@/components/SiteHeader";
import Testimonials from "@/components/Testimonials";
import type { Product } from "@/lib/types";

async function getProducts(): Promise<Product[]> {
  const res = await fetch(`${process.env.API_URL}/products?per_page=24`, {
    cache: "no-store",
  });
  if (!res.ok) throw new Error("No se pudo cargar el catálogo");
  const json = await res.json();
  return json.data;
}

async function Catalog() {
  const products = await getProducts();
  return <ProductBrowser products={products} />;
}

function CatalogSkeleton() {
  return (
    <div className="mt-12 grid grid-cols-2 gap-x-4 gap-y-14 sm:grid-cols-3 lg:grid-cols-4">
      {Array.from({ length: 8 }, (_, i) => (
        <div key={i} className="text-center">
          <div className="skeleton mx-auto aspect-square w-full max-w-[250px] rounded-full" />
          <div className="skeleton mx-auto mt-5 h-4 w-3/4 rounded" />
          <div className="skeleton mx-auto mt-3 h-4 w-1/3 rounded" />
        </div>
      ))}
    </div>
  );
}

export default function Home() {
  return (
    <>
      <SiteHeader />
      <main>
        <Hero />

        <Suspense fallback={null}>
          <PromoBanner />
        </Suspense>

        <section
          id="productos"
          className="mx-auto max-w-7xl scroll-mt-24 px-4 py-20 sm:px-6"
        >
          <h2 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
            Productos
          </h2>
          <p className="mt-3 max-w-xl text-tinta/70">
            Todo lo que necesitás para cebar, del mate al termo.
          </p>
          <div className="mt-10">
            <Suspense fallback={<CatalogSkeleton />}>
              <Catalog />
            </Suspense>
          </div>
        </section>

        <Suspense fallback={null}>
          <Testimonials />
        </Suspense>
      </main>
      <Footer />
    </>
  );
}
