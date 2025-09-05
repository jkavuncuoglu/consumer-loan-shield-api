<script setup lang="ts">
interface Props {
    depreciation: {
        future: Array<{
            month: number;
            date: string;
            estimated_value: number;
        }>;
        history?: Array<{
            month: number;
            date: string;
            estimated_value: number;
        }>;
        model: string;
        notes: string;
    };
}

defineProps<Props>();
</script>

<template>
    <div class="rounded-xl border bg-card shadow-sm">
        <div class="p-6 pb-4">
            <h3 class="text-lg font-semibold text-card-foreground">Depreciation Projection</h3>
            <p class="text-sm text-muted-foreground mt-1">{{ depreciation.model }} model</p>
        </div>
        
        <div class="overflow-auto max-h-96">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 sticky top-0">
                    <tr class="text-left">
                        <th class="py-3 px-6 font-medium text-muted-foreground">Month</th>
                        <th class="py-3 px-6 font-medium text-muted-foreground">Date</th>
                        <th class="py-3 px-6 font-medium text-muted-foreground">Estimated Value</th>
                        <th class="py-3 px-6 font-medium text-muted-foreground">Change</th>
                    </tr>
                </thead>
                <tbody>
                    <tr 
                        v-for="(row, index) in depreciation.future" 
                        :key="row.month" 
                        class="border-t hover:bg-muted/25 transition-colors"
                    >
                        <td class="py-3 px-6 text-card-foreground">{{ row.month }}</td>
                        <td class="py-3 px-6 text-muted-foreground">
                            {{ new Date(row.date).toLocaleDateString() }}
                        </td>
                        <td class="py-3 px-6 font-medium text-card-foreground">
                            ${{ row.estimated_value.toLocaleString() }}
                        </td>
                        <td class="py-3 px-6">
                            <span 
                                v-if="index > 0" 
                                class="text-sm"
                                :class="row.estimated_value < depreciation.future[index - 1].estimated_value 
                                    ? 'text-red-600 dark:text-red-400' 
                                    : 'text-green-600 dark:text-green-400'"
                            >
                                {{ row.estimated_value < depreciation.future[index - 1].estimated_value ? '-' : '+' }}${{ 
                                    Math.abs(row.estimated_value - depreciation.future[index - 1].estimated_value).toLocaleString() 
                                }}
                            </span>
                            <span v-else class="text-sm text-muted-foreground">—</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class="p-4 border-t bg-muted/25">
            <p class="text-xs text-muted-foreground">{{ depreciation.notes }}</p>
        </div>
    </div>
</template>