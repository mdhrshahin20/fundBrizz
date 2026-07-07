import { useId } from 'react';
import { cn } from '@/lib/utils';

/**
 * Self-contained, brand-aware SVG illustrations for the marketing site + auth.
 * No external assets. Colors come from the Tailwind palette CSS variables so
 * everything adapts to light/dark automatically. `tone="light"` renders in white
 * for placement on top of the emerald gradient surfaces (e.g. the CTA band).
 */

type Tone = 'brand' | 'light';

function palette(tone: Tone) {
    return tone === 'light'
        ? {
              line: 'rgba(255,255,255,0.35)',
              soft: 'rgba(255,255,255,0.12)',
              from: '#ffffff',
              to: 'rgba(255,255,255,0.65)',
              ink: '#0f766e',
          }
        : {
              line: 'var(--color-emerald-500)',
              soft: 'var(--color-emerald-500)',
              from: 'var(--color-emerald-500)',
              to: 'var(--color-teal-500)',
              ink: '#ffffff',
          };
}

/**
 * A "growing ecosystem" motif: a central sprout inside a gradient disc, ringed by
 * dashed orbits carrying little heart / coin / spark nodes. On-brand for Bloom.
 */
export function OrbitArt({
    className,
    tone = 'brand',
}: {
    className?: string;
    tone?: Tone;
}) {
    const id = useId().replace(/:/g, '');
    const c = palette(tone);

    return (
        <svg
            viewBox="0 0 400 400"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden
            className={cn('h-auto w-full', className)}
        >
            <defs>
                <linearGradient id={`${id}-g`} x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stopColor={c.from} />
                    <stop offset="100%" stopColor={c.to} />
                </linearGradient>
                <radialGradient id={`${id}-glow`} cx="50%" cy="50%" r="50%">
                    <stop offset="0%" stopColor={c.soft} stopOpacity="0.35" />
                    <stop offset="100%" stopColor={c.soft} stopOpacity="0" />
                </radialGradient>
            </defs>

            <circle cx="200" cy="200" r="190" fill={`url(#${id}-glow)`} />

            {/* Orbits */}
            <ellipse
                cx="200"
                cy="200"
                rx="150"
                ry="150"
                stroke={c.line}
                strokeOpacity={tone === 'light' ? 1 : 0.35}
                strokeWidth="1.5"
                strokeDasharray="2 8"
            />
            <ellipse
                cx="200"
                cy="200"
                rx="110"
                ry="110"
                stroke={c.line}
                strokeOpacity={tone === 'light' ? 1 : 0.25}
                strokeWidth="1.5"
            />

            {/* Central disc + sprout */}
            <circle cx="200" cy="200" r="64" fill={`url(#${id}-g)`} />
            <circle
                cx="200"
                cy="200"
                r="64"
                fill="none"
                stroke={tone === 'light' ? 'rgba(255,255,255,0.5)' : '#ffffff'}
                strokeOpacity="0.25"
                strokeWidth="1.5"
            />
            <g
                stroke={c.ink}
                strokeWidth="7"
                strokeLinecap="round"
                strokeLinejoin="round"
                fill="none"
            >
                <path d="M200 232v-34" />
                <path d="M200 198c0-16 12-28 28-28 0 16-12 28-28 28Z" />
                <path d="M200 206c0-14-11-24-25-24 0 14 11 24 25 24Z" />
            </g>

            {/* Nodes: coin (top), heart (right), spark (bottom-left) */}
            <g transform="translate(200 50)">
                <circle r="20" fill={`url(#${id}-g)`} />
                <text
                    x="0"
                    y="6"
                    textAnchor="middle"
                    fontSize="20"
                    fontWeight="700"
                    fill={c.ink}
                >
                    $
                </text>
            </g>
            <g transform="translate(310 200)">
                <circle r="20" fill={`url(#${id}-g)`} />
                <path
                    d="M0 8c-7-5-11-9-11-14a5.5 5.5 0 0 1 11-2 5.5 5.5 0 0 1 11 2c0 5-4 9-11 14Z"
                    fill={c.ink}
                />
            </g>
            <g transform="translate(96 300)">
                <circle r="18" fill={`url(#${id}-g)`} />
                <path
                    d="M0-9 2.6-2.6 9 0 2.6 2.6 0 9-2.6 2.6-9 0-2.6-2.6Z"
                    fill={c.ink}
                />
            </g>
        </svg>
    );
}

/**
 * A rising bar chart flowing into a growth curve with a sprout at the crest and
 * coins drifting up — "raise more over time".
 */
