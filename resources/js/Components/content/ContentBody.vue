<script setup lang="ts">
defineProps<{ html: string }>();
</script>

<template>
    <!-- The server renders and sanitizes the allowed content blocks. -->
    <div class="content-body" v-html="html" />
</template>

<style scoped>
.content-body {
    @apply break-words text-lg leading-relaxed text-blue;
}

.content-body > :deep(* + *) {
    @apply mt-6;
}

.content-body :deep(h2),
.content-body :deep(h3) {
    @apply mt-10 font-berlin font-bold leading-tight;
}

.content-body :deep(h2) {
    @apply text-3xl;
}

.content-body :deep(h3) {
    @apply text-2xl;
}

.content-body :deep(img) {
    @apply h-auto max-w-full rounded-xl;
}

.content-body :deep(figcaption) {
    @apply mt-2 text-center text-sm text-gray-600;
}

.content-body :deep(blockquote) {
    @apply rounded-lg border-l-4 border-pink bg-lightBlue/20 p-6;
}

.content-body :deep(cite) {
    @apply mt-3 block text-sm;
}

.content-body :deep(ul) {
    @apply list-disc pl-6;
}

.content-body :deep(ol) {
    @apply list-decimal pl-6;
}

.content-body :deep(li + li) {
    @apply mt-2;
}

.content-body :deep(a) {
    @apply text-dark_pink underline underline-offset-4 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue;
}

.content-body :deep(hr) {
    @apply my-10 border-lightBlue;
}
</style>
