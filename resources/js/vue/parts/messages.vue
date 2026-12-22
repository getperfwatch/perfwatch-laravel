<script setup>
defineProps({ title: { type: String, required: true }, items: { type: Array, required: true } });
</script>

<template>
    <section v-if="items.length > 0" class="pw-card">
        <h2>{{ title }}</h2>
        <ul class="pw-list">
            <li v-for="(item, index) in items" :key="index" class="pw-break">
                <strong>{{ item.title }}</strong>
                <template v-if="item.detail"><br />{{ item.detail }}</template>
                <template v-if="item.since"
                    ><br /><span class="pw-muted">Since {{ item.since }}</span></template
                >
            </li>
        </ul>
    </section>
</template>
