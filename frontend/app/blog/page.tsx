import type { Metadata } from "next";
import Link from "next/link";
import { Suspense } from "react";
import Footer from "@/components/Footer";
import SiteHeader from "@/components/SiteHeader";
import { formatDate, getPosts } from "@/lib/content";

export const metadata: Metadata = {
  title: "Blog",
  description: "Guías y consejos para elegir, curar y cebar el mejor mate.",
};

async function PostList() {
  const posts = await getPosts();

  if (posts.length === 0) {
    return (
      <p className="rounded-3xl bg-papel p-10 text-center text-tinta/70">
        Todavía no hay artículos. Publicá el primero desde WordPress.
      </p>
    );
  }

  return (
    <ul className="grid gap-5 md:grid-cols-2">
      {posts.map((post) => (
        <li key={post.slug}>
          <Link
            href={`/blog/${post.slug}`}
            className="group block h-full rounded-3xl bg-papel p-7 transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-tinta/10"
          >
            <time className="text-sm text-tinta/70" dateTime={post.date ?? undefined}>
              {formatDate(post.date)}
            </time>
            <h2 className="mt-2 font-display text-xl font-semibold leading-snug tracking-tight group-hover:text-yerba">
              {post.title}
            </h2>
            <p className="mt-3 leading-relaxed text-tinta/75">{post.excerpt}</p>
          </Link>
        </li>
      ))}
    </ul>
  );
}

export default function BlogPage() {
  return (
    <>
      <SiteHeader />
      <main className="mx-auto max-w-5xl px-4 py-12 sm:px-6 sm:py-16">
        <h1 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
          Blog
        </h1>
        <p className="mt-3 max-w-xl text-tinta/70">
          Guías y consejos para elegir, curar y cebar el mejor mate.
        </p>
        <div className="mt-10">
          <Suspense fallback={<p className="text-tinta/70">Cargando artículos…</p>}>
            <PostList />
          </Suspense>
        </div>
      </main>
      <Footer />
    </>
  );
}
