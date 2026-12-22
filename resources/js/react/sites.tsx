import { Head, Link } from '@inertiajs/react';
import { Choice, HealthList, Problem, Rating, Shell, show, Updated } from './parts';
import type { Failure, Health, Metric, Option, Theme } from './parts';

type Site = {
    id: number;
    name: string;
    origin: string;
    url: string | null;
    views: string;
    assessment: string;
    assessment_label: string;
    metrics: Metric[];
    health: Health;
    notices: number;
};
type Server = { name: string; label: string; sites: Site[]; error: Failure | null; stale: boolean; updated: string | null };
type Props = { page: { range: string; ranges: Option[]; servers: Server[] }; theme: Theme; url: string };

function Card({ site }: { site: Site }) {
    return (
        <div className="pw-card">
            <div className="pw-top">
                <div className="pw-break">
                    <h3>{site.url ? <Link href={site.url}>{site.name}</Link> : site.name}</h3>
                    <p className="pw-muted">{site.origin}</p>
                </div>
                <Rating rating={site.assessment} label={site.assessment_label} />
            </div>
            <dl className="pw-metrics">
                {site.metrics.map((metric) => (
                    <div key={metric.key}>
                        <dt>
                            <abbr title={metric.name}>{metric.short}</abbr>
                        </dt>
                        <dd>
                            <span className="pw-value">{metric.value}</span>
                            <br />
                            <Rating rating={metric.rating} label={metric.rating_label} />
                        </dd>
                    </div>
                ))}
            </dl>
            <HealthList health={site.health} />
            <p className="pw-muted">
                {site.views} page views
                {site.notices > 0 && ` · ${site.notices} ${site.notices === 1 ? 'notice' : 'notices'}`}
            </p>
        </div>
    );
}

export default function Sites({ page, theme, url }: Props) {
    return (
        <Shell theme={theme}>
            <Head title="Website performance" />
            <div className="pw-head">
                <h1>Website performance</h1>
                <div className="pw-form">
                    <Choice label="Period" value={page.range} options={page.ranges} onChange={(range) => show(url, { range })} />
                </div>
            </div>
            {page.servers.map((server) => (
                <section key={server.name} className="pw-stack" aria-label={server.label}>
                    {page.servers.length > 1 && <h2>{server.label}</h2>}
                    {server.error && <Problem error={server.error} />}
                    {!server.error && server.sites.length === 0 && <p className="pw-muted">There are no sites to show.</p>}
                    {server.sites.length > 0 && (
                        <ul className="pw-grid">
                            {server.sites.map((site) => (
                                <li key={site.id}>
                                    <Card site={site} />
                                </li>
                            ))}
                        </ul>
                    )}
                    <Updated stale={server.stale} updated={server.updated} />
                </section>
            ))}
        </Shell>
    );
}
