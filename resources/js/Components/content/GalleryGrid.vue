<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";

const props = defineProps<{
    images: { url: string; alt: string; title?: string; href?: string }[];
    featured?: boolean;
}>();

const page = usePage();
const dv = computed(() => page.props.publicLocale === "dv");
const viewer = ref<HTMLDialogElement>();
const index = ref<number | null>(null);
const current = computed(() => index.value === null ? null : props.images[index.value]);
const multiple = computed(() => props.images.length > 1);
const leadSize = computed(() => {
    if (!multiple.value) return "col-span-full aspect-video w-full max-w-3xl justify-self-center";
    if (props.images.length === 2) return "aspect-[3/2]";
    return "col-span-2 aspect-[3/2] md:row-span-2 md:aspect-auto";
});

function open(position: number) {
    index.value = position;
    viewer.value?.showModal();
}

function move(step: number) {
    if (index.value !== null && multiple.value) {
        index.value = (index.value + step + props.images.length) % props.images.length;
    }
}

let start: Touch | undefined;
function swipe(event: TouchEvent) {
    if (!start || event.touches.length) return;
    const dx = event.changedTouches[0].clientX - start.clientX;
    const dy = event.changedTouches[0].clientY - start.clientY;
    if (Math.abs(dx) > Math.max(50, Math.abs(dy))) {
        move((dx < 0 ? 1 : -1) * (dv.value ? -1 : 1));
    }
    start = undefined;
}
</script>

<template>
    <div class="grid grid-cols-2 gap-2 sm:gap-4"
        :class="{ 'md:grid-cols-3': images.length >= 3, 'lg:grid-cols-4': featured && images.length >= 5 }">
        <button v-for="(photo, position) in images" :key="photo.url" type="button"
            class="group relative isolate overflow-hidden rounded-lg bg-blue/5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue"
            :class="featured && position === 0 ? leadSize : 'aspect-[3/2]'"
            aria-haspopup="dialog" :aria-label="(dv ? 'ފޮޓޯ ބޮޑުކުރޭ' : 'Expand image') + ' · ' + (photo.alt || position + 1)"
            @click="open(position)">
            <img :src="photo.url" :alt="photo.alt" :loading="position === 0 ? 'eager' : 'lazy'"
                class="absolute inset-0 h-full w-full object-cover motion-safe:transition-transform motion-safe:duration-500 group-hover:scale-105" />
            <span aria-hidden="true"
                class="absolute end-2 top-2 grid h-8 w-8 place-items-center rounded-full bg-darkBlue/60 text-white transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100 sm:end-3 sm:top-3"
                :class="{ 'sm:opacity-0': position !== 0 || !featured }">
                <i class="pi pi-expand text-sm"></i>
            </span>
            <span v-if="featured && position === 0 && photo.title" aria-hidden="true"
                class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-darkBlue/90 to-transparent px-5 pb-5 pt-16 text-start text-xl font-bold text-white sm:px-7 sm:pb-7 sm:text-2xl">
                <bdi class="line-clamp-2">{{ photo.title }}</bdi>
            </span>
        </button>
    </div>

    <dialog ref="viewer" class="gallery-viewer fixed inset-0 m-auto h-dvh max-h-full w-full max-w-full bg-transparent text-white"
        :aria-label="dv ? 'ފޮޓޯ ގެލެރީ' : 'Image viewer'" @close="index = null"
        @keydown.left.prevent="move(dv ? 1 : -1)" @keydown.right.prevent="move(dv ? -1 : 1)">
        <div class="flex h-full flex-col p-3 sm:p-6" @click.self="viewer?.close()">
            <div class="flex items-center justify-between" @click.self="viewer?.close()">
                <span class="px-3 tabular-nums" dir="ltr" aria-live="polite">{{ (index ?? 0) + 1 }} / {{ images.length }}</span>
                <button autofocus type="button" class="viewer-control" :aria-label="dv ? 'ބަންދުކުރޭ' : 'Close'" @click="viewer?.close()">
                    <i aria-hidden="true" class="pi pi-times"></i>
                </button>
            </div>
            <div class="flex min-h-0 flex-1 touch-pan-y touch-pinch-zoom items-center justify-center py-3 sm:px-16"
                @click.self="viewer?.close()" @touchstart="start = $event.touches.length === 1 ? $event.touches[0] : undefined"
                @touchend="swipe" @touchcancel="start = undefined">
                <img v-if="current" :key="current.url" :src="current.url" :alt="current.alt"
                    class="h-full max-w-full object-contain" />
            </div>
            <div class="flex items-center justify-between gap-2">
                <button v-if="multiple" type="button" class="viewer-control sm:absolute sm:start-5 sm:top-1/2 sm:-translate-y-1/2"
                    :aria-label="dv ? 'ކުރީ ފޮޓޯ' : 'Previous image'" @click="move(-1)">
                    <i aria-hidden="true" class="pi pi-chevron-left rtl:rotate-180"></i>
                </button>
                <div v-if="current" class="mx-auto max-h-[22dvh] min-w-0 max-w-2xl overflow-y-auto text-center leading-relaxed" aria-live="polite">
                    <p v-if="current.alt !== current.title" dir="auto">{{ current.alt }}</p>
                    <a v-if="current.href" :href="current.href" class="underline underline-offset-4 hover:text-lightBlue">
                        <bdi>{{ current.title }}</bdi>
                    </a>
                </div>
                <button v-if="multiple" type="button" class="viewer-control sm:absolute sm:end-5 sm:top-1/2 sm:-translate-y-1/2"
                    :aria-label="dv ? 'ދެން އިން ފޮޓޯ' : 'Next image'" @click="move(1)">
                    <i aria-hidden="true" class="pi pi-chevron-right rtl:rotate-180"></i>
                </button>
            </div>
        </div>
    </dialog>
</template>

<style scoped>
.gallery-viewer::backdrop {
    background: rgb(0 8 24 / 95%);
}

:global(html:has(.gallery-viewer[open])) {
    overflow: hidden;
}

.viewer-control {
    @apply grid h-11 w-11 shrink-0 place-items-center rounded-full bg-white/15 hover:bg-white/30 focus-visible:outline focus-visible:outline-white;
}
</style>
