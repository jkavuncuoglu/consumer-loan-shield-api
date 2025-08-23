<script setup lang="ts">
import ThemeToggle from '@/components/ThemeToggle.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';
import type { User } from '@/types';
import { computed } from 'vue';

interface Props {
    user: User;
    showEmail?: boolean;
    showThemeToggle?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    showEmail: false,
});

const { getInitials } = useInitials();

// Compute whether we should show the avatar image
const showAvatar = computed(() => props.user.avatar && props.user.avatar !== '');
</script>

<template>
    <Avatar class="h-8 w-8 overflow-hidden rounded-lg">
        <AvatarImage v-if="showAvatar" :src="user.avatar!" :alt="user.name" />
        <AvatarFallback class="rounded-lg text-black dark:text-white">
            {{ getInitials(user.first_name, user.last_name) }}
        </AvatarFallback>
    </Avatar>

    <div class="grid flex-2 text-left text-sm leading-tight">
        <span class="truncate font-medium">{{ $strings.capitalize(user.first_name) }} {{ $strings.capitalize(user.last_name) }}</span>
        <span v-if="showEmail" class="truncate text-xs text-muted-foreground">{{ user.email }}</span>
    </div>
    <ThemeToggle
        v-if="showThemeToggle"
        class="inline-flex h-10 w-10 items-center justify-center rounded-md border border-[#19140035] text-[#1b1b18] dark:border-[#3E3E3A] dark:text-[#EDEDEC]"
    />
</template>
