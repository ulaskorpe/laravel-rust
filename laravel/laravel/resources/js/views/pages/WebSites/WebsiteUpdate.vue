<script setup>
import { isStaff, isSuperAdmin, useAuth } from '@/auth';
import ImageField from '@/components/ImageField.vue';
import LocationPicker from '@/components/LocationPicker.vue';
import { api, apiGet, apiSend } from '@/http';
import { useToast } from 'primevue/usetoast';
import { computed, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRoute } from 'vue-router';

const props = defineProps({
    id: { type: [String, Number], required: true }
});

const platforms = ['facebook', 'twitter', 'instagram', 'linkedin', 'youtube', 'pinterest', 'tiktok', 'snapchat', 'whatsapp', 'telegram', 'spotify', 'apple_music'];

const route = useRoute();
const { user } = useAuth();
const { t } = useI18n();
const toast = useToast();
const staff = computed(() => isStaff(user.value));
const superAdmin = computed(() => isSuperAdmin(user.value));
const statuses = ['online', 'under_construction', 'maintenance_phase', 'suspended'];

const record = ref(null);
const companyUsers = ref([]);
const companyAdmins = ref([]);
const loading = ref(true);
const missing = ref(false);
const error = ref('');
const tab = ref(route.query.tab === 'status' ? 'status' : 'info');
const suspendOnOpen = ref(route.query.suspend === '1');
const saving = ref(false);
const fieldErrors = ref({});
const purposes = ['logo', 'status_bg'];
const pending = ref({ logo: null, status_bg: null });
const form = ref(emptyForm());

const selectedLanguages = computed(() => form.value.languages);
const hasCoordinates = computed(() => form.value.contact_information.latitude !== null && form.value.contact_information.longitude !== null);
const statusLocked = computed(() => form.value.status === 'suspended' && !superAdmin.value);
const statusOptions = computed(() => statuses
    .filter((value) => value !== 'suspended' || superAdmin.value || form.value.status === 'suspended')
    .map((value) => ({ value, label: t(`websites.statuses.${value}`) })));

function emptySuspended() {
    return {
        title: { TR: '', EN: '' },
        text: { TR: '', EN: '' }
    };
}

function coordinates(contact) {
    const latitude = contact?.latitude;
    const longitude = contact?.longitude;

    if (latitude !== null && latitude !== undefined && latitude !== '' && longitude !== null && longitude !== undefined && longitude !== '') {
        return { latitude: Number(latitude), longitude: Number(longitude) };
    }

    const match = String(contact?.geocode ?? '').match(/(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)/);

    if (!match) {
        return { latitude: null, longitude: null };
    }

    return { latitude: Number(match[1]), longitude: Number(match[2]) };
}

function emptySocial() {
    return Object.fromEntries(platforms.map((platform) => [platform, { url: '', active: false }]));
}

function emptyForm() {
    return {
        domain: '',
        status: 'online',
        languages: ['TR', 'EN'],
        allowed_users: [],
        contact_information: { phone: '', email: '', address: '', latitude: null, longitude: null },
        social_media_links: emptySocial(),
        seo_information: {
            TR: { title: '', keywords: '', description: '' },
            EN: { title: '', keywords: '', description: '' }
        },
        suspended_data: emptySuspended(),
        site_settings: { allow_comments: true, thumbs: [] }
    };
}