export function GrowthArt({ className }: { className?: string }) {
    const id = useId().replace(/:/g, '');

    return (
        <svg
            viewBox="0 0 420 320"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden
            className={cn('h-auto w-full', className)}
        >
            <defs>
                <linearGradient id={`${id}-bar`} x1="0" y1="1" x2="0" y2="0">
                    <stop
                        offset="0%"
                        stopColor="var(--color-emerald-500)"
                        stopOpacity="0.15"
                    />
                    <stop offset="100%" stopColor="var(--color-emerald-500)" />
                </linearGradient>
                <linearGradient id={`${id}-line`} x1="0" y1="0" x2="1" y2="0">
                    <stop offset="0%" stopColor="var(--color-emerald-500)" />
                    <stop offset="100%" stopColor="var(--color-teal-500)" />
                </linearGradient>
            </defs>

            {/* baseline */}
            <line
                x1="24"
                y1="280"
                x2="396"
                y2="280"
                stroke="var(--color-border)"
                strokeWidth="2"
            />

            {/* bars */}
            {[
                { x: 60, h: 70 },
                { x: 130, h: 120 },
                { x: 200, h: 100 },
                { x: 270, h: 170 },
            ].map((b) => (
                <rect
                    key={b.x}
                    x={b.x}
                    y={280 - b.h}
                    width="42"
                    height={b.h}
                    rx="10"
                    fill={`url(#${id}-bar)`}
                />
            ))}

            {/* growth curve */}
            <path
                d="M60 230 C130 210 150 150 200 150 S300 90 360 70"
                stroke={`url(#${id}-line)`}
                strokeWidth="4"
                strokeLinecap="round"
            />

            {/* crest node + sprout */}
            <circle
                cx="360"
                cy="70"
                r="26"
                fill="var(--color-emerald-500)"
            />
            <g
                stroke="#ffffff"
                strokeWidth="3.5"
                strokeLinecap="round"
                strokeLinejoin="round"
                fill="none"
            >
                <path d="M360 84v-14" />
                <path d="M360 70c0-8 6-14 14-14 0 8-6 14-14 14Z" />
                <path d="M360 74c0-7-6-12-13-12 0 7 6 12 13 12Z" />
            </g>

            {/* drifting coins */}
            {[
                { x: 300, y: 40, r: 12 },
                { x: 250, y: 24, r: 9 },
                { x: 340, y: 26, r: 8 },
            ].map((coin) => (
                <g key={`${coin.x}-${coin.y}`} transform={`translate(${coin.x} ${coin.y})`}>
                    <circle
                        r={coin.r}
                        fill="var(--color-teal-500)"
                        fillOpacity="0.9"
                    />
                    <text
                        x="0"
                        y={coin.r / 2.6}
                        textAnchor="middle"
                        fontSize={coin.r * 1.1}
                        fontWeight="700"
                        fill="#ffffff"
                    >
                        $
                    </text>
                </g>
            ))}
        </svg>
    );
}

/**
 * A single decorative "confetti" scatter of brand shapes (hearts, coins, sparks,
 * leaves) — meant to float in a hero/section background. Purely ornamental.
 */
export function ConfettiDecor({ className }: { className?: string }) {
    const bits = [
        { t: 'heart', x: 8, y: 22, s: 22, o: 0.9, a: 'float' },
        { t: 'coin', x: 78, y: 14, s: 26, o: 0.85, a: 'float-slow' },
        { t: 'spark', x: 30, y: 70, s: 18, o: 0.8, a: 'float-slow' },
        { t: 'leaf', x: 88, y: 62, s: 24, o: 0.85, a: 'float' },
        { t: 'coin', x: 16, y: 48, s: 16, o: 0.7, a: 'float' },
        { t: 'spark', x: 66, y: 82, s: 14, o: 0.7, a: 'float-slow' },
    ] as const;

    return (
        <div
            aria-hidden
            className={cn('pointer-events-none absolute inset-0', className)}
        >
            {bits.map((b, i) => (
                <div
                    key={i}
                    className={`absolute animate-${b.a}`}
                    style={{
                        left: `${b.x}%`,
                        top: `${b.y}%`,
                        opacity: b.o,
                        animationDelay: `${i * 0.4}s`,
                    }}
                >
                    <Bit type={b.t} size={b.s} />
                </div>
            ))}
        </div>
    );
}

function Bit({ type, size }: { type: string; size: number }) {
    const grad = 'from-emerald-500 to-teal-600';
    if (type === 'coin') {
        return (
            <span
                className={`flex items-center justify-center rounded-full bg-gradient-to-br ${grad} font-bold text-white shadow-lg shadow-emerald-600/20`}
                style={{ width: size, height: size, fontSize: size * 0.55 }}
            >
                $
            </span>
        );
    }
    if (type === 'leaf') {
        return (
            <svg width={size} height={size} viewBox="0 0 24 24" fill="none">
                <path
                    d="M12 21c0-9 6-15 15-15 0 9-6 15-15 15Z"
                    fill="var(--color-emerald-500)"
                    fillOpacity="0.9"
                />
            </svg>
        );
    }
    if (type === 'spark') {
        return (
            <svg width={size} height={size} viewBox="0 0 24 24" fill="none">
                <path
                    d="M12 2l2.4 7.6L22 12l-7.6 2.4L12 22l-2.4-7.6L2 12l7.6-2.4Z"
                    fill="var(--color-teal-500)"
                    fillOpacity="0.85"
                />
            </svg>
        );
    }
    // heart
    return (
        <span
            className={`flex items-center justify-center rounded-full bg-gradient-to-br ${grad} text-white shadow-lg shadow-emerald-600/20`}
            style={{ width: size, height: size }}
        >
            <svg
                width={size * 0.55}
                height={size * 0.55}
                viewBox="0 0 24 24"
                fill="currentColor"
            >
                <path d="M12 21c-7-4.6-10-8-10-12a5 5 0 0 1 10-1.7A5 5 0 0 1 22 9c0 4-3 7.4-10 12Z" />
            </svg>
        </span>
    );
}
