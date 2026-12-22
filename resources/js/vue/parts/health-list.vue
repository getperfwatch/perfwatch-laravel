<script setup>
import Rating from './rating.vue';

defineProps({ health: { type: Object, required: true } });
</script>

<template>
    <dl class="pw-metrics">
        <div v-if="health.lab">
            <dt>Lab score</dt>
            <dd>{{ health.lab.mobile }} mobile, {{ health.lab.desktop }} desktop</dd>
        </div>
        <div v-if="health.uptime">
            <dt>Uptime, 30 days</dt>
            <dd>{{ health.uptime.availability }} <Rating :rating="health.uptime.state" :label="health.uptime.label" /></dd>
        </div>
        <div v-if="health.accessibility">
            <dt>Accessibility</dt>
            <dd>Grade {{ health.accessibility.grade }}, {{ health.accessibility.standard }}</dd>
        </div>
    </dl>
</template>
