<script setup>
import { reactive, watch } from 'vue';
import { ConnectionFields, ConnectionList, ConnectionRules, ConnectionSummary } from '@statamic/cms';
import { Alert, Combobox, Description, Field } from '@statamic/cms/ui';

const props = defineProps({
    form: Object,
    modelValue: Array,
    errors: Object,
    defaults: Object,
    blueprint: Object,
    meta: Object,
    lists: Array,
    options: Array,
    fieldsUrl: String,
    message: String,
});
defineEmits(['update:modelValue']);

// Key responses by list so a slow request can never replace another list's fields.
const fields = reactive({});
const failures = reactive({});

watch(() => props.modelValue.map(item => item.list), lists => {
    for (const list of lists) {
        if (list && fields[list] === undefined) loadFields(list);
    }
}, { immediate: true });

async function loadFields(list) {
    fields[list] = null;
    delete failures[list];
    try {
        const response = await fetch(props.fieldsUrl.replace('LIST_ID', encodeURIComponent(list)), {
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error();
        fields[list] = await response.json();
    } catch {
        failures[list] = 'De velden konden niet worden geladen. Vernieuw de pagina en controleer de lijst.';
    }
}

function choose(item, list) {
    if (item.list === list) return;
    item.mapping = {};
    item.list = list;
}

function mapField(item, key, handle) {
    if (handle) item.mapping[key] = handle;
    else delete item.mapping[key];
}
</script>

<template>
    <Alert v-if="message">{{ message }}</Alert>
    <Alert v-else-if="!lists.length">Er zijn geen lijsten beschikbaar in Laposta.</Alert>
    <ConnectionList
        v-else
        :model-value="modelValue"
        :defaults="defaults"
        :blueprint="blueprint"
        :meta="meta"
        :errors="errors"
        name="laposta-connection"
        add-label="Connectie toevoegen"
        delete-heading="Connectie verwijderen?"
        delete-description="Nieuwe inzendingen worden dan niet meer naar deze lijst gestuurd."
        @update:model-value="$emit('update:modelValue', $event)"
    >
        <template #header="{ item }">
            <div class="min-w-0 overflow-hidden">
                <ConnectionSummary :conditions="item.conditions"
                    :fallback="lists.find(list => list.value === item.list)?.label || 'Laposta'" />
            </div>
        </template>
        <template #default="{ item, errors }">
            <ConnectionRules v-model:conditions="item.conditions" always-label="Altijd aanmelden" if-label="Aanmelden als">
                <template #then>
                    <ConnectionFields bordered>
                        <div class="flex flex-col gap-6">
                            <Field label="Laposta-lijst" required :errors="errors.list"
                                instructions="Bij een andere lijst vervallen de veldkoppelingen.">
                                <Combobox :model-value="item.list" :options="lists" searchable
                                    placeholder="Kies een lijst" @update:model-value="choose(item, $event)" />
                            </Field>
                            <Alert v-if="failures[item.list]">{{ failures[item.list] }}</Alert>
                            <Description v-else-if="item.list && !fields[item.list]">Velden laden…</Description>
                            <template v-else-if="item.list">
                                <Field v-for="field in fields[item.list]" :key="item.list + field.key"
                                    :label="field.label" :required="field.required" :errors="errors['mapping.' + field.key]">
                                    <Combobox :model-value="item.mapping[field.key]" :options="options"
                                        searchable clearable placeholder="Kies een formulierveld"
                                        @update:model-value="mapField(item, field.key, $event)" />
                                </Field>
                                <Alert v-if="errors.mapping">{{ errors.mapping.join(' ') }}</Alert>
                            </template>
                        </div>
                    </ConnectionFields>
                </template>
            </ConnectionRules>
        </template>
    </ConnectionList>
</template>
