<script setup lang="ts">
import { useTheme } from '@/composables/useTheme';
import { useLocale } from 'locale-flow/vue';
import { HTMLParser } from '@awesomeeditor/import-export';
import {
    createEditorDocument,
    createParagraphNode,
    createTextNode,
    type EditorDocument,
} from '@awesomeeditor/schema';
import { AwesomeEditor } from '@awesomeeditor/ui-vue';
import { computed, shallowRef, watch } from 'vue';

export interface RichTextEditorProps {
    modelValue: string;
    id?: string;
    ariaLabel?: string;
    ariaDescribedby?: string;
    ariaInvalid?: boolean;
    placeholder?: string;
    minHeightClass?: string;
}

const props = withDefaults(defineProps<RichTextEditorProps>(), {
    id: undefined,
    ariaLabel: 'Descripción detallada',
    ariaDescribedby: undefined,
    ariaInvalid: false,
    placeholder: '',
    minHeightClass: 'min-h-[260px]',
});

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const { resolvedScheme } = useTheme();
const { locale } = useLocale();
const editorLocale = computed(() => (locale.value === 'es' ? 'es' : 'en'));
const htmlParser = new HTMLParser();

// Toolbar tailored to the tags permitted by SymfonyHtmlSanitizer on the server.
const municipalToolbar = [
    'undo',
    'redo',
    'bold',
    'italic',
    'underline',
    'strikethrough',
    'bullet_list',
    'ordered_list',
    'blockquote',
    'horizontal_rule',
    'link',
    'remove_format',
];

function createEmptyDocument(): EditorDocument {
    return createEditorDocument([createParagraphNode([createTextNode('')])]);
}

function parseHtmlSafely(html: string): EditorDocument {
    const trimmed = html.trim();
    if (trimmed === '' || typeof window === 'undefined') {
        return createEmptyDocument();
    }

    return htmlParser.parse(trimmed);
}

const doc = shallowRef<EditorDocument>(parseHtmlSafely(props.modelValue));
let lastEmittedHtml = props.modelValue;

watch(
    () => props.modelValue,
    (nextValue) => {
        if (nextValue === lastEmittedHtml) {
            return;
        }
        lastEmittedHtml = nextValue;
        doc.value = parseHtmlSafely(nextValue);
    },
);

function handleHtmlUpdate(html: string): void {
    lastEmittedHtml = html;
    emit('update:modelValue', html);
}
</script>

<template>
    <div
        class="cc-awesome-editor-wrap overflow-hidden rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] transition-colors focus-within:border-[var(--cc-accent)]"
        :class="[
            props.ariaInvalid ? 'border-[var(--cc-danger)]' : 'border-[var(--cc-border)]',
            props.minHeightClass,
        ]"
    >
        <AwesomeEditor
            :id="props.id"
            v-model="doc"
            :theme="resolvedScheme"
            :locale="editorLocale"
            :aria-label="props.ariaLabel"
            :aria-describedby="props.ariaDescribedby"
            :aria-invalid="props.ariaInvalid ? 'true' : undefined"
            :placeholder="props.placeholder"
            :toolbar="municipalToolbar"
            @update:html="handleHtmlUpdate"
        />
    </div>
</template>

<style scoped>
.cc-awesome-editor-wrap :deep(.ae-root),
.cc-awesome-editor-wrap :deep(.awesome-editor) {
    border: 0;
    border-radius: 0;
    font-family: var(--cc-font-sans);
}
</style>
