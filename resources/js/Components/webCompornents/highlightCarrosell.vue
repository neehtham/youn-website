<script lang="ts">
import { Autoplay } from "swiper/modules";

// Import Swiper Vue.js components
import { Swiper, SwiperSlide } from "swiper/vue";

// Import Swiper styles
import "swiper/css";
import "swiper/css/autoplay";
import "swiper/css/pagination";

export default {
    components: {
        Swiper,
        SwiperSlide,
    },
    props: {
        events: {
            type: Array as () => any[],
            required: true,
        },
    },
    setup(props) {
        const onSwiper = (swiper: any) => {
            console.log(swiper);
        };
        const onSlideChange = () => {
            console.log("slide change");
        };

        const getPhoto = (slug: string) => {
            const logos: Record<string, string> = {
                string: "/images/program_logos/string.png",
                'king-of-the-ring': "/images/program_logos/ykotr.png",
                'set-your-goal': "/images/program_logos/syg.png",
            };
            return logos[slug] || "/images/events/placeholder.png";
        };

        return {
            onSwiper,
            onSlideChange,
            getPhoto,
            modules: [Autoplay],
        };
    },
};
</script>
<template>
    <div class="w-full min-w-0 max-w-md px-6 xl:max-w-lg">
        <swiper
            :modules="modules"
            :slides-per-view="1"
            :space-between="50"
            :scrollbar="{ draggable: true }"
            :autoplay="{ delay: 2000, disableOnInteraction: false }"
            @swiper="onSwiper"
            @slideChange="onSlideChange"
        >
            <swiper-slide v-for="event in events" :key="event.slug">
                <div class="flex flex-col gap-5 text-start xl:flex-row">
                    <a :href="event.url">
                        <img
                            class="w-full rounded-lg xl:w-64"
                            :src="event.cover_url ?? getPhoto(event.slug)"
                            alt=""
                        />
                    </a>
                    <div class="flex flex-col gap-2 items-center pb-4">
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
            </swiper-slide>
        </swiper>
    </div>
</template>
