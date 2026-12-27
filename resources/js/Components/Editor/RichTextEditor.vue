<script setup lang="ts">
import AppButton from '@/Components/UI/AppButton.vue';
import AppModal from '@/Components/UI/AppModal.vue';
import Link from '@tiptap/extension-link';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import {
    Bold,
    Heading2,
    Heading3,
    Italic,
    Link2,
    List,
    ListOrdered,
    Minus,
    Quote,
    Redo2,
    Strikethrough,
    Undo2,
    Unlink,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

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
    minHeightClass: 'min-h-[220px]',
});

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

function isAllowedHttpUrl(value: string): boolean {
    try {
        const parsed = new URL(value);
        return parsed.protocol === 'http:' || parsed.protocol === 'https:';
    } catch {
        return false;
    }
}

const linkModalOpen = ref(false);
const linkUrl = ref('');
const linkError = ref('');

function buildEditorAttributes(): Record<string, string> {
    const attrs: Record<string, string> = {
        class: `cc-prose cc-editor-content focus:outline-none px-4 py-3 ${props.minHeightClass}`,
        role: 'textbox',
        'aria-multiline': 'true',
        'aria-label': props.ariaLabel,
    };

    if (props.id) {
        attrs.id = props.id;
    }
    if (props.ariaDescribedby) {
        attrs['aria-describedby'] = props.ariaDescribedby;
    }
    if (props.ariaInvalid) {
        attrs['aria-invalid'] = 'true';
    }
    if (props.placeholder) {
        attrs['data-placeholder'] = props.placeholder;
    }

    return attrs;
}

const editor = useEditor({
    content: props.modelValue,
    extensions: [
        StarterKit.configure({
            heading: {
                levels: [2, 3],
            },
        }),
        Link.configure({
            openOnClick: false,
            autolink: true,
            protocols: ['http', 'https'],
            defaultProtocol: 'https',
            HTMLAttributes: {
                rel: 'noopener noreferrer',
                target: '_blank',
            },
            isAllowedUri: (url) => isAllowedHttpUrl(url),
        }),
    ],
    editorProps: {
        attributes: buildEditorAttributes(),
    },
    onUpdate({ editor: instance }) {
        emit('update:modelValue', instance.getHTML());
    },
});

watch(
    () => props.modelValue,
    (nextValue) => {
        const instance = editor.value;
        if (!instance) {
            return;
        }
        if (instance.getHTML() !== nextValue) {
            instance.commands.setContent(nextValue || '', false);
        }
    },
);

watch(
    () => [props.ariaInvalid, props.ariaDescribedby, props.ariaLabel, props.id] as const,
    () => {
        editor.value?.setOptions({
            editorProps: {
                attributes: buildEditorAttributes(),
            },
        });
    },
);

onBeforeUnmount(() => {
    editor.value?.destroy();
});

const hasActiveLink = computed(() => editor.value?.isActive('link') ?? false);

function openLinkModal(): void {
    const instance = editor.value;
    if (!instance) {
        return;
    }

    const previousUrl = instance.getAttributes('link').href;
    linkUrl.value = typeof previousUrl === 'string' ? previousUrl : '';
    linkError.value = '';
    linkModalOpen.value = true;
}

function closeLinkModal(): void {
    linkModalOpen.value = false;
    linkError.value = '';
}

function applyLink(): void {
    const instance = editor.value;
    if (!instance) {
        return;
    }

    const trimmed = linkUrl.value.trim();

    if (trimmed === '') {
        instance.chain().focus().extendMarkRange('link').unsetLink().run();
        closeLinkModal();
        return;
    }

    if (!isAllowedHttpUrl(trimmed)) {
        linkError.value = 'Introduce una URL válida que empiece por http:// o https://.';
        return;
    }

    instance
        .chain()
        .focus()
        .extendMarkRange('link')
        .setLink({
            href: trimmed,
            rel: 'noopener noreferrer',
            target: '_blank',
        })
        .run();

    closeLinkModal();
}

function removeLink(): void {
    editor.value?.chain().focus().extendMarkRange('link').unsetLink().run();
    closeLinkModal();
}

function buttonClasses(active: boolean): string {
    return active
        ? 'bg-[var(--cc-accent)] text-[var(--cc-accent-ink)] border-transparent'
        : 'bg-transparent text-[var(--cc-ink)] border-transparent hover:bg-[var(--cc-surface-muted)]';
}
</script>

