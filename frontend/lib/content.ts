import { cache } from "react";

export type Banner = {
  title: string;
  subtitle: string;
  cta_text: string;
  cta_url: string;
};

export type Testimonial = {
  name: string;
  quote: string;
  location: string;
  rating: number;
};

export type PostSummary = {
  slug: string;
  title: string;
  excerpt: string;
  date: string | null;
  image: string | null;
};

export type Post = PostSummary & { content: string };

export type HomeContent = {
  banner: Banner | null;
  testimonials: Testimonial[];
};

/** Contenido de portada. Si WordPress no responde, la tienda sigue funcionando sin él. */
export const getHomeContent = cache(async (): Promise<HomeContent | null> => {
  try {
    const res = await fetch(`${process.env.API_URL}/content/home`, {
      cache: "no-store",
    });
    if (!res.ok) return null;
    return (await res.json()).data;
  } catch {
    return null;
  }
});

export async function getPosts(): Promise<PostSummary[]> {
  const res = await fetch(`${process.env.API_URL}/content/posts`, {
    cache: "no-store",
  });
  if (!res.ok) throw new Error("No se pudieron cargar los artículos");
  return (await res.json()).data;
}

export const getPost = cache(async (slug: string): Promise<Post | null> => {
  const res = await fetch(
    `${process.env.API_URL}/content/posts/${encodeURIComponent(slug)}`,
    { cache: "no-store" },
  );
  if (res.status === 404) return null;
  if (!res.ok) throw new Error("No se pudo cargar el artículo");
  return (await res.json()).data;
});

export function formatDate(iso: string | null): string {
  if (!iso) return "";
  return new Date(iso).toLocaleDateString("es-AR", {
    day: "numeric",
    month: "long",
    year: "numeric",
  });
}
