import { Suspense } from "react";
import Footer from "@/components/Footer";
import OrderStatus from "@/components/OrderStatus";
import SiteHeader from "@/components/SiteHeader";

async function OrderView({ params }: { params: Promise<{ uuid: string }> }) {
  const { uuid } = await params;
  return <OrderStatus uuid={uuid} />;
}

export default function OrderPage({
  params,
}: {
  params: Promise<{ uuid: string }>;
}) {
  return (
    <>
      <SiteHeader />
      <main className="mx-auto max-w-2xl px-4 py-12 sm:px-6 sm:py-16">
        <Suspense fallback={<p className="text-tinta/70">Cargando pedido…</p>}>
          <OrderView params={params} />
        </Suspense>
      </main>
      <Footer />
    </>
  );
}
