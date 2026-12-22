<script setup>
defineProps({ rating: { type: String, required: true }, label: { type: String, required: true } });
</script>

<template>
    <span :class="['pw-rating', `pw-${rating}`]">{{ label }}</span>
</template>