function fill(data) {
    const social = emptySocial();

    platforms.forEach((platform) => {
        const saved = data.social_media_links?.[platform];

        if (saved) {
            social[platform] = { url: saved.url ?? '', active: Boolean(saved.active) };
        }
    });

    const location = coordinates(data.contact_information);

    record.value = data;
    form.value = {
        domain: data.domain ?? '',
        status: data.status ?? 'online',
        languages: data.languages?.length ? [...data.languages] : ['TR', 'EN'],
        allowed_users: [...(data.allowed_users ?? [])],
        contact_information: {
            phone: data.contact_information?.phone ?? '',
            email: data.contact_information?.email ?? '',
            address: data.contact_information?.address ?? '',
            latitude: location.latitude,
            longitude: location.longitude
        },
        social_media_links: social,
        seo_information: {
            TR: {
                title: data.seo_information?.TR?.title ?? '',
                keywords: data.seo_information?.TR?.keywords ?? '',
                description: data.seo_information?.TR?.description ?? ''
            },
            EN: {
                title: data.seo_information?.EN?.title ?? '',
                keywords: data.seo_information?.EN?.keywords ?? '',
                description: data.seo_information?.EN?.description ?? ''
            }
        },
        suspended_data: {
            title: {
                TR: data.suspended_data?.title?.TR ?? '',
                EN: data.suspended_data?.title?.EN ?? ''
            },
            text: {
                TR: data.suspended_data?.text?.TR ?? '',
                EN: data.suspended_data?.text?.EN ?? ''
            }
        },
        site_settings: {
            allow_comments: data.site_settings?.allow_comments !== false,
            thumbs: (data.site_settings?.thumbs ?? []).map((thumb) => ({
                name: thumb.name ?? '',
                width: thumb.width ?? 200,
                height: thumb.height ?? 200,
                locked: true
            }))
        }
    };

    if (suspendOnOpen.value && superAdmin.value) {
        form.value.status = 'suspended';
        suspendOnOpen.value = false;
    }
}

async function load() {
    loading.value = true;
    missing.value = false;
    error.value = '';

    try {
        const payload = await apiGet(`/api/websites/${props.id}`);
        fill(payload.data);
        await loadCompanyUsers();
    } catch {
        record.value = null;
        missing.value = true;
    } finally {
        loading.value = false;
    }
}

async function loadCompanyUsers() {
    if (!staff.value || !record.value?.company?.id) {
        companyUsers.value = [];
        companyAdmins.value = [];

        return;
    }

    const companyId = record.value.company.id;
    const [users, admins] = await Promise.all([
        apiGet(`/api/companies/${companyId}/users`, { role: 'user', per_page: 100 }),
        apiGet(`/api/companies/${companyId}/users`, { role: 'admin', per_page: 100 })
    ]);
    companyUsers.value = users.data;
    companyAdmins.value = admins.data;
    const ids = new Set(companyUsers.value.map((account) => account.id));
    form.value.allowed_users = form.value.allowed_users.filter((id) => ids.has(id));
}

function toggleLanguage(language, checked) {
    const current = new Set(form.value.languages);

    if (checked) {
        current.add(language);
    } else {
        current.delete(language);
    }

    form.value.languages = [...current];
}

function addThumb() {
    form.value.site_settings.thumbs.push({ name: '', width: 400, height: 300, locked: false });
}

function removeThumb(index) {
    form.value.site_settings.thumbs.splice(index, 1);
}

async function uploadPending() {
    for (const purpose of purposes) {
        const file = pending.value[purpose];

        if (!file) {
            continue;
        }

        const body = new FormData();
        body.append('file', file);
        body.append('purpose', purpose);
        const response = await api(`/api/websites/${props.id}/media`, { method: 'POST', body });
        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            const first = Object.values(data.errors ?? {}).flat()[0];
            throw Object.assign(new Error(first || data.message || t('errors.save')), { errors: data.errors ?? {} });
        }

        if (data.website) {
            record.value = data.website;
        }

        pending.value[purpose] = null;
    }
}

