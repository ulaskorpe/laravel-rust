<script setup>
import { useAuth } from '@/auth';
import { api, apiSend, ApiError } from '@/http';
import { useToast } from 'primevue/usetoast';
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const { user } = useAuth();
const { t } = useI18n();
const toast = useToast();

const name = ref(user.value?.name ?? '');
const uploading = ref(false);
const savingName = ref(false);
const savingPassword = ref(false);
const avatarError = ref('');
const nameErrors = ref({});
const passwordErrors = ref({});
const currentPassword = ref('');
const password = ref('');
const passwordConfirmation = ref('');

watch(
    () => user.value?.name,
    (value) => {
        name.value = value ?? '';
    }
);

function roleLabel(role) {
    if (role === 'super-admin') {
        return t('roles.superAdmin');
    }

    if (role === 'admin' || role === 'user') {
        return t(`roles.${role}`);
    }

    return role;
}

async function onAvatar(event) {
    const file = event.target.files?.[0];
    event.target.value = '';

    if (!file) {
        return;
    }

    uploading.value = true;
    avatarError.value = '';
    const body = new FormData();
    body.append('avatar', file);

    try {
        const response = await api('/api/settings/avatar', { method: 'POST', body });
        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            avatarError.value = data.errors?.avatar?.[0] || data.message || t('errors.save');
            return;
        }

        user.value = { ...user.value, settings: data.settings };
        toast.add({ severity: 'success', summary: t('profile.avatarSaved'), life: 3000 });
    } catch {
        avatarError.value = t('errors.save');
    } finally {
        uploading.value = false;
    }
}

async function saveName() {
    savingName.value = true;
    nameErrors.value = {};

    try {
        const payload = await apiSend('/api/profile', 'PATCH', { name: name.value });
        user.value = payload.user;
        toast.add({ severity: 'success', summary: t('profile.nameSaved'), life: 3000 });
    } catch (exception) {
        nameErrors.value = exception instanceof ApiError ? exception.errors : {};
    } finally {
        savingName.value = false;
    }
}

async function savePassword() {
    savingPassword.value = true;
    passwordErrors.value = {};

    try {
        await apiSend('/api/profile/password', 'PUT', {
            current_password: currentPassword.value,
            password: password.value,
            password_confirmation: passwordConfirmation.value
        });
        currentPassword.value = '';
        password.value = '';
        passwordConfirmation.value = '';
        toast.add({ severity: 'success', summary: t('profile.passwordSaved'), life: 3000 });
    } catch (exception) {
        passwordErrors.value = exception instanceof ApiError ? exception.errors : {};
    } finally {
        savingPassword.value = false;
    }
}
</script>

<template>
    <div class="grid grid-cols-12 gap-4">
        <div class="col-span-12 lg:col-span-6">
            <div class="card h-full">
                <div class="font-semibold text-xl mb-6">{{ t('topbar.profile') }}</div>
                <div class="flex items-center gap-4 mb-6">
                    <img v-if="user?.settings?.avatar_url" :src="user.settings.avatar_url" alt="" class="w-16 h-16 rounded-full object-cover" />
                    <div v-else class="w-16 h-16 rounded-full bg-surface-200 dark:bg-surface-700 flex items-center justify-center">
                        <i class="pi pi-user text-2xl text-muted-color"></i>
                    </div>
                    <label class="cursor-pointer">
                        <input type="file" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden" :disabled="uploading" @change="onAvatar" />
                        <span class="p-button p-component">{{ t('profile.changeAvatar') }}</span>
                    </label>
                </div>
                <small v-if="avatarError" class="block mb-4 text-red-500">{{ avatarError }}</small>
                <form class="flex flex-col gap-4" @submit.prevent="saveName">
                    <div class="flex flex-col gap-2">
                        <label for="profile-name">{{ t('fields.name') }}</label>
                        <InputText id="profile-name" v-model="name" :invalid="!!nameErrors.name" autocomplete="name" required />
                        <small v-if="nameErrors.name" class="text-red-500">{{ nameErrors.name[0] }}</small>
                    </div>
                    <div>
                        <div class="text-muted-color mb-1">{{ t('fields.email') }}</div>
                        <div>{{ user?.email }}</div>
                    </div>
                    <div>
                        <div class="text-muted-color mb-1">{{ t('fields.role') }}</div>
                        <div>{{ (user?.roles ?? []).map(roleLabel).join(', ') }}</div>
                    </div>
                    <div>
                        <Button type="submit" :label="t('actions.save')" :loading="savingName" />
                    </div>
                </form>
            </div>
        </div>
        <div class="col-span-12 lg:col-span-6">
            <div class="card h-full">
                <div class="font-semibold text-xl mb-6">{{ t('profile.passwordTitle') }}</div>
                <form class="flex flex-col gap-4" @submit.prevent="savePassword">
                    <div class="flex flex-col gap-2">
                        <label for="current-password">{{ t('profile.currentPassword') }}</label>
                        <Password
                            inputId="current-password"
                            v-model="currentPassword"
                            :feedback="false"
                            toggleMask
                            fluid
                            :invalid="!!passwordErrors.current_password"
                            :inputProps="{ autocomplete: 'current-password' }"
                            required
                        />
                        <small v-if="passwordErrors.current_password" class="text-red-500">{{ passwordErrors.current_password[0] }}</small>
                    </div>
                    <div class="flex flex-col gap-2">
                        <label for="new-password">{{ t('profile.newPassword') }}</label>
                        <Password
                            inputId="new-password"
                            v-model="password"
                            :feedback="false"
                            toggleMask
                            fluid
                            :invalid="!!passwordErrors.password"
                            :inputProps="{ autocomplete: 'new-password' }"
                            required
                        />
                        <small v-if="passwordErrors.password" class="text-red-500">{{ passwordErrors.password[0] }}</small>
                    </div>
                    <div class="flex flex-col gap-2">
                        <label for="confirm-password">{{ t('profile.confirmPassword') }}</label>
                        <Password
                            inputId="confirm-password"
                            v-model="passwordConfirmation"
                            :feedback="false"
                            toggleMask
                            fluid
                            :invalid="!!passwordErrors.password_confirmation"
                            :inputProps="{ autocomplete: 'new-password' }"
                            required
                        />
                        <small v-if="passwordErrors.password_confirmation" class="text-red-500">{{ passwordErrors.password_confirmation[0] }}</small>
                    </div>
                    <div>
                        <Button type="submit" :label="t('actions.save')" :loading="savingPassword" />
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
