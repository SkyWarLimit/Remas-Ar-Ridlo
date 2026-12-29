<script setup lang="ts">
import AuthLayout from '@/layouts/auth/AuthSimpleLayout.vue';

const { title = '', description = '' } = defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <AuthLayout :title="title" :description="description">
    <div class="fixed top-4 right-4 z-50">
        <ThemeToggle />
    </div>
        <slot />
    </AuthLayout>
</template>
