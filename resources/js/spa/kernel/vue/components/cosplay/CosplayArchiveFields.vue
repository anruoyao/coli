<template>
    <details class="night-cosplay-fields border border-bord-pr p-4 text-par-s leading-normal text-lab-pr" :open="!!modelValue || archiveErrors.length > 0" @toggle="opened">
        <summary class="cursor-pointer font-medium">{{ $t('pages.cosplay_archive') }}</summary>
        <label class="mt-4 flex items-center gap-2">
            <input type="checkbox" :checked="!!modelValue" @change="toggleEnabled($event.target.checked)">
            {{ $t('cosplay.link_archive') }}
        </label>
        <div v-if="modelValue" class="mt-4 space-y-4">
            <div v-if="modelValue.character_id" class="flex items-center justify-between gap-3 border-b border-bord-pr pb-3">
                <span>{{ selectedCharacter?.name || `#${modelValue.character_id}` }}</span>
                <DsButton size="sm" variant="ghost" @click="selectCharacter(null)">{{ $t('cosplay.change') }}</DsButton>
            </div>
            <div v-else>
                <DsInput v-model="search" type="search" maxlength="255" :label="$t('cosplay.character')" :placeholder="$t('cosplay.choose_character')" :error="fieldError('character_id')" />
                <p v-if="searchLoading" class="mt-3 ds-muted" role="status">{{ $t('cosplay.loading') }}</p>
                <ul v-else-if="matches.length" class="mt-2 max-h-52 overflow-y-auto border border-bord-pr">
                    <li v-for="character in matches" :key="character.id">
                        <button type="button" class="w-full p-3 text-left hover:bg-fill-qt" @click="selectCharacter(character)">{{ character.name }}<span v-if="character.series" class="ml-2 ds-muted">{{ character.series.name }}</span></button>
                    </li>
                </ul>
                <p v-else-if="!searchError" class="mt-3 ds-muted">{{ $t('cosplay.empty') }}</p>
                <div v-if="searchError" role="alert" class="mt-3 ds-field-error">{{ $t('cosplay.error') }} <DsButton size="sm" variant="ghost" @click="searchCharacters">{{ $t('cosplay.retry') }}</DsButton></div>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <DsInput :model-value="modelValue.costume_version || ''" maxlength="255" :label="$t('cosplay.costume')" :error="fieldError('costume_version')" @update:model-value="update('costume_version', $event)" />
                <DsInput type="date" :model-value="modelValue.shooting_date || ''" :label="$t('cosplay.date')" :error="fieldError('shooting_date')" @update:model-value="update('shooting_date', $event || null)" />
                <DsInput :model-value="modelValue.location || ''" maxlength="255" :label="$t('cosplay.location')" :error="fieldError('location')" @update:model-value="update('location', $event)" />
                <DsInput :model-value="modelValue.event_name || ''" maxlength="255" :label="$t('pages.event')" :error="fieldError('event_name')" @update:model-value="update('event_name', $event)" />
            </div>
            <fieldset>
                <legend class="mb-3 font-medium">{{ $t('cosplay.credits') }}</legend>
                <div v-if="rolesError" role="alert" class="mb-3 ds-field-error">{{ $t('cosplay.error') }} <DsButton size="sm" variant="ghost" @click="loadRoles">{{ $t('cosplay.retry') }}</DsButton></div>
                <div v-for="(credit, index) in modelValue.credits" :key="index" class="mb-3 grid grid-cols-1 gap-3 border-b border-bord-pr py-3 sm:grid-cols-2">
                    <DsSelect :model-value="credit.role" :label="$t('cosplay.credit_role')" :error="fieldError(`credits.${index}.role`)" :options="roles.map(role => ({ value: role.key, label: roleLabel(role) }))" @update:model-value="updateCredit(index, 'role', $event)" />
                    <DsInput :model-value="credit.name || ''" maxlength="255" :label="$t('cosplay.credit_name')" :error="fieldError(`credits.${index}.name`)" @update:model-value="updateCredit(index, 'name', $event)" />
                    <DsButton variant="danger" size="sm" class="justify-self-end sm:col-span-2" @click="removeCredit(index)">{{ $t('cosplay.remove') }}</DsButton>
                </div>
                <DsButton variant="secondary" :disabled="!roles.length || (modelValue.credits?.length || 0) >= 50" @click="addCredit">{{ $t('cosplay.add_credit') }}</DsButton>
            </fieldset>
        </div>
        <ul v-if="archiveErrors.length" class="mt-3 ds-field-error" role="alert"><li v-for="[key, messages] in archiveErrors" :key="key">{{ [].concat(messages)[0] }}</li></ul>
    </details>
