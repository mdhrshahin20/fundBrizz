import { Head, Link } from '@inertiajs/react';
import jsQR from 'jsqr';
import {
    ArrowLeft,
    Ban,
    Camera,
    Check,
    CircleAlert,
    RotateCcw,
} from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { index } from '@/routes/tenant/events';

type Attendee = {
    code: string;
    holder_name: string;
    type: string | null;
    status: string;
    checked_in_at: string | null;
};

type Stats = { checked_in: number; total: number };

type CheckinResult = {
    status: 'ok' | 'already' | 'unpaid' | 'not_found';
    ticket: Attendee | null;
    stats: Stats;
};

type Props = {
    event: { id: number; title: string; slug: string; starts_at: string };
    attendees: Attendee[];
    stats: Stats;
    checkinUrl: string;
};

const resultStyles: Record<
    CheckinResult['status'],
    { cls: string; icon: typeof Check; label: string }
> = {
    ok: {
        cls: 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
        icon: Check,
        label: 'Checked in',
    },
    already: {
        cls: 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
        icon: RotateCcw,
        label: 'Already checked in',
    },
    unpaid: {
        cls: 'border-red-300 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-950/40 dark:text-red-300',
        icon: Ban,
        label: 'Payment pending',
    },
    not_found: {
        cls: 'border-red-300 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-950/40 dark:text-red-300',
        icon: CircleAlert,
        label: 'Ticket not found',
    },
};

/** Read Laravel's XSRF-TOKEN cookie for the CSRF header. */
function xsrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

