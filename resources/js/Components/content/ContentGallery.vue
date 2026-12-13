<script setup lang="ts">
defineProps<{ images: { id: string; url: string; alt: string }[] }>();
</script>

<template>
    <section v-if="images.length" class="mt-12" aria-labelledby="gallery-heading">
        <h2 id="gallery-heading" class="mb-6 text-3xl font-bold font-berlin text-blue">Gallery</h2>
        <div class="grid grid-cols-2 gap-4 md:grid-cols-3">
            <img v-for="image in images" :key="image.id" :src="image.url" :alt="image.alt"
                loading="lazy" class="aspect-[4/3] h-full w-full rounded-lg object-cover shadow-sm" />
        </div>
    </section>
</template>
