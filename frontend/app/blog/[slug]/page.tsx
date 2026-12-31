import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import Footer from "@/components/Footer";
import SiteHeader from "@/components/SiteHeader";
import { formatDate, getPost } from "@/lib/content";
import { SITE_NAME, SITE_URL, jsonLd } from "@/lib/site";
import "../../blog.css";

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  const { slug } = await params;
  const post = await getPost(slug);
  if (!post) return { title: "Artículo no encontrado" };

  return {
    title: post.title,
    description: post.excerpt,
    alternates: { canonical: `/blog/${slug}` },
    openGraph: {
      type: "article",
      title: post.title,
      description: post.excerpt,
      publishedTime: post.date ?? undefined,
      images: post.image ? [post.image] : undefined,
    },
  };
}

async function PostView({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const post = await getPost(slug);
  if (!post) notFound();

  const structured = {
    "@context": "https://schema.org",
    "@type": "Article",
    headline: post.title,
    description: post.excerpt,
    datePublished: post.date ?? undefined,
    image: post.image ?? undefined,
    mainEntityOfPage: `${SITE_URL}/blog/${post.slug}`,
    publisher: { "@type": "Organization", name: SITE_NAME },
  };

  return (
    <article>
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{ __html: jsonLd(structured) }}
      />
      <Link href="/blog" className="text-sm font-medium text-yerba hover:underline">
        ← Volver al blog
      </Link>
      <time
        className="mt-6 block text-sm text-tinta/70"
        dateTime={post.date ?? undefined}
      >
        {formatDate(post.date)}
      </time>
      <h1 className="mt-2 font-display text-3xl font-semibold leading-tight tracking-tight sm:text-4xl">
        {post.title}
      </h1>
      {/* El HTML lo escribe quien administra WordPress (contenido de confianza). */}
      <div
        className="post-content mt-8"
        dangerouslySetInnerHTML={{ __html: post.content }}
      />
    </article>
  );
}

export default function PostPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  return (
    <>
      <SiteHeader />
      <main className="mx-auto max-w-2xl px-4 py-12 sm:px-6 sm:py-16">
        <Suspense fallback={<p className="text-tinta/70">Cargando artículo…</p>}>
          <PostView params={params} />
        </Suspense>
      </main>
      <Footer />
    </>
  );
}