<template>
    <div
        class="overflow-hidden rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] transition-colors focus-within:border-[var(--cc-accent)]"
        :class="props.ariaInvalid ? 'border-[var(--cc-danger)]' : 'border-[var(--cc-border)]'"
    >
        <div
            role="toolbar"
            aria-label="Formato de texto"
            class="flex flex-wrap items-center gap-1 border-b border-[var(--cc-border)] bg-[var(--cc-surface-muted)]/60 px-2 py-1.5"
        >
            <button
                type="button"
                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-[var(--cc-radius)] border transition-colors"
                :class="buttonClasses(editor?.isActive('heading', { level: 2 }) ?? false)"
                :aria-pressed="editor?.isActive('heading', { level: 2 }) ?? false"
                aria-label="Encabezado de nivel 2"
                title="Encabezado H2"
                @click="editor?.chain().focus().toggleHeading({ level: 2 }).run()"
            >
                <Heading2 class="h-4 w-4" aria-hidden="true" />
            </button>

            <button
                type="button"
                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-[var(--cc-radius)] border transition-colors"
                :class="buttonClasses(editor?.isActive('heading', { level: 3 }) ?? false)"
                :aria-pressed="editor?.isActive('heading', { level: 3 }) ?? false"
                aria-label="Encabezado de nivel 3"
                title="Encabezado H3"
                @click="editor?.chain().focus().toggleHeading({ level: 3 }).run()"
            >
                <Heading3 class="h-4 w-4" aria-hidden="true" />
            </button>

            <span class="mx-1 h-5 w-px bg-[var(--cc-border)]" aria-hidden="true" />

            <button
                type="button"
                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-[var(--cc-radius)] border transition-colors"
                :class="buttonClasses(editor?.isActive('bold') ?? false)"
                :aria-pressed="editor?.isActive('bold') ?? false"
                aria-label="Negrita"
                title="Negrita"
                @click="editor?.chain().focus().toggleBold().run()"
            >
                <Bold class="h-4 w-4" aria-hidden="true" />
            </button>

            <button
                type="button"
                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-[var(--cc-radius)] border transition-colors"
                :class="buttonClasses(editor?.isActive('italic') ?? false)"
                :aria-pressed="editor?.isActive('italic') ?? false"
                aria-label="Cursiva"
                title="Cursiva"
                @click="editor?.chain().focus().toggleItalic().run()"
            >
                <Italic class="h-4 w-4" aria-hidden="true" />
            </button>

            <button
                type="button"
                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-[var(--cc-radius)] border transition-colors"
                :class="buttonClasses(editor?.isActive('strike') ?? false)"
                :aria-pressed="editor?.isActive('strike') ?? false"
                aria-label="Tachado"
                title="Tachado"
                @click="editor?.chain().focus().toggleStrike().run()"
            >
                <Strikethrough class="h-4 w-4" aria-hidden="true" />
            </button>

            <span class="mx-1 h-5 w-px bg-[var(--cc-border)]" aria-hidden="true" />

            <button
                type="button"
                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-[var(--cc-radius)] border transition-colors"
                :class="buttonClasses(editor?.isActive('bulletList') ?? false)"
                :aria-pressed="editor?.isActive('bulletList') ?? false"
                aria-label="Lista con viñetas"
                title="Lista con viñetas"
                @click="editor?.chain().focus().toggleBulletList().run()"
            >
                <List class="h-4 w-4" aria-hidden="true" />
            </button>

            <button
                type="button"
                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-[var(--cc-radius)] border transition-colors"
                :class="buttonClasses(editor?.isActive('orderedList') ?? false)"
                :aria-pressed="editor?.isActive('orderedList') ?? false"
                aria-label="Lista numerada"
                title="Lista numerada"
                @click="editor?.chain().focus().toggleOrderedList().run()"
            >
                <ListOrdered class="h-4 w-4" aria-hidden="true" />
            </button>

            <button
                type="button"
                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-[var(--cc-radius)] border transition-colors"
                :class="buttonClasses(editor?.isActive('blockquote') ?? false)"
                :aria-pressed="editor?.isActive('blockquote') ?? false"
                aria-label="Cita"
                title="Cita"
                @click="editor?.chain().focus().toggleBlockquote().run()"
            >
                <Quote class="h-4 w-4" aria-hidden="true" />
            </button>

            <button
                type="button"
                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-[var(--cc-radius)] border border-transparent text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                aria-label="Línea horizontal"
                title="Línea horizontal"
                @click="editor?.chain().focus().setHorizontalRule().run()"
            >
                <Minus class="h-4 w-4" aria-hidden="true" />
            </button>

            <span class="mx-1 h-5 w-px bg-[var(--cc-border)]" aria-hidden="true" />

            <button
                type="button"
                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-[var(--cc-radius)] border transition-colors"
                :class="buttonClasses(hasActiveLink)"
                :aria-pressed="hasActiveLink"
                aria-label="Insertar o editar enlace"
                title="Enlace"
                @click="openLinkModal"
            >
                <Link2 class="h-4 w-4" aria-hidden="true" />
            </button>

            <span class="mx-1 h-5 w-px bg-[var(--cc-border)]" aria-hidden="true" />

            <button
                type="button"
                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-[var(--cc-radius)] border border-transparent text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)] disabled:cursor-not-allowed disabled:opacity-40"
                :disabled="!(editor?.can().chain().focus().undo().run() ?? false)"
                aria-label="Deshacer"
                title="Deshacer"
                @click="editor?.chain().focus().undo().run()"
            >
                <Undo2 class="h-4 w-4" aria-hidden="true" />
            </button>

            <button
                type="button"
                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-[var(--cc-radius)] border border-transparent text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)] disabled:cursor-not-allowed disabled:opacity-40"
                :disabled="!(editor?.can().chain().focus().redo().run() ?? false)"
                aria-label="Rehacer"
                title="Rehacer"
                @click="editor?.chain().focus().redo().run()"
            >
                <Redo2 class="h-4 w-4" aria-hidden="true" />
            </button>
        </div>

        <EditorContent :editor="editor" class="cc-editor-host" />
    </div>

    <AppModal
        :open="linkModalOpen"
        :title="hasActiveLink ? 'Editar enlace' : 'Insertar enlace'"
        max-width="sm"
        @close="closeLinkModal"
    >
        <form id="editor-link-form" class="space-y-4" novalidate @submit.prevent="applyLink">
            <div class="space-y-1.5">
                <label
                    for="editor-link-url"
                    class="block text-sm font-medium text-[var(--cc-ink)]"
                >
                    Dirección URL (http o https)
                </label>
                <input
                    id="editor-link-url"
                    v-model="linkUrl"
                    type="url"
                    name="url"
                    placeholder="https://ejemplo.es"
                    :aria-invalid="linkError ? 'true' : undefined"
                    :aria-describedby="linkError ? 'editor-link-error' : 'editor-link-hint'"
                    class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                    :class="linkError ? 'border-[var(--cc-danger)]' : 'border-[var(--cc-border)]'"
                />
                <p id="editor-link-hint" class="text-xs text-[var(--cc-muted)]">
                    Solo se permiten enlaces seguros con protocolo http:// o https://.
                </p>
                <p
                    v-if="linkError"
                    id="editor-link-error"
                    role="alert"
                    class="text-xs font-medium text-[var(--cc-danger)]"
                >
                    {{ linkError }}
                </p>
            </div>
        </form>

        <template #footer>
            <AppButton
                v-if="hasActiveLink"
                variant="ghost"
                class="mr-auto text-[var(--cc-danger)]"
                @click="removeLink"
            >
                <Unlink class="h-4 w-4" aria-hidden="true" />
                <span>Quitar enlace</span>
            </AppButton>
            <AppButton variant="secondary" @click="closeLinkModal">
                Cancelar
            </AppButton>
            <AppButton type="submit" form="editor-link-form">
                Guardar enlace
            </AppButton>
        </template>
    </AppModal>
