<template>
    <details class="rounded-xl border border-bord-pr bg-bg-pr p-4 text-par-s leading-normal text-lab-pr" @toggle="opened">
        <summary class="cursor-pointer font-medium">{{ $t('cosplay.advanced') }}</summary>
        <label class="mt-4 flex items-center gap-2">
            <input type="checkbox" :checked="!!modelValue" @change="toggleEnabled($event.target.checked)">
            {{ $t('cosplay.link_archive') }}
        </label>
        <div v-if="modelValue" class="mt-4 space-y-4">
            <div v-if="modelValue.character_id" class="flex items-center justify-between gap-3 rounded-xl bg-fill-qt p-3">
                <span>{{ selectedCharacter?.name || `#${modelValue.character_id}` }}</span>
                <button type="button" class="text-brand-900" @click="selectCharacter(null)">{{ $t('cosplay.change') }}</button>
            </div>
            <div v-else>
                <label class="block">
                    {{ $t('cosplay.character') }}
                    <input v-model="search" type="search" maxlength="255" :placeholder="$t('cosplay.choose_character')" class="mt-2 w-full rounded-xl border border-bord-pr bg-input-pr px-3 py-3 outline-hidden focus:border-brand-900">
                </label>
                <p v-if="searchLoading" class="mt-3 text-lab-sc" role="status">{{ $t('cosplay.loading') }}</p>
                <ul v-else-if="matches.length" class="mt-2 max-h-52 overflow-y-auto rounded-xl border border-bord-pr">
                    <li v-for="character in matches" :key="character.id">
                        <button type="button" class="w-full p-3 text-left hover:bg-fill-qt" @click="selectCharacter(character)">{{ character.name }}<span v-if="character.series" class="ml-2 text-lab-sc">{{ character.series.name }}</span></button>
                    </li>
                </ul>
                <p v-else-if="!searchError" class="mt-3 text-lab-sc">{{ $t('cosplay.empty') }}</p>
                <div v-if="searchError" role="alert" class="mt-3 text-red-900">
                    {{ $t('cosplay.error') }} <button type="button" class="text-brand-900" @click="searchCharacters">{{ $t('cosplay.retry') }}</button>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label>{{ $t('cosplay.costume') }}<input :value="modelValue.costume_version" maxlength="255" class="mt-2 w-full rounded-xl bg-input-pr px-3 py-3 outline-hidden" @input="update('costume_version', $event.target.value)"></label>
                <label>{{ $t('cosplay.date') }}<input type="date" :value="modelValue.shooting_date" class="mt-2 w-full min-w-0 rounded-xl bg-input-pr px-3 py-3 outline-hidden" @input="update('shooting_date', $event.target.value || null)"></label>
                <label class="sm:col-span-2">{{ $t('cosplay.location') }}<input :value="modelValue.location" maxlength="255" class="mt-2 w-full rounded-xl bg-input-pr px-3 py-3 outline-hidden" @input="update('location', $event.target.value)"></label>
            </div>
            <fieldset>
                <legend class="mb-3 font-medium">{{ $t('cosplay.credits') }}</legend>
                <div v-if="rolesError" role="alert" class="mb-3 text-red-900">{{ $t('cosplay.error') }} <button type="button" class="text-brand-900" @click="loadRoles">{{ $t('cosplay.retry') }}</button></div>
                <div v-for="(credit, index) in modelValue.credits" :key="index" class="mb-3 grid grid-cols-1 gap-2 rounded-xl border border-bord-pr p-3 sm:grid-cols-2">
                    <label>{{ $t('cosplay.credit_role') }}
                        <select :value="credit.role" class="mt-1 w-full rounded-lg bg-input-pr px-3 py-3" @change="updateCredit(index, 'role', $event.target.value)">
                            <option v-for="role in roles" :key="role.key" :value="role.key">{{ roleLabel(role) }}</option>
                        </select>
                    </label>
                    <label>{{ $t('cosplay.credit_name') }}<input :value="credit.name" maxlength="255" class="mt-1 w-full rounded-lg bg-input-pr px-3 py-3" @input="updateCredit(index, 'name', $event.target.value)"></label>
                    <button type="button" class="justify-self-end text-red-900 sm:col-span-2" @click="removeCredit(index)">{{ $t('cosplay.remove') }}</button>
                </div>
                <button type="button" :disabled="!roles.length || (modelValue.credits?.length || 0) >= 50" class="text-brand-900 disabled:opacity-50" @click="addCredit">{{ $t('cosplay.add_credit') }}</button>
            </fieldset>
        </div>
    </details>
</template>

<script setup>
import { ref, watch, onBeforeUnmount } from 'vue';
import { useI18n } from 'vue-i18n';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
const props = defineProps({ modelValue: { type: Object, default: undefined } });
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
    if (event.target.open && !roles.value.length) loadRoles();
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
    update('credits', props.modelValue.credits.map((credit, position) => position === index ? { ...credit, [key]: value } : credit));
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
