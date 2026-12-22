<script setup>
defineProps({
    label: { type: String, required: true },
    value: { type: String, required: true },
    options: { type: Array, required: true },
});
defineEmits(['choose']);
</script>

<template>
    <label>
        {{ label }}
        <select :value="value" @change="$emit('choose', $event.target.value)">
            <option v-for="option in options" :key="option.value" :value="option.value">{{ option.label }}</option>
        </select>
    </label>
</template>
