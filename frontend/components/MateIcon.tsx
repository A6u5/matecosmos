type Props = {
  body?: string;
  rim?: string;
  bombilla?: boolean;
  className?: string;
};

/** Mate ilustrado: cuerpo, virola, yerba y bombilla. */
export default function MateIcon({
  body = "#d9962f",
  rim = "#b9c3c7",
  bombilla = true,
  className,
}: Props) {
  return (
    <svg
      viewBox="0 0 120 130"
      className={className}
      aria-hidden="true"
      fill="none"
    >
      <path
        d="M16 58C6 84 14 116 60 122C106 116 114 84 104 58Z"
        fill={body}
      />
      <path
        d="M26 72C23 88 28 101 40 109"
        stroke="#fff"
        strokeOpacity=".3"
        strokeWidth="4"
        strokeLinecap="round"
      />
      <ellipse cx="60" cy="58" rx="45" ry="12" fill={rim} />
      <ellipse cx="60" cy="57" rx="38" ry="8.5" fill="#24441a" />
      <ellipse cx="62" cy="55" rx="27" ry="5.5" fill="#4f8f3a" />
      {bombilla && (
        <>
          <path
            d="M70 54L93 12"
            stroke="#d5dde0"
            strokeWidth="4"
            strokeLinecap="round"
          />
          <circle cx="94" cy="10" r="5" fill="#e9eff1" />
        </>
      )}
    </svg>
  );
}
