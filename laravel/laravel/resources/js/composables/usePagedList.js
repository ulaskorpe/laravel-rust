import { apiGet } from '@/http';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

/**
 * A server-paginated list for a DataTable.
 *
 * @param {() => string} path    API path of the collection
 * @param {() => object} params  extra query parameters (search, filters)
 * @param {number} perPage
 */
export function usePagedList(path, params = () => ({}), perPage = 15) {
    const { t } = useI18n();
    const rows = ref([]);
    const total = ref(0);
    const loading = ref(false);
    const error = ref('');
    const page = ref(1);
    const first = computed(() => (page.value - 1) * perPage);

    async function load() {
        loading.value = true;
        error.value = '';

        try {
            const payload = await apiGet(path(), { page: page.value, per_page: perPage, ...params() });
            rows.value = payload.data;
            total.value = payload.meta.total;
        } catch {
            error.value = t('errors.load');
        } finally {
            loading.value = false;
        }
    }

    function apply() {
        page.value = 1;

        return load();
    }

    function onPage(event) {
        page.value = event.page + 1;

        return load();
    }

    return { rows, total, loading, error, page, first, perPage, load, apply, onPage };
}
