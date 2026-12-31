export default function Footer() {
  return (
    <footer className="relative isolate mt-12 overflow-hidden bg-noche text-white">
      <div className="stars-a pointer-events-none absolute inset-0 -z-10 opacity-60" />
      <div className="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-14 sm:px-6 md:flex-row md:items-end md:justify-between">
        <div>
          <p className="font-display text-2xl font-semibold">Matecosmos</p>
          <p className="mt-3 max-w-md text-white/70">
            Mates, termos y accesorios para que la ronda no pare.
          </p>
        </div>
        <p className="text-sm text-white/60">
          Diseñado y desarrollado por Agustín Torres.
        </p>
      </div>
    </footer>
  );
}
