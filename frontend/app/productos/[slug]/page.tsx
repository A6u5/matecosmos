import Link from "next/link";
import { notFound } from "next/navigation";
import type { Metadata } from "next";
import { Suspense, cache, type CSSProperties } from "react";
import AddToCart from "@/components/AddToCart";
import Footer from "@/components/Footer";
import MateIcon from "@/components/MateIcon";
import SiteHeader from "@/components/SiteHeader";
import { money } from "@/lib/format";
import { SITE_URL, jsonLd } from "@/lib/site";
import type { Variation } from "@/lib/types";

type ProductDetail = {
  id: number;
  name: string;
  slug: string;
  short_description: string;
  description: string;
  price: number;
  regular_price: number;
  on_sale: boolean;
  categories: string[];
  images: string[];
  image_srcset?: string | null;
  thumbnail?: string | null;
  variations: Variation[];
};

const getProduct = cache(async (slug: string): Promise<ProductDetail | null> => {
  const res = await fetch(`${process.env.API_URL}/products/${slug}`, {
    cache: "no-store",
  });
  if (res.status === 404) return null;
  if (!res.ok) throw new Error("No se pudo cargar el producto");
  const json = await res.json();
  return json.data;
});

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  const { slug } = await params;
  const product = await getProduct(slug);
  if (!product) return { title: "Producto no encontrado" };

  const description =
    product.short_description || product.description.slice(0, 160);

  return {
    title: product.name,
    description,
    alternates: { canonical: `/productos/${slug}` },
    openGraph: {
      title: product.name,
      description,
      type: "website",
      images: product.images[0] ? [product.images[0]] : undefined,
    },
  };
}

async function ProductDetailView({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = await params;
  const product = await getProduct(slug);
  if (!product) notFound();

  const hasVariations = product.variations.length > 0;
  const minPrice = hasVariations
    ? Math.min(...product.variations.map((v) => v.price))
    : product.price;
  const image = product.images[0] ?? null;

  // Datos estructurados para buscadores (Google puede mostrar el precio en los resultados).
  const inStock = hasVariations
    ? product.variations.some((v) => v.in_stock)
    : undefined;
  const structured = {
    "@context": "https://schema.org",
    "@type": "Product",
    name: product.name,
    description: product.short_description || product.description,
    image: product.images,
    url: `${SITE_URL}/productos/${product.slug}`,
    offers: {
      "@type": "Offer",
      priceCurrency: "ARS",
      price: minPrice,
      ...(inStock === undefined
        ? {}
        : {
            availability: inStock
              ? "https://schema.org/InStock"
              : "https://schema.org/OutOfStock",
          }),
    },
  };

  return (
    <div className="grid items-start gap-12 lg:grid-cols-2 lg:gap-20">
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{ __html: jsonLd(structured) }}
      />
      <div className="lg:sticky lg:top-28">
        <div className="relative mx-auto aspect-square w-full max-w-[520px]">
          <span
            aria-hidden="true"
            className="orbit absolute -inset-5 rounded-full border border-dashed border-yerba/50"
            style={{ "--dur": "140s" } as CSSProperties}
          >
            <span className="absolute left-1/2 top-0 size-3 -translate-x-1/2 -translate-y-1/2 rounded-full bg-calabaza" />
          </span>
          <div className="absolute inset-0 overflow-hidden rounded-full bg-papel shadow-[0_40px_60px_-30px_rgba(15,34,56,0.6)] ring-1 ring-tinta/10">
            {image ? (
              // eslint-disable-next-line @next/next/no-img-element
              <img
                src={image}
                srcSet={product.image_srcset ?? undefined}
                sizes="(min-width: 1024px) 520px, 90vw"
                alt={product.name}
                width={600}
                height={600}
                fetchPriority="high"
                decoding="async"
                className="h-full w-full object-cover"
              />
            ) : (
              <div className="grid h-full place-items-center">
                <MateIcon className="w-1/2" />
              </div>
            )}
          </div>
        </div>
      </div>

      <div className="max-w-xl">
        <div className="flex flex-wrap gap-2">
          {product.categories.map((c) => (
            <span
              key={c}
              className="rounded-full border border-tinta/20 px-3 py-1 text-sm text-tinta/70"
            >
              {c}
            </span>
          ))}
        </div>

        <h1 className="mt-5 text-balance font-display text-3xl font-semibold leading-tight tracking-tight sm:text-4xl">
          {product.name}
        </h1>
        <p className="mt-4 text-lg leading-relaxed text-tinta/75">
          {product.short_description}
        </p>

        <div className="mt-7 flex flex-wrap items-baseline gap-3">
          {hasVariations && <span className="text-tinta/70">Desde</span>}
          {product.on_sale && !hasVariations && (
            <span className="text-lg text-tinta/70 line-through">
              {money(product.regular_price)}
            </span>
          )}
          <span className="font-display text-3xl font-semibold">
            {money(minPrice)}
          </span>
          {product.on_sale && (
            <span className="rounded-full bg-calabaza px-3 py-1 text-sm font-bold text-tinta">
              Oferta
            </span>
          )}
        </div>

        <AddToCart
          product={{
            id: product.id,
            name: product.name,
            price: product.price,
            image: product.thumbnail ?? image,
            variations: product.variations,
          }}
        />

        <div className="mt-12 border-t border-tinta/15 pt-8">
          <h2 className="font-display text-lg font-semibold">Descripción</h2>
          <p className="mt-3 leading-relaxed text-tinta/80">
            {product.description || product.short_description}
          </p>
        </div>
      </div>
    </div>
  );
}

function DetailSkeleton() {
  return (
    <div className="grid gap-12 lg:grid-cols-2 lg:gap-20">
      <div className="skeleton mx-auto aspect-square w-full max-w-[520px] rounded-full" />
      <div className="space-y-4">
        <div className="skeleton h-6 w-1/3 rounded-full" />
        <div className="skeleton h-12 w-3/4 rounded" />
        <div className="skeleton h-5 w-full rounded" />
        <div className="skeleton h-5 w-2/3 rounded" />
      </div>
    </div>
  );
}

export default function ProductPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  return (
    <>
      <SiteHeader />
      <main className="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14">
        <Link
          href="/#productos"
          className="mb-10 inline-flex items-center gap-2 text-sm font-medium text-tinta/70 transition hover:text-tinta"
        >
          <svg
            viewBox="0 0 24 24"
            className="size-4"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
          >
            <path d="M15 6l-6 6 6 6" />
          </svg>
          Volver a productos
        </Link>
        <Suspense fallback={<DetailSkeleton />}>
          <ProductDetailView params={params} />
        </Suspense>
      </main>
      <Footer />
    </>
  );
}
