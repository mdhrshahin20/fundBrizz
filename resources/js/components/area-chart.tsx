import { useRef, useState } from 'react';

export type ChartPoint = { label: string; date: string; value: number };

type Props = {
    points: ChartPoint[];
    color: string;
    /** Formats a raw value for the tooltip (e.g. currency or a plain count). */
    format: (value: number) => string;
};

const VIEW_W = 1000;
const VIEW_H = 300;
const PAD_TOP = 24;
const PAD_BOTTOM = 8;

/**
 * A dependency-free, responsive SVG area chart with an interactive hover
 * crosshair + tooltip. The viewBox is a fixed coordinate space that scales to
 * the container width; the invisible overlay maps pointer position back to the
 * nearest data point.
 */
export function AreaChart({ points, color, format }: Props) {
    const wrapRef = useRef<HTMLDivElement>(null);
    const [active, setActive] = useState<number | null>(null);

    const hasData = points.some((p) => p.value > 0);
    const max = Math.max(1, ...points.map((p) => p.value));
    const n = points.length;

    const x = (i: number) => (n > 1 ? (i / (n - 1)) * VIEW_W : VIEW_W / 2);
    const y = (v: number) =>
        VIEW_H - PAD_BOTTOM - (v / max) * (VIEW_H - PAD_TOP - PAD_BOTTOM);

    const line = points
        .map((p, i) => `${i === 0 ? 'M' : 'L'}${x(i).toFixed(1)},${y(p.value).toFixed(1)}`)
        .join(' ');
    const area = `${line} L${x(n - 1).toFixed(1)},${VIEW_H} L${x(0).toFixed(1)},${VIEW_H} Z`;

    const gridLines = [0.25, 0.5, 0.75, 1].map((f) => VIEW_H - PAD_BOTTOM - f * (VIEW_H - PAD_TOP - PAD_BOTTOM));

    const onMove = (e: React.MouseEvent<HTMLDivElement>) => {
        if (n === 0) {
            return;
        }
        const rect = wrapRef.current?.getBoundingClientRect();
        if (!rect) {
            return;
        }
        const ratio = (e.clientX - rect.left) / rect.width;
        const i = Math.max(0, Math.min(n - 1, Math.round(ratio * (n - 1))));
        setActive(i);
    };

    // A handful of evenly-spaced x-axis labels so they never overlap.
    const labelEvery = Math.ceil(n / 6);

    return (
        <div className="w-full">
            <div
                ref={wrapRef}
                className="relative"
                onMouseMove={onMove}
                onMouseLeave={() => setActive(null)}
            >
                <svg
                    viewBox={`0 0 ${VIEW_W} ${VIEW_H}`}
                    preserveAspectRatio="none"
                    className="h-56 w-full"
                >
                    <defs>
                        <linearGradient id="areaFill" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stopColor={color} stopOpacity="0.28" />
                            <stop offset="100%" stopColor={color} stopOpacity="0" />
                        </linearGradient>
                    </defs>

                    {gridLines.map((gy) => (
                        <line
                            key={gy}
                            x1="0"
                            y1={gy}
                            x2={VIEW_W}
                            y2={gy}
                            className="stroke-border"
                            strokeWidth="1"
                            strokeDasharray="4 6"
                            vectorEffect="non-scaling-stroke"
                        />
                    ))}

                    {hasData && (
                        <>
                            <path d={area} fill="url(#areaFill)" />
                            <path
                                d={line}
                                fill="none"
                                stroke={color}
                                strokeWidth="2.5"
                                strokeLinejoin="round"
                                strokeLinecap="round"
                                vectorEffect="non-scaling-stroke"
                            />
                        </>
                    )}

                    {active !== null && hasData && (
                        <>
                            <line
                                x1={x(active)}
                                y1={PAD_TOP - 12}
                                x2={x(active)}
                                y2={VIEW_H}
                                stroke={color}
                                strokeWidth="1"
                                strokeOpacity="0.4"
                                vectorEffect="non-scaling-stroke"
                            />
                            <circle
                                cx={x(active)}
                                cy={y(points[active].value)}
                                r="4"
                                fill={color}
                                stroke="var(--background)"
                                strokeWidth="2"
                                vectorEffect="non-scaling-stroke"
                            />
                        </>
                    )}
                </svg>

                {active !== null && hasData && (
                    <div
                        className="pointer-events-none absolute top-0 z-10 -translate-x-1/2 rounded-lg border border-border bg-popover px-3 py-2 text-center shadow-md"
                        style={{
                            left: `${(x(active) / VIEW_W) * 100}%`,
                        }}
                    >
                        <div className="text-xs text-muted-foreground">
                            {points[active].label}
                        </div>
                        <div className="text-sm font-semibold tabular-nums">
                            {format(points[active].value)}
                        </div>
                    </div>
                )}

                {!hasData && (
                    <div className="pointer-events-none absolute inset-0 flex items-center justify-center">
                        <span className="text-sm text-muted-foreground">
                            No donation data in this range.
                        </span>
                    </div>
                )}
            </div>

            <div className="mt-2 flex justify-between px-1 text-[11px] text-muted-foreground">
                {points.map((p, i) =>
                    i % labelEvery === 0 || i === n - 1 ? (
                        <span key={p.date} className="tabular-nums">
                            {p.label}
                        </span>
                    ) : null,
                )}
            </div>
        </div>
    );
}
