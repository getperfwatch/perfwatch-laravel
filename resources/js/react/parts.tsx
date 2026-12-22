import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';
import './perfwatch.css';

export type Theme = 'auto' | 'class' | 'light' | 'dark';
export type Option = { value: string; label: string };
export type Failure = { code: string; message: string };
export type Metric = {
    key: string;
    short: string;
    name: string;
    value: string;
    rating: string;
    rating_label: string;
    change: string | null;
    trend: string | null;
};
export type Health = {
    lab: { mobile: string; desktop: string } | null;
    uptime: { state: string; label: string; availability: string } | null;
    accessibility: { grade: string; standard: string } | null;
};
export type Message = { title: string; detail: string | null; since: string | null };
export type ChartData = {
    width: number;
    height: number;
    path: string;
    dots: { x: number; y: number }[];
    good_y: number;
    poor_y: number | null;
    good_label: string;
    from: string;
    to: string;
    summary: string;
};

export function Shell({ theme, children }: { theme: Theme; children: ReactNode }) {
    return (
        <div className="pw-page">
            <div className={`pw pw-theme-${theme} pw-stack`}>{children}</div>
        </div>
    );
}

export function Rating({ rating, label }: { rating: string; label: string }) {
    return <span className={`pw-rating pw-${rating}`}>{label}</span>;
}

export function Problem({ error }: { error: Failure }) {
    return (
        <p className="pw-note" role="status">
            {error.message}
        </p>
    );
}

export function Updated({ stale, updated }: { stale: boolean; updated: string | null }) {
    if (stale) {
        return (
            <p className="pw-note" role="status">
                PerfWatch can&apos;t be reached right now. These are the last known figures{updated ? `, from ${updated}` : ''}.
            </p>
        );
    }

    return updated ? <p className="pw-muted">Updated {updated}</p> : null;
}

export function Choice({ label, value, options, onChange }: { label: string; value: string; options: Option[]; onChange: (value: string) => void }) {
    return (
        <label>
            {label}
            <select value={value} onChange={(event) => onChange(event.target.value)}>
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
        </label>
    );
}

export function HealthList({ health }: { health: Health }) {
    return (
        <dl className="pw-metrics">
            {health.lab && (
                <div>
                    <dt>Lab score</dt>
                    <dd>
                        {health.lab.mobile} mobile, {health.lab.desktop} desktop
                    </dd>
                </div>
            )}
            {health.uptime && (
                <div>
                    <dt>Uptime, 30 days</dt>
                    <dd>
                        {health.uptime.availability} <Rating rating={health.uptime.state} label={health.uptime.label} />
                    </dd>
                </div>
            )}
            {health.accessibility && (
                <div>
                    <dt>Accessibility</dt>
                    <dd>
                        Grade {health.accessibility.grade}, {health.accessibility.standard}
                    </dd>
                </div>
            )}
        </dl>
    );
}

export function Chart({ chart }: { chart: ChartData }) {
    return (
        <>
            <svg className="pw-chart" viewBox={`0 0 ${chart.width} ${chart.height}`} role="img" aria-label={chart.summary}>
                <line className="pw-line-good" x1="0" x2={chart.width} y1={chart.good_y} y2={chart.good_y} />
                {chart.poor_y !== null && <line className="pw-line-poor" x1="0" x2={chart.width} y1={chart.poor_y} y2={chart.poor_y} />}
                <path d={chart.path} />
                {chart.dots.map((dot) => (
                    <circle key={dot.x} cx={dot.x} cy={dot.y} r="3" />
                ))}
            </svg>
            <div className="pw-axis">
                <span>{chart.from}</span>
                <span>{chart.good_label}</span>
                <span>{chart.to}</span>
            </div>
        </>
    );
}

export function Messages({ title, items }: { title: string; items: Message[] }) {
    if (items.length === 0) {
        return null;
    }

    return (
        <section className="pw-card">
            <h2>{title}</h2>
            <ul className="pw-list">
                {items.map((item, index) => (
                    <li key={index} className="pw-break">
                        <strong>{item.title}</strong>
                        {item.detail && (
                            <>
                                <br />
                                {item.detail}
                            </>
                        )}
                        {item.since && (
                            <>
                                <br />
                                <span className="pw-muted">Since {item.since}</span>
                            </>
                        )}
                    </li>
                ))}
            </ul>
        </section>
    );
}

/** Ask for the same page with other choices, leaving out the empty ones. */
export function show(url: string, query: Record<string, string>) {
    const filled = Object.fromEntries(Object.entries(query).filter(([, value]) => value !== ''));
    router.get(url, filled, { preserveScroll: true, preserveState: true, replace: true });
}
