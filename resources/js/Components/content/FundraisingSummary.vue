<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed } from "vue";

interface Image {
    url: string;
    alt: string;
    caption: string | null;
}

export interface Initiative {
    title: string;
    url: string;
    currency: string | null;
    current_amount_raised: string;
    target_amount: string | null;
    target_reached: boolean;
    percentage: number;
    starts_at: string | null;
    ends_at: string | null;
    status: "open" | "closed" | "scheduled" | "preview";
    cover: Image | null;
    proposal_url: string | null;
    inquiry_url: string | null;
    description?: string | null;
    html?: string | null;
    images?: Image[];
}

const props = defineProps<{ initiative: Initiative }>();
const page = usePage();
const dv = computed(() => page.props.publicLocale === "dv");
const status = computed(() => ({
    open: dv.value ? "ސުވާލު ފޮނުވެވޭ" : "Open for inquiries",
    closed: dv.value ? "ސުވާލު ފޮނުވޭނެ ވަގުތު ހަމަވެއްޖެ" : "Inquiries closed",
    scheduled: dv.value ? "އަދި ފެށިފައެއް ނުވޭ" : "Upcoming",
    preview: dv.value ? "ޑްރާފްޓް" : "Draft preview",
})[props.initiative.status]);
const number = new Intl.NumberFormat("en-MV", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const percentage = new Intl.NumberFormat("en-MV", { maximumFractionDigits: 2 });
const dateLabel = (date: string) => date.slice(0, 16).replace("T", " ");
</script>

<template>
    <div class="space-y-4 text-blue">
        <div class="flex flex-wrap gap-x-4 gap-y-2 text-sm font-semibold">
            <span class="text-dark_pink">{{ status }}</span>
            <span v-if="initiative.target_reached">{{ dv ? "ޓާގެޓަށް ވާސިލުވެއްޖެ" : "Target reached" }}</span>
        </div>
        <div v-if="initiative.currency && initiative.target_amount" class="space-y-2">
            <dl class="flex flex-wrap items-end gap-x-6 gap-y-2">
                <div>
                    <dt class="text-sm">{{ dv ? "ލިބުނު އަދަދު" : "Verified amount raised" }}</dt>
                    <dd dir="ltr" class="text-start text-xl font-bold tabular-nums">{{ initiative.currency }} {{ number.format(Number(initiative.current_amount_raised)) }}</dd>
                </div>
                <div>
                    <dt class="text-sm">{{ dv ? "ޓާގެޓް" : "Target" }}</dt>
                    <dd dir="ltr" class="text-start font-semibold tabular-nums">{{ initiative.currency }} {{ number.format(Number(initiative.target_amount)) }}</dd>
                </div>
            </dl>
            <div class="flex items-center gap-3">
                <div class="h-2 flex-1 overflow-hidden rounded-full bg-blue/10" aria-hidden="true">
                    <div class="h-full rounded-full bg-dark_pink" :style="{ width: Math.min(initiative.percentage, 100) + '%' }"></div>
                </div>
                <span class="text-sm font-semibold tabular-nums" dir="ltr">{{ percentage.format(initiative.percentage) }}%</span>
            </div>
        </div>
        <dl v-if="initiative.starts_at || initiative.ends_at" class="flex flex-wrap gap-x-6 gap-y-2 text-sm">
            <div v-if="initiative.starts_at">
                <dt class="font-semibold">{{ dv ? "ފަށާ ގަޑި" : "Starts" }}</dt>
                <dd><time :datetime="initiative.starts_at" dir="ltr">{{ dateLabel(initiative.starts_at) }}</time></dd>
            </div>
            <div v-if="initiative.ends_at">
                <dt class="font-semibold">{{ dv ? "ސުވާލު ފޮނުވޭ އެންމެ ފަހު ގަޑި" : "Inquiry deadline" }}</dt>
                <dd><time :datetime="initiative.ends_at" dir="ltr">{{ dateLabel(initiative.ends_at) }}</time></dd>
            </div>
            <div>
                <dt class="font-semibold">{{ dv ? "ގަޑީގެ ހިސާބު" : "Time zone" }}</dt>
                <dd dir="ltr">{{ page.props.siteTimezone }}</dd>
            </div>
        </dl>
    </div>
</template>
