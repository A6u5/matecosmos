import type { Metadata, Viewport } from "next";
import { Onest, Unbounded } from "next/font/google";
import type { ReactNode } from "react";
import "./globals.css";
import CartDrawer from "@/components/CartDrawer";
import { CartProvider } from "@/lib/cart";
import { SITE_NAME, SITE_URL } from "@/lib/site";

const display = Unbounded({
  subsets: ["latin"],
  variable: "--font-unbounded",
  display: "swap",
});

const sans = Onest({
  subsets: ["latin"],
  variable: "--font-onest",
  display: "swap",
});

const description =
  "Tienda de mates, termos, bombillas y accesorios. Proyecto de portfolio con Next.js, Laravel y WooCommerce.";

export const metadata: Metadata = {
  metadataBase: new URL(SITE_URL),
  title: {
    default: "Matecosmos | Mates, termos y accesorios",
    template: "%s | Matecosmos",
  },
  description,
  applicationName: SITE_NAME,
  openGraph: {
    type: "website",
    locale: "es_AR",
    siteName: SITE_NAME,
    title: "Matecosmos | Mates, termos y accesorios",
    description,
  },
  twitter: { card: "summary" },
};

export const viewport: Viewport = {
  themeColor: "#dcecf3",
};

export default function RootLayout({ children }: { children: ReactNode }) {
  return (
    <html lang="es-AR" className={`${display.variable} ${sans.variable}`}>
      <body className="font-sans antialiased">
        <CartProvider>
          {children}
          <CartDrawer />
        </CartProvider>
      </body>
    </html>
  );
}
