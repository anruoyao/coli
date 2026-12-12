<script setup>
defineProps({ gateUrl: { type: String, required: true }, preview: String });
</script>

<template>
    <a :href="gateUrl" class="age-locked-post rounded-xl border border-bord-pr text-lab-pr">
        <span class="age-locked-backdrop" aria-hidden="true"></span>
        <img v-if="preview" :src="preview" alt="" class="age-locked-backdrop">
        <span class="relative rounded-full bg-bg-pr px-4 py-2 font-medium">{{ $t('compliance.verify_to_view') }}</span>
    </a>
</template>

<style scoped>
.age-locked-post {
    position: relative;
    isolation: isolate;
    display: grid;
    place-items: center;
    min-height: 7rem;
    overflow: hidden;
}
.age-locked-backdrop {
    position: absolute;
    inset: -1rem;
    background: linear-gradient(125deg, #2e2736 20%, #5b4468 40%, #211f30 65%);
    width: 100%;
    height: 100%;
    object-fit: cover;
    filter: blur(24px);
}
</style>
