<script setup>
import BrandLogo from '@/components/BrandLogo.vue';
import FloatingConfigurator from '@/components/FloatingConfigurator.vue';
import { api, ApiError } from '@/http';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const email = ref('');
const error = ref('');
const message = ref('');
const submitting = ref(false);

async function submit() {
    error.value = '';
    submitting.value = true;

    try {
        const response = await api('/api/forgot-password', {
            method: 'POST',
            body: JSON.stringify({ email: email.value })
        });
        const data = await response.json().catch(() => ({}));

        if (response.status === 429) {
            error.value = t('auth.tooManyRequests');
            return;
        }

        if (!response.ok) {
            const first = Object.values(data.errors ?? {}).flat()[0];
            throw new ApiError(first || data.message || t('errors.save'), data.errors ?? {});
        }

        message.value = data.message;
    } catch (exception) {
        error.value = exception.message;
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <FloatingConfigurator />
    <div class="bg-surface-50 dark:bg-surface-950 flex items-center justify-center min-h-screen min-w-[100vw] overflow-hidden">
        <div class="flex flex-col items-center justify-center">
            <div style="border-radius: 56px; padding: 0.3rem; background: linear-gradient(180deg, var(--primary-color) 10%, rgba(33, 150, 243, 0) 30%)">
                <div class="w-full bg-surface-0 dark:bg-surface-900 py-20 px-8 sm:px-20" style="border-radius: 53px">
                    <div class="text-center mb-8">
                        <BrandLogo class="mb-8 h-20 w-auto mx-auto" />
                        <div class="text-surface-900 dark:text-surface-0 text-3xl font-medium mb-4">{{ t('auth.forgotTitle') }}</div>
                        <span class="text-muted-color font-medium">{{ t('auth.forgotText') }}</span>
                    </div>

                    <Message v-if="message" severity="success" class="mb-6">{{ message }}</Message>
                    <form v-else @submit.prevent="submit">
                        <label for="forgot-email" class="block text-surface-900 dark:text-surface-0 text-xl font-medium mb-2">{{ t('auth.email') }}</label>
                        <InputText id="forgot-email" v-model="email" type="email" :placeholder="t('auth.emailPlaceholder')" class="w-full md:w-[30rem] mb-6" autocomplete="username" required />
                        <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
                        <Button type="submit" :label="t('auth.sendResetLink')" class="w-full" :loading="submitting" />
                    </form>

                    <div class="mt-8 text-center">
                        <router-link :to="{ name: 'login' }" class="font-medium text-primary hover:underline">{{ t('auth.backToLoginLink') }}</router-link>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
