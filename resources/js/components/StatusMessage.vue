<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import type { SharedProps } from '@/types';

const page = usePage<SharedProps>();
</script>

<template>
    <div role="status">
        <p v-if="page.props.status" class="rounded-[10px] bg-ink px-[18px] py-3 text-on-ink [overflow-wrap:anywhere]">
            {{ page.props.status }}
        </p>
    </div>
</template>
