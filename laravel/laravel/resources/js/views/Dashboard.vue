<script setup>
import { ref } from 'vue';
import BestSellingWidget from '@/components/dashboard/BestSellingWidget.vue';
import RecentSalesWidget from '@/components/dashboard/RecentSalesWidget.vue';
import RevenueStreamWidget from '@/components/dashboard/RevenueStreamWidget.vue';
import StatsWidget from '@/components/dashboard/StatsWidget.vue';
import VisitPlacesChart from '@/components/dashboard/VisitPlacesChart.vue';
import VisitsChart from '@/components/dashboard/VisitsChart.vue';

const places = ref(null);
</script>

<template>
    <div class="grid grid-cols-12 gap-8">
        <VisitsChart @loaded="places = $event" />
        <div class="col-span-12 grid grid-cols-12 gap-8">
            <VisitPlacesChart :payload="places" />
        </div>
        <StatsWidget />

        <div class="col-span-12 xl:col-span-6">
            <RecentSalesWidget />
            <BestSellingWidget />
        </div>
        <div class="col-span-12 xl:col-span-6">
            <RevenueStreamWidget />
        </div>
    </div>
</template>