</template>

<style scoped>
.cc-editor-host :deep(.ProseMirror) {
    color: var(--cc-ink);
    background-color: var(--cc-surface);
    outline: none;
}

.cc-editor-host :deep(.ProseMirror p.is-editor-empty:first-child::before) {
    content: attr(data-placeholder);
    float: left;
    height: 0;
    color: var(--cc-muted);
    pointer-events: none;
}

.cc-editor-host :deep(.ProseMirror h2) {
    margin-top: 1.25em;
    margin-bottom: 0.4em;
    font-family: var(--cc-font-display);
    font-size: 1.375rem;
    font-weight: 700;
    line-height: 1.25;
}

.cc-editor-host :deep(.ProseMirror h3) {
    margin-top: 1.1em;
    margin-bottom: 0.35em;
    font-family: var(--cc-font-display);
    font-size: 1.15rem;
    font-weight: 600;
    line-height: 1.3;
}

.cc-editor-host :deep(.ProseMirror ul),
.cc-editor-host :deep(.ProseMirror ol) {
    padding-left: 1.5rem;
    margin: 0.75em 0;
}

.cc-editor-host :deep(.ProseMirror ul) {
    list-style-type: disc;
}

.cc-editor-host :deep(.ProseMirror ol) {
    list-style-type: decimal;
}

.cc-editor-host :deep(.ProseMirror blockquote) {
    border-left: 3px solid var(--cc-accent);
    padding: 0.2rem 0 0.2rem 1rem;
    color: var(--cc-muted);
    font-style: italic;
}

.cc-editor-host :deep(.ProseMirror hr) {
    border: 0;
    border-top: 1px solid var(--cc-border);
    margin: 1.25em 0;
}

.cc-editor-host :deep(.ProseMirror a) {
    color: var(--cc-accent);
    text-decoration: underline;
    text-underline-offset: 3px;
}

.cc-editor-host :deep(.ProseMirror a:hover) {
    color: var(--cc-accent-hover);
}
</style>
