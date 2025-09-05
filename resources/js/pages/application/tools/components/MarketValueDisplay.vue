<script setup lang="ts">
interface Props {
    result: {
        base_value: number | null;
        market?: {
            provider: string;
            value: number;
            currency: string;
            timestamp: string;
        };
    };
}

defineProps<Props>();
</script>

<template>
    <div class="rounded-xl border bg-card p-6 shadow-sm">
        <h3 class="mb-4 text-lg font-semibold text-card-foreground">Market Value</h3>
        
        <div class="space-y-3">
            <div class="flex justify-between items-center">
                <span class="text-sm text-muted-foreground">Base value:</span>
                <span class="font-medium text-card-foreground">
                    {{ result.base_value !== null ? '$' + result.base_value.toLocaleString() : 'N/A' }}
                </span>
            </div>
            
            <div v-if="result.market" class="flex justify-between items-center">
                <span class="text-sm text-muted-foreground">Provider:</span>
                <span class="font-medium text-card-foreground">
                    {{ result.market.provider.toUpperCase() }}
                </span>
            </div>
            
            <div v-if="result.market" class="flex justify-between items-center">
                <span class="text-sm text-muted-foreground">Market value:</span>
                <span class="font-medium text-green-600 dark:text-green-400">
                    ${{ result.market.value.toLocaleString() }}
                </span>
            </div>
            
            <div v-if="result.market" class="flex justify-between items-center">
                <span class="text-sm text-muted-foreground">Currency:</span>
                <span class="font-medium text-card-foreground">
                    {{ result.market.currency }}
                </span>
            </div>
            
            <div v-if="result.market" class="flex justify-between items-center">
                <span class="text-sm text-muted-foreground">Last updated:</span>
                <span class="text-xs text-muted-foreground">
                    {{ new Date(result.market.timestamp).toLocaleDateString() }}
                </span>
            </div>
        </div>
    </div>
</template>