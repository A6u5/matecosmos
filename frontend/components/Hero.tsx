import type { CSSProperties } from "react";
import MateIcon from "@/components/MateIcon";

// La ronda: cada mate tiene el color de una de las variantes del catálogo.
const ronda = [
  { body: "#d9962f", rim: "#b9c3c7" }, // calabaza
  { body: "#8fc7e0", rim: "#e9eff1" }, // cerámica celeste
  { body: "#b9c3c7", rim: "#e9eff1" }, // acero
  { body: "#a8683a", rim: "#b9c3c7" }, // madera
  { body: "#f1ece2", rim: "#b9c3c7" }, // cerámica blanca
];

// Posición de cada mate sobre el círculo, en porcentaje (redondeado para que
// el servidor y el navegador calculen exactamente lo mismo).
function position(index: number, total: number) {
  const angle = (index / total) * Math.PI * 2 - Math.PI / 2;
  return {
    left: `${(50 + 50 * Math.cos(angle)).toFixed(2)}%`,
    top: `${(50 + 50 * Math.sin(angle)).toFixed(2)}%`,
  };
}

const dur = (seconds: number) => ({ "--dur": `${seconds}s` }) as CSSProperties;

export default function Hero() {
  return (
    <section className="mx-auto max-w-7xl px-3 pt-3 sm:px-6 sm:pt-5">
      <div className="relative isolate overflow-hidden rounded-[2rem] bg-noche text-white sm:rounded-[2.75rem]">
        <div className="stars-a pointer-events-none absolute inset-0 -z-10 opacity-80" />
        <div className="stars-b pointer-events-none absolute inset-0 -z-10 opacity-70" />

        <div className="grid items-center gap-6 lg:grid-cols-[1fr_minmax(0,520px)]">
          <div className="px-6 pb-2 pt-14 sm:px-12 lg:py-24">
            <h1 className="text-balance font-display text-[clamp(2.1rem,4.6vw,3.9rem)] font-semibold leading-[1.06] tracking-tight">
              Mates, termos y accesorios para armar tu ronda
            </h1>
            <p className="mt-6 max-w-md text-lg leading-relaxed text-white/75">
              Calabaza, cerámica, acero o madera. Termos que mantienen el agua
              caliente por horas y todo lo que va alrededor del mate.
            </p>
            <a
              href="#productos"
              className="mt-9 inline-flex rounded-full bg-calabaza px-7 py-3.5 font-semibold text-tinta transition hover:brightness-110 active:scale-[0.98]"
            >
              Ver productos
            </a>
          </div>

          <div className="px-8 pb-12 sm:px-16 lg:py-14 lg:pl-0 lg:pr-12">
            <div
              className="relative mx-auto aspect-square w-full max-w-[460px]"
              aria-hidden="true"
            >
              <div className="absolute inset-[16%] rounded-full bg-[radial-gradient(closest-side,rgba(125,196,230,0.4),transparent)]" />

              {/* anillo interior con dos planetas */}
              <div
                className="orbit-rev absolute inset-[22%] rounded-full border border-white/15"
                style={dur(46)}
              >
                <span className="absolute left-1/2 top-0 size-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full bg-calabaza shadow-[0_0_14px_4px_rgba(232,115,26,0.5)]" />
                <span className="absolute bottom-0 left-1/2 size-1.5 -translate-x-1/2 translate-y-1/2 rounded-full bg-white/80" />
              </div>

              {/* anillo exterior: la ronda de mates */}
              <div
                className="orbit absolute inset-[4%] rounded-full border border-dashed border-white/25"
                style={dur(90)}
              >
                {ronda.map((mate, i) => (
                  <div
                    key={i}
                    className="absolute w-[19%] -translate-x-1/2 -translate-y-1/2"
                    style={position(i, ronda.length)}
                  >
                    <div className="orbit-rev" style={dur(90)}>
                      <MateIcon
                        body={mate.body}
                        rim={mate.rim}
                        bombilla={false}
                        className="w-full drop-shadow-[0_8px_10px_rgba(0,0,0,0.35)]"
                      />
                    </div>
                  </div>
                ))}
              </div>

              {/* mate central */}
              <div className="float absolute inset-[31%]">
                <MateIcon className="h-full w-full drop-shadow-[0_18px_24px_rgba(0,0,0,0.45)]" />
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
