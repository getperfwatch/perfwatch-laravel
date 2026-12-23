<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import Choice from './parts/choice.vue';
import HealthList from './parts/health-list.vue';
import Messages from './parts/messages.vue';
import Rating from './parts/rating.vue';
import Updated from './parts/updated.vue';
import { show } from './parts/show.js';
import './perfwatch.css';

const props = defineProps({
    page: { type: Object, required: true },
    theme: { type: String, required: true },
    url: { type: String, required: true },
    sites_url: { type: String, required: true },
});

const name = computed(() => props.page.name || 'Website performance');
const metricName = computed(() => props.page.metric.toUpperCase());
const chart = computed(() => props.page.detail?.chart ?? null);
const rows = computed(() => props.page.detail?.rows ?? []);
const releases = computed(() => props.page.releases?.rows ?? []);
const reports = computed(() => props.page.reports?.rows ?? []);

const choose = (change) => show(props.url, { range: props.page.range, metric: props.page.metric, device: props.page.device, ...change });
</script>

<template>
    <Head :title="name" />
    <div class="pw-page">
        <div :class="['pw', `pw-theme-${theme}`, 'pw-stack']">
            <p><Link :href="sites_url" :data="{ range: page.range }">All sites</Link></p>
            <div class="pw-head">
                <div class="pw-break">
                    <h1>{{ name }}</h1>
                    <p class="pw-muted">{{ page.origin }}</p>
                </div>
                <div class="pw-form">
                    <Choice label="Period" :value="page.range" :options="page.ranges" @choose="(range) => choose({ range })" />
                    <Choice label="Device" :value="page.device" :options="page.devices" @choose="(device) => choose({ device })" />
                </div>
            </div>
            <p v-if="page.error" class="pw-note" role="status">{{ page.error.message }}</p>
            <template v-else>
                <p>
                    <Rating :rating="page.assessment" :label="`Core Web Vitals: ${page.assessment_label}`" />&nbsp;
                    <span class="pw-muted">
                        {{ page.views }} page views
                        <template v-if="page.dashboard_url">
                            · <a :href="page.dashboard_url" target="_blank" rel="noopener noreferrer">Open in PerfWatch</a>
                        </template>
                    </span>
                </p>
                <p v-if="page.too_few_views" class="pw-note">There are fewer than 10 page views here, so there are no figures to show.</p>
                <div class="pw-tiles" role="group" aria-label="Choose a metric">
                    <button
                        v-for="metric in page.metrics"
                        :key="metric.key"
                        type="button"
                        class="pw-tile"
                        :aria-current="metric.key === page.metric ? 'true' : undefined"
                        @click="choose({ metric: metric.key })"
                    >
                        <span class="pw-muted">{{ metric.name }}</span>
                        <span class="pw-value">{{ metric.value }}</span>
                        <Rating :rating="metric.rating" :label="metric.rating_label" />
                        <span v-if="metric.change" class="pw-muted">{{ metric.change }}</span>
                    </button>
                </div>
                <section class="pw-card">
                    <h2>{{ metricName }} over time</h2>
                    <p v-if="page.detail?.error" class="pw-note" role="status">{{ page.detail.error.message }}</p>
                    <template v-else-if="chart">
                        <svg class="pw-chart" :viewBox="`0 0 ${chart.width} ${chart.height}`" role="img" :aria-label="chart.summary">
                            <line class="pw-line-good" x1="0" :x2="chart.width" :y1="chart.good_y" :y2="chart.good_y" />
                            <line v-if="chart.poor_y !== null" class="pw-line-poor" x1="0" :x2="chart.width" :y1="chart.poor_y" :y2="chart.poor_y" />
                            <path :d="chart.path" />
                            <circle v-for="dot in chart.dots" :key="dot.x" :cx="dot.x" :cy="dot.y" r="3" />
                        </svg>
                        <div class="pw-axis">
                            <span>{{ chart.from }}</span
                            ><span>{{ chart.good_label }}</span
                            ><span>{{ chart.to }}</span>
                        </div>
                    </template>
                    <p v-else class="pw-muted">There are no figures for this period.</p>
                    <div v-if="rows.length > 0" class="pw-scroll" tabindex="0" role="region" :aria-label="`${metricName} by page type`">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">Page type</th>
                                    <th scope="col">Rating</th>
                                    <th scope="col" class="pw-number">{{ metricName }}</th>
                                    <th scope="col" class="pw-number">Page views</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(row, index) in rows" :key="index">
                                    <td class="pw-break">{{ row.label }}</td>
                                    <td><Rating :rating="row.rating" :label="row.rating_label" /></td>
                                    <td class="pw-number">{{ row.value }}</td>
                                    <td class="pw-number">{{ row.views }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-if="page.detail?.rows_left_out > 0" class="pw-muted">
                        {{ page.detail.rows_left_out }} more left out, with fewer than 10 page views each.
                    </p>
                </section>
                <section class="pw-card" aria-label="Checks">
                    <h2>Checks</h2>
                    <HealthList :health="page.health" />
                </section>
                <Messages title="Needs attention" :items="page.notices" />
                <Messages title="Insights" :items="page.insights" />
                <section v-if="page.releases?.error || releases.length > 0" class="pw-card">
                    <h2>Releases</h2>
                    <p v-if="page.releases?.error" class="pw-note" role="status">{{ page.releases.error.message }}</p>
                    <ul v-else class="pw-list">
                        <li v-for="(release, index) in releases" :key="index" class="pw-break">
                            <strong>{{ release.name }}</strong
                            >&nbsp;<Rating :rating="release.verdict" :label="release.verdict_label" /><br />
                            <span class="pw-muted">{{ release.at }}</span>
                        </li>
                    </ul>
                </section>
                <section v-if="page.reports?.error || reports.length > 0" class="pw-card">
                    <h2>Monthly reports</h2>
                    <p v-if="page.reports?.error" class="pw-note" role="status">{{ page.reports.error.message }}</p>
                    <template v-else>
                        <p class="pw-muted">These open in PerfWatch, so you need a login there.</p>
                        <ul class="pw-tiles">
                            <li v-for="report in reports" :key="report.url">
                                <a :href="report.url" target="_blank" rel="noopener noreferrer">{{ report.label }}</a>
                            </li>
                        </ul>
                    </template>
                </section>
                <Updated :stale="page.stale" :updated="page.updated" />
            </template>
        </div>
    </div>
</template>