</template>

<script setup>
import { computed, ref, watch, onBeforeUnmount } from 'vue';
import { DsButton, DsInput, DsSelect } from '../design/index.js';
import { useI18n } from 'vue-i18n';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
const props = defineProps({ modelValue: { type: Object, default: undefined }, errors: { type: Object, default: () => ({}) } });
const archiveErrors = computed(() => Object.entries(props.errors).filter(([key]) => key.startsWith('cosplay')));
function fieldError(key) {
    const error = props.errors[`cosplay.${key}`];
    return Array.isArray(error) ? error[0] : error || '';
}
const emit = defineEmits(['update:modelValue']);
const { t, te } = useI18n();
const selectedCharacter = ref(null);
const search = ref('');
const matches = ref([]);
const searchLoading = ref(false);
const searchError = ref(false);
const roles = ref([]);
const rolesError = ref(false);
let timer;
let searchGeneration = 0;
let disposed = false;

function opened(event) {
    if (event.target.open) {
        if (!roles.value.length) loadRoles();
        if (props.modelValue && !props.modelValue.character_id && !matches.value.length) searchCharacters();
    }
}
function toggleEnabled(enabled) {
    emit('update:modelValue', enabled ? { character_id: null, costume_version: '', shooting_date: null, location: '', credits: [] } : null);
    if (enabled) searchCharacters();
}
function update(key, value) {
    emit('update:modelValue', { ...props.modelValue, [key]: value });
}
function selectCharacter(character) {
    selectedCharacter.value = character;
    emit('update:modelValue', { ...props.modelValue, character_id: character?.id || null, series_id: character?.series_id || null });
    if (!character) searchCharacters();
}
async function searchCharacters() {
    const token = ++searchGeneration;
    searchLoading.value = true;
    searchError.value = false;
    try {
        const response = await colibriAPI().cosplay('characters').params({ q: search.value.trim(), per_page: 10 }).getFrom('');
        if (token === searchGeneration) matches.value = response.data.data;
    } catch {
        if (token === searchGeneration) searchError.value = true;
    } finally {
        if (token === searchGeneration) searchLoading.value = false;
    }
}
async function loadRoles() {
    rolesError.value = false;
    try {
        const response = await colibriAPI().cosplay('credit-roles').getFrom('');
        if (!disposed) roles.value = response.data.data;
    } catch {
        if (!disposed) rolesError.value = true;
    }
}
function roleLabel(role) {
    return te(`cosplay.${role.key}`) ? t(`cosplay.${role.key}`) : role.name;
}
function addCredit() {
    update('credits', [...(props.modelValue.credits || []), { role: roles.value[0].key, name: '' }]);
}
function updateCredit(index, key, value) {
    update('credits', props.modelValue.credits.map((credit, position) => {
        if (position !== index) return credit;
        const changed = { ...credit, [key]: value };
        if (key === 'name') delete changed.user_id;
        return changed;
    }));
}
function removeCredit(index) {
    update('credits', props.modelValue.credits.filter((credit, position) => position !== index));
}
watch(search, () => {
    clearTimeout(timer);
    searchGeneration++;
    timer = setTimeout(searchCharacters, 300);
});
onBeforeUnmount(() => {
    disposed = true;
    searchGeneration++;
    clearTimeout(timer);
});
</script>