async function save() {
    saving.value = true;
    fieldErrors.value = {};
    error.value = '';

    const payload = {
        status: form.value.status,
        languages: form.value.languages,
        contact_information: form.value.contact_information,
        social_media_links: form.value.social_media_links,
        seo_information: form.value.seo_information,
        suspended_data: form.value.suspended_data,
        site_settings: {
            allow_comments: Boolean(form.value.site_settings.allow_comments)
        }
    };

    if (staff.value) {
        payload.allowed_users = form.value.allowed_users;
        payload.site_settings.thumbs = form.value.site_settings.thumbs.map((thumb) => ({
            name: String(thumb.name ?? '').trim().toLowerCase(),
            width: Number(thumb.width),
            height: Number(thumb.height)
        }));
    }

    try {
        await uploadPending();
        const response = await apiSend(`/api/websites/${props.id}`, 'PUT', payload);
        fill(response.data);
        toast.add({ severity: 'success', summary: t('websites.saved'), life: 3000 });
    } catch (exception) {
        fieldErrors.value = exception.errors ?? {};
        error.value = exception.message || t('errors.save');
    } finally {
        saving.value = false;
    }
}

function platformLabel(platform) {
    return platform.replace('_', ' ');
}

watch(() => props.id, load);
onMounted(load);
</script>

