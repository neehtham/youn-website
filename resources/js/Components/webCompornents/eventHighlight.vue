<script lang="ts">
export default {
    name: "eventHighlight",

    props: {
        events: {
            type: Array as () => any[],
            required: true,
        },
    },

    methods: {
        getPhoto(slug: string) {
            // Mapping known slugs to their existing logos
            const logos: Record<string, string> = {
                string: "/images/program_logos/string.png",
                'king-of-the-ring': "/images/program_logos/ykotr.png",
                'set-your-goal': "/images/program_logos/syg.png",
            };
            return logos[slug] || "/images/events/placeholder.png";
        },
    },
};
</script>
<template>
    <div class="flex flex-col gap-5">
        <div
            v-for="event in events"
            :key="event.slug"
            class="flex flex-col xl:flex-row items-center"
        >
            <div class="flex flex-col gap-5 text-start xl:flex-row">
                <a :href="event.url">
                    <img
                        class="w-full xl:w-64 hover:opacity-85 transform transition-transform duration-400 hover:scale-105"
                        :src="event.cover_url ?? getPhoto(event.slug)"
                        alt=""
                    />
                </a>
                <div class="flex flex-col gap-2 items-center pt-5">
                    <a :href="event.url" class="w-full">
                        <p
                            class="text-3xl text-blue font-extrabold hover:underline"
                        >
                            {{ event.title || event.name }}
                        </p>
                    </a>
                    <p class="text-xl text-blue font-extrabold">
                        {{ event.excerpt || event.description }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
