import type { MetadataRoute } from "next";
import { SITE_URL } from "@/lib/site";

async function slugs(path: string): Promise<string[]> {
  try {
    const res = await fetch(`${process.env.API_URL}${path}`, {
      cache: "no-store",
    });
    if (!res.ok) return [];
    const json = await res.json();
    return (json.data as { slug: string }[]).map((item) => item.slug);
  } catch {
    // Si la API no responde, el sitemap igual incluye las páginas fijas.
    return [];
  }
}

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const [products, posts] = await Promise.all([
    slugs("/products?per_page=100"),
    slugs("/content/posts"),
  ]);

  return [
    { url: SITE_URL, changeFrequency: "weekly", priority: 1 },
    { url: `${SITE_URL}/blog`, changeFrequency: "weekly", priority: 0.6 },
    ...products.map((slug) => ({
      url: `${SITE_URL}/productos/${slug}`,
      changeFrequency: "weekly" as const,
      priority: 0.8,
    })),
    ...posts.map((slug) => ({
      url: `${SITE_URL}/blog/${slug}`,
      changeFrequency: "monthly" as const,
      priority: 0.5,
    })),
  ];
}
