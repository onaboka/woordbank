<script setup lang="ts">
import { languageNames, type Language } from '@/types';

defineProps<{ language: Language; solid?: boolean }>();
</script>

<template>
    <span
        class="inline-block font-semibold"
        :class="[
            solid ? 'rounded-[7px] px-3 py-[3px] text-on-ink' : 'rounded-md px-2 py-px text-[13px]',
            solid
                ? language === 'nl' ? 'bg-orange-ink' : 'bg-blue-ink'
                : language === 'nl' ? 'bg-orange-soft text-orange-ink' : 'bg-blue-soft text-blue-ink',
        ]"
        >{{ languageNames[language] }}</span
    >
</template>