<template>
    <div class="card">
        <div class="flex items-center gap-3 mb-4">
            <router-link :to="{ name: 'websites.index' }">
                <Button icon="pi pi-arrow-left" text rounded as="span" :aria-label="t('actions.back')" />
            </router-link>
            <div class="font-semibold text-xl">{{ record?.domain ?? t('websites.edit') }}</div>
        </div>

        <p v-if="missing" class="text-red-500">{{ t('errors.notFound') }}</p>
        <p v-else-if="loading && !record" class="text-muted-color">…</p>
        <form v-else-if="record" class="flex flex-col gap-4" @submit.prevent="save">
            <p v-if="error" class="text-red-500">{{ error }}</p>
            <Tabs v-model:value="tab">
                <TabList>
                    <Tab value="info">{{ t('websites.tabInfo') }}</Tab>
                    <Tab value="settings">{{ t('websites.tabSettings') }}</Tab>
                    <Tab value="contact">{{ t('websites.tabContact') }}</Tab>
                    <Tab value="social">{{ t('websites.tabSocial') }}</Tab>
                    <Tab value="seo">{{ t('websites.tabSeo') }}</Tab>
                    <Tab value="status">{{ t('websites.tabStatus') }}</Tab>
                </TabList>
                <TabPanels>
                    <TabPanel value="info">
                        <div class="flex flex-col gap-4 max-w-3xl">
                            <div class="flex flex-col gap-2">
                                <label>{{ t('fields.company') }}</label>
                                <InputText :modelValue="record.company?.name ?? ''" disabled />
                                <small class="text-muted-color">{{ t('websites.companyLocked') }}</small>
                            </div>
                            <div class="flex flex-col gap-2">
                                <label for="website-domain">{{ t('fields.domain') }}</label>
                                <InputText id="website-domain" :modelValue="form.domain" disabled />
                                <small class="text-muted-color">{{ t('websites.domainLocked') }}</small>
                            </div>
                            <div class="flex flex-col gap-2">
                                <label for="website-logo">{{ t('websites.logo') }}</label>
                                <ImageField input-id="website-logo" v-model="pending.logo" :existing-url="record.site_logo_url || ''" />
                                <small class="text-muted-color">{{ t('websites.logoHint') }}</small>
                            </div>
                            <div class="flex flex-col gap-2">
                                <span class="font-medium">{{ t('websites.languages') }}</span>
                                <div class="flex gap-4">
                                    <div class="flex items-center gap-2">
                                        <Checkbox inputId="lang-tr" :modelValue="form.languages.includes('TR')" binary @update:modelValue="toggleLanguage('TR', $event)" />
                                        <label for="lang-tr">TR</label>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <Checkbox inputId="lang-en" :modelValue="form.languages.includes('EN')" binary @update:modelValue="toggleLanguage('EN', $event)" />
                                        <label for="lang-en">EN</label>
                                    </div>
                                </div>
                                <small class="text-muted-color">{{ t('websites.languagesHint') }}</small>
                                <small v-if="fieldErrors.languages" class="text-red-500">{{ fieldErrors.languages[0] }}</small>
                            </div>
                            <div v-if="staff && companyAdmins.length" class="flex flex-col gap-2">
                                <span class="font-medium">{{ t('websites.companyAdmins') }}</span>
                                <div class="flex flex-wrap gap-2">
                                    <Tag v-for="account in companyAdmins" :key="account.id" :value="account.name" />
                                </div>
                                <small class="text-muted-color">{{ t('websites.companyAdminsHint') }}</small>
                            </div>
                            <div v-if="staff" class="flex flex-col gap-2">
                                <label for="website-users">{{ t('websites.allowedUsers') }}</label>
                                <MultiSelect id="website-users" v-model="form.allowed_users" :options="companyUsers" optionLabel="name" optionValue="id" filter display="chip" class="w-full" :placeholder="t('websites.allowedUsers')" />
                                <small class="text-muted-color">{{ t('websites.allowedUsersHint') }}</small>
                                <small v-if="fieldErrors.allowed_users" class="text-red-500">{{ fieldErrors.allowed_users[0] }}</small>
                            </div>
                        </div>
                    </TabPanel>
                    <TabPanel value="settings">
                        <div class="flex flex-col gap-4 max-w-xl">
                            <div class="flex items-center gap-3">
                                <ToggleSwitch inputId="allow-comments" v-model="form.site_settings.allow_comments" />
                                <label for="allow-comments">{{ t('websites.allowComments') }}</label>
                            </div>
                            <div v-if="staff" class="flex flex-col gap-3">
                                <div class="font-medium">{{ t('websites.thumbs') }}</div>
                                <small class="text-muted-color">{{ t('websites.thumbsHint') }}</small>
                                <div v-for="(thumb, index) in form.site_settings.thumbs" :key="index" class="flex items-center gap-2">
                                    <InputText v-model="thumb.name" :placeholder="t('websites.thumbName')" class="flex-1" :disabled="thumb.locked" />
                                    <InputText v-model="thumb.width" type="number" min="1" max="4000" class="w-24" />
                                    <InputText v-model="thumb.height" type="number" min="1" max="4000" class="w-24" />
                                    <Button icon="pi pi-times" text rounded type="button" @click="removeThumb(index)" />
                                </div>
                                <div>
                                    <Button type="button" :label="t('websites.addThumb')" severity="secondary" @click="addThumb" />
                                </div>
                                <small v-if="fieldErrors['site_settings.thumbs.0.name']" class="text-red-500">{{ fieldErrors['site_settings.thumbs.0.name'][0] }}</small>
                            </div>
                        </div>
                    </TabPanel>
                    <TabPanel value="contact">
                        <div class="flex flex-col gap-4">
                            <div class="flex max-w-xl flex-col gap-4">
                                <div class="flex flex-col gap-2">
                                    <label for="contact-phone">{{ t('websites.phone') }}</label>
                                    <InputText id="contact-phone" v-model="form.contact_information.phone" />
                                </div>
                                <div class="flex flex-col gap-2">
                                    <label for="contact-email">{{ t('fields.email') }}</label>
                                    <InputText id="contact-email" v-model="form.contact_information.email" type="email" :invalid="Boolean(fieldErrors['contact_information.email'])" />
                                    <small v-if="fieldErrors['contact_information.email']" class="text-red-500">{{ fieldErrors['contact_information.email'][0] }}</small>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <label for="contact-address">{{ t('websites.address') }}</label>
                                    <InputText id="contact-address" v-model="form.contact_information.address" />
                                </div>
                            </div>
                            <div class="flex max-w-5xl flex-col gap-2">
                                <label>{{ t('websites.location') }}</label>
                                <LocationPicker v-if="tab === 'contact'" v-model:latitude="form.contact_information.latitude" v-model:longitude="form.contact_information.longitude" />
                                <p v-if="hasCoordinates" class="text-muted-color">{{ form.contact_information.latitude }}, {{ form.contact_information.longitude }}</p>
                                <small class="text-muted-color">{{ t('websites.locationHint') }}</small>
                            </div>
                        </div>
                    </TabPanel>
                    <TabPanel value="social">
                        <div class="flex flex-col gap-4 max-w-xl">
                            <div v-for="platform in platforms" :key="platform" class="flex flex-col gap-2">
                                <label :for="`social-${platform}`" class="capitalize">{{ platformLabel(platform) }}</label>
                                <div class="flex items-center gap-3">
                                    <InputText :id="`social-${platform}`" v-model="form.social_media_links[platform].url" class="flex-1" />
                                    <div class="flex items-center gap-2">
                                        <Checkbox :inputId="`social-${platform}-active`" v-model="form.social_media_links[platform].active" binary />
                                        <label :for="`social-${platform}-active`">{{ t('websites.active') }}</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </TabPanel>
                    <TabPanel value="seo">
                        <div class="flex flex-col gap-6 max-w-xl">
                            <div v-for="language in selectedLanguages" :key="language" class="flex flex-col gap-3">
                                <div class="font-medium">{{ language }}</div>
                                <div class="flex flex-col gap-2">
                                    <label :for="`seo-title-${language}`">{{ t('websites.seoTitle') }}</label>
                                    <InputText :id="`seo-title-${language}`" v-model="form.seo_information[language].title" />
                                </div>
                                <div class="flex flex-col gap-2">
                                    <label :for="`seo-keywords-${language}`">{{ t('websites.keywords') }}</label>
                                    <InputText :id="`seo-keywords-${language}`" v-model="form.seo_information[language].keywords" />
                                </div>
                                <div class="flex flex-col gap-2">
                                    <label :for="`seo-description-${language}`">{{ t('websites.description') }}</label>
                                    <Textarea :id="`seo-description-${language}`" v-model="form.seo_information[language].description" rows="4" autoResize />
                                </div>
                            </div>
                        </div>
                    </TabPanel>
                    <TabPanel value="status">
                        <div class="flex flex-col gap-4 max-w-xl">
                            <div class="flex flex-col gap-2">
                                <label for="website-status">{{ t('websites.tabStatus') }}</label>
                                <Select id="website-status" v-model="form.status" :options="statusOptions" optionLabel="label" optionValue="value" :disabled="statusLocked" />
                                <small v-if="statusLocked" class="text-muted-color">{{ t('websites.statusLocked') }}</small>
                                <small v-if="fieldErrors.status" class="text-red-500">{{ fieldErrors.status[0] }}</small>
                            </div>
                            <template v-if="form.status !== 'online'">
                                <div v-for="language in ['TR', 'EN']" :key="`title-${language}`" class="flex flex-col gap-2">
                                    <label :for="`status-title-${language}`">{{ t('websites.seoTitle') }} ({{ language }})</label>
                                    <InputText :id="`status-title-${language}`" v-model="form.suspended_data.title[language]" />
                                </div>
                                <div v-for="language in ['TR', 'EN']" :key="`text-${language}`" class="flex flex-col gap-2">
                                    <label :for="`status-text-${language}`">{{ t('websites.text') }} ({{ language }})</label>
                                    <Textarea :id="`status-text-${language}`" v-model="form.suspended_data.text[language]" rows="3" autoResize />
                                </div>
                                <div class="flex flex-col gap-2">
                                    <label for="status-bg">{{ t('websites.statusBg') }}</label>
                                    <ImageField input-id="status-bg" v-model="pending.status_bg" :existing-url="record.status_bg_url || ''" />
                                </div>
                            </template>
                        </div>
                    </TabPanel>
                </TabPanels>
            </Tabs>
            <div class="flex justify-end">
                <Button type="submit" :label="t('actions.save')" :loading="saving" />
            </div>
        </form>
    </div>
</template>