export default function CheckIn({
    event,
    attendees: initialAttendees,
    stats: initialStats,
    checkinUrl,
}: Props) {
    const [attendees, setAttendees] = useState<Attendee[]>(initialAttendees);
    const [stats, setStats] = useState<Stats>(initialStats);
    const [result, setResult] = useState<CheckinResult | null>(null);
    const [cameraError, setCameraError] = useState(false);
    const [manual, setManual] = useState('');

    const videoRef = useRef<HTMLVideoElement | null>(null);
    const canvasRef = useRef<HTMLCanvasElement | null>(null);
    const busyRef = useRef(false);
    const lastScanRef = useRef<{ code: string; at: number }>({
        code: '',
        at: 0,
    });

    const submitCode = useCallback(
        async (code: string) => {
            const clean = code.trim();

            if (!clean || busyRef.current) {
                return;
            }

            busyRef.current = true;

            try {
                const response = await fetch(checkinUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-XSRF-TOKEN': xsrfToken(),
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ code: clean }),
                });
                const data: CheckinResult = await response.json();
                setResult(data);
                setStats(data.stats);

                if (
                    (data.status === 'ok' || data.status === 'already') &&
                    data.ticket
                ) {
                    const ticket = data.ticket;
                    setAttendees((prev) =>
                        prev.map((a) =>
                            a.code === ticket.code
                                ? { ...a, checked_in_at: ticket.checked_in_at }
                                : a,
                        ),
                    );
                }

                if (data.status === 'ok') {
                    navigator.vibrate?.(80);
                }
            } catch {
                // Network hiccup — let the operator retry.
            } finally {
                busyRef.current = false;
            }
        },
        [checkinUrl],
    );

    // Camera scan loop.
    useEffect(() => {
        let stream: MediaStream | null = null;
        let raf = 0;
        let active = true;

        const tick = () => {
            if (!active) {
                return;
            }

            const video = videoRef.current;
            const canvas = canvasRef.current;

            if (video && canvas && video.readyState >= 2) {
                const w = video.videoWidth;
                const h = video.videoHeight;

                if (w && h) {
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d', {
                        willReadFrequently: true,
                    });

                    if (ctx) {
                        ctx.drawImage(video, 0, 0, w, h);
                        const img = ctx.getImageData(0, 0, w, h);
                        const found = jsQR(img.data, w, h);

                        if (found?.data) {
                            const now = Date.now();
                            const last = lastScanRef.current;

                            if (
                                found.data !== last.code ||
                                now - last.at > 3000
                            ) {
                                lastScanRef.current = {
                                    code: found.data,
                                    at: now,
                                };
                                void submitCode(found.data);
                            }
                        }
                    }
                }
            }

            raf = requestAnimationFrame(tick);
        };

        (async () => {
            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'environment' },
                });

                if (videoRef.current) {
                    videoRef.current.srcObject = stream;
                    await videoRef.current.play();
                }

                raf = requestAnimationFrame(tick);
            } catch {
                setCameraError(true);
            }
        })();

        return () => {
            active = false;

            if (raf) {
                cancelAnimationFrame(raf);
            }

            stream?.getTracks().forEach((track) => track.stop());
        };
    }, [submitCode]);

    const pct =
        stats.total > 0
            ? Math.round((stats.checked_in / stats.total) * 100)
            : 0;
    const Icon = result ? resultStyles[result.status].icon : Check;

    return (
        <>
            <Head title={`Check in · ${event.title}`} />

            <div className="mx-auto flex max-w-xl flex-col gap-5">
                <div>
                    <Link
                        href={index()}
                        className="mb-2 inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to events
                    </Link>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Check in — {event.title}
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {stats.checked_in} of {stats.total} checked in · {pct}%
                    </p>
                    <div className="mt-2 h-2 overflow-hidden rounded-full bg-muted">
                        <div
                            className="h-full rounded-full bg-primary transition-all"
                            style={{ width: `${pct}%` }}
                        />
                    </div>
                </div>

                {/* Scanner */}
                <div className="overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
                    {cameraError ? (
                        <div className="flex flex-col items-center gap-2 p-8 text-center text-muted-foreground">
                            <Camera className="size-6" />
                            <p className="text-sm">
                                Camera unavailable — grant permission or use the
                                code entry below.
                            </p>
                        </div>
                    ) : (
                        <div className="relative aspect-square w-full bg-black">
                            <video
                                ref={videoRef}
                                muted
                                playsInline
                                className="size-full object-cover"
                            />
                            <div className="pointer-events-none absolute inset-[18%] rounded-2xl border-2 border-white/70" />
                        </div>
                    )}
                    <canvas ref={canvasRef} className="hidden" />
                </div>

                {/* Result */}
                {result && (
                    <div
                        className={`flex items-center gap-3 rounded-2xl border px-4 py-3 ${resultStyles[result.status].cls}`}
                    >
                        <Icon className="size-5 shrink-0" />
                        <div className="min-w-0">
                            <div className="font-semibold">
                                {resultStyles[result.status].label}
                            </div>
                            {result.ticket && (
                                <div className="truncate text-sm">
                                    {result.ticket.holder_name}
                                    {result.ticket.type
                                        ? ` · ${result.ticket.type}`
                                        : ''}
                                </div>
                            )}
                        </div>
                    </div>
                )}

                {/* Manual entry */}
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        void submitCode(manual);
                        setManual('');
                    }}
                    className="flex gap-2"
                >
                    <input
                        value={manual}
                        onChange={(e) => setManual(e.target.value)}
                        placeholder="Enter ticket code"
                        className="h-10 flex-1 rounded-md border border-input bg-background px-3 font-mono text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                    />
                    <button
                        type="submit"
                        className="inline-flex h-10 items-center rounded-md bg-primary px-4 text-sm font-semibold text-primary-foreground hover:opacity-90"
                    >
                        Check in
                    </button>
                </form>

                {/* Roster */}
                <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                    <h2 className="mb-3 text-sm font-medium">
                        Attendees ({attendees.length})
                    </h2>
                    {attendees.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No tickets sold yet.
                        </p>
                    ) : (
                        <ul className="divide-y divide-border">
                            {attendees.map((a) => (
                                <li
                                    key={a.code}
                                    className="flex items-center justify-between gap-3 py-2.5 text-sm"
                                >
                                    <div className="min-w-0">
                                        <div className="truncate font-medium">
                                            {a.holder_name}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {a.type}
                                            {a.status === 'reserved'
                                                ? ' · unpaid'
                                                : ''}
                                        </div>
                                    </div>
                                    {a.checked_in_at ? (
                                        <span className="inline-flex items-center gap-1 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                                            <Check className="size-3.5" />
                                            In
                                        </span>
                                    ) : (
                                        <button
                                            type="button"
                                            onClick={() => submitCode(a.code)}
                                            disabled={a.status === 'reserved'}
                                            className="rounded-md border border-input px-2.5 py-1 text-xs font-medium hover:bg-muted disabled:cursor-not-allowed disabled:opacity-40"
                                        >
                                            Check in
                                        </button>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </>
    );
}
