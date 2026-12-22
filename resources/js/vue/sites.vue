<script setup>
import { Head, Link } from '@inertiajs/vue3';
import Choice from './parts/choice.vue';
import HealthList from './parts/health-list.vue';
import Rating from './parts/rating.vue';
import Updated from './parts/updated.vue';
import { show } from './parts/show.js';
import './perfwatch.css';

defineProps({
    page: { type: Object, required: true },
    theme: { type: String, required: true },
    url: { type: String, required: true },
});
</script>

<template>
    <Head title="Website performance" />
    <div class="pw-page">
        <div :class="['pw', `pw-theme-${theme}`, 'pw-stack']">
            <div class="pw-head">
                <h1>Website performance</h1>
                <div class="pw-form">
                    <Choice label="Period" :value="page.range" :options="page.ranges" @choose="(range) => show(url, { range })" />
                </div>
            </div>
            <section v-for="server in page.servers" :key="server.name" class="pw-stack" :aria-label="server.label">
                <h2 v-if="page.servers.length > 1">{{ server.label }}</h2>
                <p v-if="server.error" class="pw-note" role="status">{{ server.error.message }}</p>
                <p v-else-if="server.sites.length === 0" class="pw-muted">There are no sites to show.</p>
                <ul v-else class="pw-grid">
                    <li v-for="site in server.sites" :key="site.id">
                        <div class="pw-card">
                            <div class="pw-top">
                                <div class="pw-break">
                                    <h3>
                                        <Link v-if="site.url" :href="site.url">{{ site.name }}</Link>
                                        <template v-else>{{ site.name }}</template>
                                    </h3>
                                    <p class="pw-muted">{{ site.origin }}</p>
                                </div>
                                <Rating :rating="site.assessment" :label="site.assessment_label" />
                            </div>
                            <dl class="pw-metrics">
                                <div v-for="metric in site.metrics" :key="metric.key">
                                    <dt>
                                        <abbr :title="metric.name">{{ metric.short }}</abbr>
                                    </dt>
                                    <dd>
                                        <span class="pw-value">{{ metric.value }}</span
                                        ><br />
                                        <Rating :rating="metric.rating" :label="metric.rating_label" />
                                    </dd>
                                </div>
                            </dl>
                            <HealthList :health="site.health" />
                            <p class="pw-muted">
                                {{ site.views }} page views
                                <template v-if="site.notices > 0"> · {{ site.notices }} {{ site.notices === 1 ? 'notice' : 'notices' }}</template>
                            </p>
                        </div>
                    </li>
                </ul>
                <Updated :stale="server.stale" :updated="server.updated" />
            </section>
        </div>
    </div>
</template>
