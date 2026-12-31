/** Dirección pública de la tienda (se usa en sitemap, metadatos y datos estructurados). */
export const SITE_URL = (
  process.env.NEXT_PUBLIC_SITE_URL ?? "http://localhost:3000"
).replace(/\/$/, "");

export const SITE_NAME = "Matecosmos";

/** Serializa datos estructurados (JSON-LD) sin permitir cerrar la etiqueta <script>. */
export function jsonLd(data: unknown): string {
  return JSON.stringify(data).replace(/</g, "\\u003c");
}
