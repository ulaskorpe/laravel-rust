<script setup>
import BrandLogo from '@/components/BrandLogo.vue';
import FloatingConfigurator from '@/components/FloatingConfigurator.vue';
import { api } from '@/http';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRoute } from 'vue-router';

const props = defineProps({
    token: { type: String, required: true }
});

const { t } = useI18n();
const route = useRoute();

const email = ref(typeof route.query.email === 'string' ? route.query.email : '');
const password = ref('');
const passwordConfirmation = ref('');
const error = ref('');
const fieldErrors = ref({});
const done = ref(false);
const submitting = ref(false);

const linkInvalid = computed(() => !props.token || !email.value);

async function submit() {
    error.value = '';
    fieldErrors.value = {};
    submitting.value = true;

    try {
        const response = await api('/api/reset-password', {
            method: 'POST',
            body: JSON.stringify({
                token: props.token,
                email: email.value,
                password: password.value,
                password_confirmation: passwordConfirmation.value
            })
        });
        const data = await response.json().catch(() => ({}));

        if (response.status === 429) {
            error.value = t('auth.tooManyRequests');
            return;
        }

        if (!response.ok) {
            fieldErrors.value = data.errors ?? {};
            error.value = Object.values(fieldErrors.value).flat()[0] || data.message || t('auth.invalidResetLink');
            return;
        }

        done.value = true;
    } catch {
        error.value = t('errors.save');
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
                        <div class="text-surface-900 dark:text-surface-0 text-3xl font-medium mb-4">{{ t('auth.resetTitle') }}</div>
                        <span class="text-muted-color font-medium">{{ t('auth.resetText') }}</span>
                    </div>

                    <template v-if="done">
                        <Message severity="success" class="mb-6">{{ t('auth.passwordResetDone') }}</Message>
                        <router-link :to="{ name: 'login' }">
                            <Button :label="t('auth.goToLogin')" class="w-full" as="span" />
                        </router-link>
                    </template>
                    <template v-else-if="linkInvalid">
                        <Message severity="error" class="mb-6">{{ t('auth.invalidResetLink') }}</Message>
                        <div class="text-center">
                            <router-link :to="{ name: 'forgotPassword' }" class="font-medium text-primary hover:underline">{{ t('auth.forgotPassword') }}</router-link>
                        </div>
                    </template>
                    <form v-else @submit.prevent="submit">
                        <label for="reset-email" class="block text-surface-900 dark:text-surface-0 text-xl font-medium mb-2">{{ t('auth.email') }}</label>
                        <InputText id="reset-email" v-model="email" type="email" class="w-full md:w-[30rem] mb-6" autocomplete="username" readonly />

                        <label for="reset-password" class="block text-surface-900 dark:text-surface-0 text-xl font-medium mb-2">{{ t('auth.newPassword') }}</label>
                        <Password
                            inputId="reset-password"
                            v-model="password"
                            :placeholder="t('auth.newPassword')"
                            toggleMask
                            fluid
                            :feedback="false"
                            :invalid="!!fieldErrors.password"
                            :inputProps="{ autocomplete: 'new-password' }"
                            class="mb-6"
                            required
                        />

                        <label for="reset-password-confirmation" class="block text-surface-900 dark:text-surface-0 text-xl font-medium mb-2">{{ t('auth.confirmPassword') }}</label>
                        <Password
                            inputId="reset-password-confirmation"
                            v-model="passwordConfirmation"
                            :placeholder="t('auth.confirmPassword')"
                            toggleMask
                            fluid
                            :feedback="false"
                            :invalid="!!fieldErrors.password"
                            :inputProps="{ autocomplete: 'new-password' }"
                            class="mb-6"
                            required
                        />

                        <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
                        <Button type="submit" :label="t('auth.resetPassword')" class="w-full" :loading="submitting" />
                    </form>

                    <div v-if="!done" class="mt-8 text-center">
                        <router-link :to="{ name: 'login' }" class="font-medium text-primary hover:underline">{{ t('auth.backToLoginLink') }}</router-link>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
