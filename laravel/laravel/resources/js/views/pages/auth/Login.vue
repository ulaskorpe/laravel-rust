<script setup>
import BrandLogo from '@/components/BrandLogo.vue';
import { safeRedirect } from '@/router';
import { canEnterPanel, isStaff, useAuth } from '@/auth';
import FloatingConfigurator from '@/components/FloatingConfigurator.vue';
import { api } from '@/http';
import { onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';

const { t } = useI18n();

const email = ref('');
const password = ref('');
const captcha = ref('');
const captchaImage = ref('');
const captchaLoading = ref(false);
const checked = ref(false);
const error = ref('');
const submitting = ref(false);

const route = useRoute();
const router = useRouter();
const { login } = useAuth();

async function loadCaptcha() {
    captchaLoading.value = true;

    try {
        const response = await api('/api/captcha', { method: 'GET' });
        const data = await response.json().catch(() => ({}));

        captchaImage.value = response.ok && typeof data.image === 'string' ? data.image : '';
        captcha.value = '';
    } catch {
        captchaImage.value = '';
    } finally {
        captchaLoading.value = false;
    }
}

onMounted(loadCaptcha);

async function submit() {
    error.value = '';
    submitting.value = true;

    try {
        const account = await login({
            email: email.value,
            password: password.value,
            captcha: captcha.value,
            remember: checked.value
        });

        if (!canEnterPanel(account)) {
            await router.push({ name: 'accessDenied' });
            return;
        }

        if (!isStaff(account)) {
            await router.push({ name: 'websites.index' });
            return;
        }

        await router.push(safeRedirect(route.query.redirect));
    } catch (exception) {
        if (exception.code === 'session_expired') {
            error.value = t('auth.sessionExpired');
        } else if (exception.code === 'sign_in_failed') {
            error.value = t('auth.failed');
        } else {
            error.value = exception.message;
        }

        await loadCaptcha();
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

                        <span class="text-muted-color font-medium">{{ t('auth.continue') }}</span>
                    </div>

                    <form @submit.prevent="submit">
                        <label for="email1" class="block text-surface-900 dark:text-surface-0 text-xl font-medium mb-2">{{ t('auth.email') }}</label>
                        <InputText id="email1" type="email" :placeholder="t('auth.emailPlaceholder')" class="w-full md:w-[30rem] mb-8" v-model="email" autocomplete="username" required />

                        <label for="password1" class="block text-surface-900 dark:text-surface-0 font-medium text-xl mb-2">{{ t('auth.password') }}</label>
                        <Password id="password1" v-model="password" :placeholder="t('auth.password')" :toggleMask="true" class="mb-4" fluid :feedback="false" :inputProps="{ autocomplete: 'current-password' }" required></Password>

                        <label for="captcha" class="block text-surface-900 dark:text-surface-0 font-medium text-xl mb-2">{{ t('auth.captcha') }}</label>
                        <div class="flex items-center gap-3 mb-8">
                            <InputText id="captcha" v-model="captcha" :placeholder="t('auth.captchaPlaceholder')" class="flex-1" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="16" required />
                            <img v-if="captchaImage" :src="captchaImage" :alt="t('auth.captcha')" class="h-12 w-36 rounded-md border border-surface-200 bg-surface-50 object-cover dark:border-surface-700" />
                            <Button type="button" icon="pi pi-refresh" severity="secondary" text rounded :aria-label="t('auth.captchaRefresh')" :loading="captchaLoading" @click="loadCaptcha" />
                        </div>

                        <div class="flex items-center justify-between gap-4 mt-2 mb-8">
                            <div class="flex items-center">
                                <Checkbox v-model="checked" inputId="rememberme1" binary class="mr-2" />
                                <label for="rememberme1" class="cursor-pointer">{{ t('auth.remember') }}</label>
                            </div>
                            <router-link :to="{ name: 'forgotPassword' }" class="font-medium text-primary hover:underline">{{ t('auth.forgotPassword') }}</router-link>
                        </div>
                        <p v-if="error" class="mb-4 text-red-500">{{ error }}</p>
                        <Button type="submit" :label="t('auth.signIn')" class="w-full" :loading="submitting"></Button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.pi-eye {
    transform: scale(1.6);
    margin-right: 1rem;
}

.pi-eye-slash {
    transform: scale(1.6);
    margin-right: 1rem;
}
</style>
