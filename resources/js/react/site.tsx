import { Head, Link } from '@inertiajs/react';
import { Chart, Choice, HealthList, Messages, Problem, Rating, Shell, show, Updated } from './parts';
import type { ChartData, Failure, Health, Message, Metric, Option, Theme } from './parts';

type Row = { label: string; views: string; value: string; rating: string; rating_label: string };
type Release = { name: string; at: string | null; verdict: string; verdict_label: string };
type Report = { label: string; url: string };
type Page = {
    name: string | null;
    origin: string;
    range: string;
    ranges: Option[];
    device: string;
    devices: Option[];
    metric: string;
    views: string;
    too_few_views: boolean;
    assessment: string;
    assessment_label: string;
    metrics: Metric[];
    health: Health;
    insights: Message[];
    notices: Message[];
    dashboard_url: string | null;
    detail: { error: Failure | null; chart?: ChartData | null; rows?: Row[]; rows_left_out?: number } | null;
    releases: { error: Failure | null; rows?: Release[] } | null;
    reports: { error: Failure | null; rows?: Report[] } | null;
    error: Failure | null;
    stale: boolean;
    updated: string | null;
};
type Props = { page: Page; theme: Theme; url: string; sites_url: string };

function Detail({ page }: { page: Page }) {
    const metric = page.metric.toUpperCase();
    const detail = page.detail;
    const rows = detail?.rows ?? [];

    return (
        <section className="pw-card">
            <h2>{metric} over time</h2>
            {detail?.error && <Problem error={detail.error} />}
            {detail?.chart && <Chart chart={detail.chart} />}
            {detail && !detail.error && !detail.chart && <p className="pw-muted">There are no figures for this period.</p>}
            {rows.length > 0 && (
                <div className="pw-scroll" tabIndex={0} role="region" aria-label={`${metric} by page type`}>
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Page type</th>
                                <th scope="col">Rating</th>
                                <th scope="col" className="pw-number">
                                    {metric}
                                </th>
                                <th scope="col" className="pw-number">
                                    Page views
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((row, index) => (
                                <tr key={index}>
                                    <td className="pw-break">{row.label}</td>
                                    <td>
                                        <Rating rating={row.rating} label={row.rating_label} />
                                    </td>
                                    <td className="pw-number">{row.value}</td>
                                    <td className="pw-number">{row.views}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
            {(detail?.rows_left_out ?? 0) > 0 && (
                <p className="pw-muted">{detail?.rows_left_out} more left out, with fewer than 10 page views each.</p>
            )}
        </section>
    );
}

export default function Site({ page, theme, url, sites_url }: Props) {
    const name = page.name || 'Website performance';
    const choose = (change: Record<string, string>) => show(url, { range: page.range, metric: page.metric, device: page.device, ...change });
    const releases = page.releases?.rows ?? [];
    const reports = page.reports?.rows ?? [];

    return (
        <Shell theme={theme}>
            <Head title={name} />
            <p>
                <Link href={sites_url} data={{ range: page.range }}>
                    All sites
                </Link>
            </p>
            <div className="pw-head">
                <div className="pw-break">
                    <h1>{name}</h1>
                    <p className="pw-muted">{page.origin}</p>
                </div>
                <div className="pw-form">
                    <Choice label="Period" value={page.range} options={page.ranges} onChange={(range) => choose({ range })} />
                    <Choice label="Device" value={page.device} options={page.devices} onChange={(device) => choose({ device })} />
                </div>
            </div>
            {page.error ? (
                <Problem error={page.error} />
            ) : (
                <>
                    <p>
                        <Rating rating={page.assessment} label={`Core Web Vitals: ${page.assessment_label}`} />{' '}
                        <span className="pw-muted">
                            {page.views} page views
                            {page.dashboard_url && (
                                <>
                                    {' · '}
                                    <a href={page.dashboard_url} target="_blank" rel="noopener noreferrer">
                                        Open in PerfWatch
                                    </a>
                                </>
                            )}
                        </span>
                    </p>
                    {page.too_few_views && <p className="pw-note">There are fewer than 10 page views here, so there are no figures to show.</p>}
                    <div className="pw-tiles" role="group" aria-label="Choose a metric">
                        {page.metrics.map((metric) => (
                            <button
                                key={metric.key}
                                type="button"
                                className="pw-tile"
                                aria-current={metric.key === page.metric ? 'true' : undefined}
                                onClick={() => choose({ metric: metric.key })}
                            >
                                <span className="pw-muted">{metric.name}</span>
                                <span className="pw-value">{metric.value}</span>
                                <Rating rating={metric.rating} label={metric.rating_label} />
                                {metric.change && <span className="pw-muted">{metric.change}</span>}
                            </button>
                        ))}
                    </div>
                    <Detail page={page} />
                    <section className="pw-card" aria-label="Checks">
                        <h2>Checks</h2>
                        <HealthList health={page.health} />
                    </section>
                    <Messages title="Needs attention" items={page.notices} />
                    <Messages title="Insights" items={page.insights} />
                    {(page.releases?.error || releases.length > 0) && (
                        <section className="pw-card">
                            <h2>Releases</h2>
                            {page.releases?.error && <Problem error={page.releases.error} />}
                            <ul className="pw-list">
                                {releases.map((release, index) => (
                                    <li key={index} className="pw-break">
                                        <strong>{release.name}</strong> <Rating rating={release.verdict} label={release.verdict_label} />
                                        <br />
                                        <span className="pw-muted">{release.at}</span>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}
                    {(page.reports?.error || reports.length > 0) && (
                        <section className="pw-card">
                            <h2>Monthly reports</h2>
                            {page.reports?.error ? (
                                <Problem error={page.reports.error} />
                            ) : (
                                <>
                                    <p className="pw-muted">These open in PerfWatch, so you need a login there.</p>
                                    <ul className="pw-tiles">
                                        {reports.map((report) => (
                                            <li key={report.url}>
                                                <a href={report.url} target="_blank" rel="noopener noreferrer">
                                                    {report.label}
                                                </a>
                                            </li>
                                        ))}
                                    </ul>
                                </>
                            )}
                        </section>
                    )}
                    <Updated stale={page.stale} updated={page.updated} />
                </>
            )}
        </Shell>
    );
}
