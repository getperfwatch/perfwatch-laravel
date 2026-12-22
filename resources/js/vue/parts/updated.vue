<script setup>
defineProps({ stale: { type: Boolean, required: true }, updated: { type: String, default: null } });
</script>

<template>
    <p v-if="stale" class="pw-note" role="status">
        PerfWatch can't be reached right now. These are the last known figures{{ updated ? `, from ${updated}` : '' }}.
    </p>
    <p v-else-if="updated" class="pw-muted">Updated {{ updated }}</p>
</template>
