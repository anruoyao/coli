<script>
import { cloneVNode, computed, defineComponent, h, mergeProps, nextTick, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue';

export default defineComponent({
    inheritAttrs: false,
    props: {
        text: { type: String, required: true },
        disabled: Boolean
    },
    setup(props, { attrs, slots }) {
        const id = `ds-tooltip-${useId()}`;
        const trigger = ref(null);
        const bubble = ref(null);
        const hovered = ref(false);
        const focused = ref(false);
        const dismissed = ref(false);
        const visible = computed(() => !props.disabled && !dismissed.value && (hovered.value || focused.value));
        const position = ref({ left: '0px', top: '0px', visibility: 'hidden' });

        function updatePosition() {
            if (!visible.value || !trigger.value || !bubble.value) return;
            const target = trigger.value.getBoundingClientRect();
            const tooltip = bubble.value.getBoundingClientRect();
            const gap = 8;
            const left = Math.max(gap, Math.min(target.left + (target.width - tooltip.width) / 2, window.innerWidth - tooltip.width - gap));
            const above = target.top - tooltip.height - gap;
            const top = above >= gap ? above : Math.min(target.bottom + gap, window.innerHeight - tooltip.height - gap);
            position.value = { left: `${left}px`, top: `${Math.max(gap, top)}px`, visibility: 'visible' };
        }

        function dismiss(event) {
            if (event.key === 'Escape' && visible.value) dismissed.value = true;
        }

        watch(visible, async value => {
            if (value) {
                await nextTick();
                updatePosition();
            }
        });
        watch([hovered, focused], ([hasHover, hasFocus]) => {
            if (!hasHover && !hasFocus) dismissed.value = false;
        });
        onMounted(() => {
            window.addEventListener('resize', updatePosition);
            window.addEventListener('scroll', updatePosition, true);
            document.addEventListener('keydown', dismiss);
        });
        onBeforeUnmount(() => {
            window.removeEventListener('resize', updatePosition);
            window.removeEventListener('scroll', updatePosition, true);
            document.removeEventListener('keydown', dismiss);
        });

        // Attach the description to the slotted control so it keeps one tab stop.
        return () => {
            const child = slots.default?.()[0];
            if (!child) return null;
            const describedBy = [child.props?.['aria-describedby'], attrs['aria-describedby'], visible.value && id].filter(Boolean).join(' ') || undefined;
            const control = cloneVNode(child, mergeProps(attrs, {
                ref: element => { trigger.value = element?.$el || element; },
                class: 'ds-tooltip-trigger',
                tabindex: child.props?.tabindex ?? (props.disabled ? undefined : 0),
                'aria-describedby': describedBy,
                onFocusin: () => { focused.value = true; },
                onFocusout: event => { focused.value = event.currentTarget.contains(event.relatedTarget); }
            }), true);
            const content = visible.value ? h('span', {
                id,
                ref: bubble,
                role: 'tooltip',
                class: 'ds-tooltip-content',
                style: position.value
            }, props.text) : null;
            return h('span', {
                class: 'ds-tooltip',
                onMouseenter: () => { hovered.value = true; },
                onMouseleave: () => { hovered.value = false; }
            }, [control, content]);
        };
    }
});
</script>
