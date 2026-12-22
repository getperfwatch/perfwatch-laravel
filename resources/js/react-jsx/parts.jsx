import { router } from '@inertiajs/react';
import './perfwatch.css';
export function Shell({ theme, children }) {
    return (
        <div className="pw-page">
            <div className={`pw pw-theme-${theme} pw-stack`}>{children}</div>
        </div>
    );
}
export function Rating({ rating, label }) {
    return <span className={`pw-rating pw-${rating}`}>{label}</span>;
}
export function Problem({ error }) {
    return (
        <p className="pw-note" role="status">
            {error.message}
        </p>
    );
}
export function Updated({ stale, updated }) {
    if (stale) {
        return (
            <p className="pw-note" role="status">
                PerfWatch can&apos;t be reached right now. These are the last known figures{updated ? `, from ${updated}` : ''}.
            </p>
        );
    }
    return updated ? <p className="pw-muted">Updated {updated}</p> : null;
}
export function Choice({ label, value, options, onChange }) {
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
export function HealthList({ health }) {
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
export function Chart({ chart }) {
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
export function Messages({ title, items }) {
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
export function show(url, query) {
    const filled = Object.fromEntries(Object.entries(query).filter(([, value]) => value !== ''));
    router.get(url, filled, { preserveScroll: true, preserveState: true, replace: true });
}
