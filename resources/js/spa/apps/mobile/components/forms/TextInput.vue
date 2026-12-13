<template>
    <div class="block">
        <label v-if="hasLabel" :for="fieldId" class="mb-1 font-medium block text-lab-pr2 text-par-m px-1">
            {{ labelText }}
            
            <span v-if="labelTextBrackets.length" class="text-lab-sc">
                ({{ labelTextBrackets }})
            </span>
        </label>

        <div v-if="asText" class="block">
            <textarea
                :id="fieldId" :aria-invalid="hasErrors" :aria-describedby="hasErrors ? `${fieldId}-errors` : undefined"
                v-on:input="updateModelValue"
                v-bind:value="modelValue"
                class="block w-full bg-input-pr rounded-xl border min-h-24 outline-hidden font-normal text-par-m text-lab-pr px-3 py-4"
                v-bind:classes="classes"
                v-bind:class="[hasErrors ? 'bg-transparent border-red-900' : 'bg-edge-pr border-transparent']"
                v-bind:placeholder="placeholder"
            v-bind:name="name"></textarea>
        </div>
        <div v-else class="block relative">
            <input
                :id="fieldId" :aria-invalid="hasErrors" :aria-describedby="hasErrors ? `${fieldId}-errors` : undefined"
                v-on:input="updateModelValue"
                v-bind:value="modelValue"
                class="block w-full min-h-11 border rounded-xl outline-hidden text-par-m font-normal text-lab-pr px-4 py-2.5 pr-14"
                v-bind:classes="classes"
                v-bind:class="[hasErrors ? 'bg-transparent border-red-900' : 'bg-input-pr border-transparent']"
                v-bind:placeholder="placeholder"
                v-bind:name="name"
            v-bind:type="inputType">

            <button v-if="isPassword" type="button" class="absolute right-1 top-0 bottom-0 my-auto size-11 grid place-items-center cursor-pointer"
                :aria-label="$t(inputType === 'password' ? 'labels.show_password' : 'labels.hide_password')" :aria-controls="fieldId" @click="switchPasswordType">
                <SvgIcon :name="inputType === 'password' ? 'eye' : 'eye-off'" type="solid" classes="size-icon-normal text-lab-sc" />
            </button>
        </div>
        <div v-if="hasErrors" :id="`${fieldId}-errors`" role="alert" class="mt-1 text-par-s text-red-900">
            <p v-for="error in inputErrors" :key="error">{{ error }}</p>
        </div>
        <div v-if="hasFeedback" class="flex gap-4 overflow-hidden px-1 mt-1">
            <span v-if="$slots.feedbackInfo" class="text-par-s text-lab-tr break-words flex-1 break-all">
                <slot name="feedbackInfo"></slot>
            </span>
            <span v-if="textLength && modelValue.length > textLength" class="ml-auto text-par-s text-red-900 shrink-0">
                {{ textLength - modelValue.length }}
           </span>
        </div>
    </div>
</template>

<script>
    import { defineComponent, ref, computed, useId } from 'vue';

    export default defineComponent({
        props: {
            asText: {
                type: Boolean,
                default: false
            },
            textLength: {
                type: [Number, String],
                default: ''
            },
            hasLabel: {
                type: Boolean,
                default: true
            },
            hasFeedback: {
                type: Boolean,
                default: true
            },
            labelText: {
                type: String,
                default: ''
            },
            labelTextBrackets: {
                type: String,
                default: ''
            },
            inputType: {
                type: String,
                default: 'text'
            },
            inputErrors: {
                type: Array,
                default: []
            },
            isPassword: {
                type: Boolean,
                default: false
            },
            placeholder: {
                type: String,
                default: ''
            },
            classes: {
                type: String,
                default: ''
            },
            name: {
                type: String,
                default: ''
            },
            modelValue: {
                type: String,
                default: ''
            }
        },
        emits: [
            'update:modelValue'
        ],
        setup: function(props, context) {
            const inputType = ref(props.isPassword ? 'password' : props.inputType);
            const inputErrors = computed(() => {
                return props.inputErrors ?? [];
            });

            return {
                fieldId: useId(),
                modelValue: computed(() => {
                    return props.modelValue ?? '';
                }),
                inputType: inputType,
                inputErrors: inputErrors,
                switchPasswordType: () => {
                    inputType.value = ((inputType.value == 'password') ? 'text' : 'password');
                },
                updateModelValue: (event) => {
                    context.emit('update:modelValue', event.target.value);
                },
                hasErrors: computed(() => {
                    return inputErrors.value.length > 0;
                })
            }
        }
    });
</script>
