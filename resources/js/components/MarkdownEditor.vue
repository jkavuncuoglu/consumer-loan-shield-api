<template>
  <div class="markdown-editor-wrapper">
    <textarea ref="textareaRef" :value="modelValue" @input="handleInput"></textarea>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted, watch, nextTick } from 'vue'
import EasyMDE from 'easymde'
import 'easymde/dist/easymde.min.css'

interface Props {
  modelValue: string
  placeholder?: string
  toolbar?: any[]
  spellChecker?: boolean
  status?: boolean
}

interface Emits {
  (e: 'update:modelValue', value: string): void
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: 'Write your content in Markdown...',
  spellChecker: false,
  status: false,
  toolbar: () => [
    // Inline/formatting
    { name: 'bold', action: EasyMDE.toggleBold, title: 'Bold' },
    { name: 'italic', action: EasyMDE.toggleItalic, title: 'Italic' },
    { name: 'strikethrough', action: EasyMDE.toggleStrikethrough, title: 'Strikethrough' },
    '|',
    // Headings
    { name: 'heading-bigger', action: EasyMDE.toggleHeadingBigger, title: 'Heading Bigger' },
    { name: 'heading-smaller', action: EasyMDE.toggleHeadingSmaller, title: 'Heading Smaller' },
    '|',
    // Blocks
    { name: 'quote', action: EasyMDE.toggleBlockquote, title: 'Quote' },
    { name: 'horizontal-rule', action: EasyMDE.drawHorizontalRule, title: 'Horizontal rule' },
    { name: 'clean-block', action: EasyMDE.cleanBlock, title: 'Clean block' },
    '|',
    // Lists
    { name: 'unordered-list', action: EasyMDE.toggleUnorderedList, title: 'Bulleted list' },
    { name: 'ordered-list', action: EasyMDE.toggleOrderedList, title: 'Numbered list' },
    {
      name: 'task-list',
      action: (editor: any) => {
        if (typeof (EasyMDE as any).toggleTaskList === 'function') {
          (EasyMDE as any).toggleTaskList(editor);
        } else {
          const cm = editor.codemirror;
          cm.replaceSelection('- [ ] ' + cm.getSelection());
        }
      },
      title: 'Task list',
    },
    '|',
    // Media/links/tables
    { name: 'link', action: EasyMDE.drawLink, title: 'Insert link' },
    { name: 'image', action: EasyMDE.drawImage, title: 'Insert image' },
    { name: 'table', action: EasyMDE.drawTable, title: 'Insert table' },
    '|',
    // View and help
    { name: 'fullscreen', action: EasyMDE.toggleFullScreen, title: 'Fullscreen' },
    { name: 'guide', action: 'https://www.markdownguide.org/basic-syntax/', title: 'Markdown guide' },
  ]
})

const emit = defineEmits<Emits>()

const textareaRef = ref<HTMLTextAreaElement>()
let easyMde: EasyMDE | null = null

const handleInput = (event: Event) => {
  const target = event.target as HTMLTextAreaElement
  emit('update:modelValue', target.value)
}

const replaceToolbarIcons = () => {
  const toolbar = document.querySelector('.editor-toolbar')
  if (!toolbar) return

  const iconMap: Record<string, string> = {
    bold: 'bold',
    italic: 'italic',
    strikethrough: 'strikethrough',
    'inline code': 'code',
    'code block': 'code',
    heading: 'heading-2',
    'heading smaller': 'heading-3',
    'heading bigger': 'heading-1',
    quote: 'quote',
    'bulleted list': 'list',
    'numbered list': 'list-ordered',
    'task list': 'check-square',
    'insert link': 'link',
    'insert image': 'image',
    'insert table': 'table',
    'horizontal rule': 'minus',
    preview: 'eye',
    'side by side': 'columns-2',
    fullscreen: 'maximize-2',
    'markdown guide': 'book-open',
    'clean block': 'eraser',
    undo: 'undo-2',
    redo: 'redo-2',
  }

  toolbar.querySelectorAll('button, a').forEach((btn) => {
    const title = (btn.getAttribute('title') || '').toLowerCase().trim()

    let name = iconMap[title]
    if (!name) {
      if (title.includes('bold')) name = 'bold'
      else if (title.includes('italic')) name = 'italic'
      else if (title.includes('strike')) name = 'strikethrough'
      else if ((title.includes('inline') && title.includes('code')) || title === 'code block' || title.includes('code')) name = 'code'
      else if (title.includes('heading bigger')) name = 'heading-1'
      else if (title.includes('heading smaller')) name = 'heading-3'
      else if (title.includes('heading')) name = 'heading-2'
      else if (title.includes('quote')) name = 'quote'
      else if (title.includes('bulleted') || title.includes('unordered')) name = 'list'
      else if (title.includes('numbered') || title.includes('ordered')) name = 'list-ordered'
      else if (title.includes('task')) name = 'check-square'
      else if (title.includes('link')) name = 'link'
      else if (title.includes('image')) name = 'image'
      else if (title.includes('table')) name = 'table'
      else if (title.includes('horizontal')) name = 'minus'
      else if (title.includes('preview')) name = 'eye'
      else if (title.includes('side')) name = 'columns-2'
      else if (title.includes('fullscreen')) name = 'maximize-2'
      else if (title.includes('guide')) name = 'book-open'
      else if (title.includes('clean')) name = 'eraser'
      else if (title.includes('undo')) name = 'undo-2'
      else if (title.includes('redo')) name = 'redo-2'
    }

    if (name && btn) {
      // Create Lucide icon
      const icon = document.createElement('i')
      icon.setAttribute('data-lucide', name)

      // Replace existing content
      btn.innerHTML = ''
      btn.appendChild(icon)

      // Initialize Lucide icon if available
      if (typeof (window as any).lucide !== 'undefined') {
        (window as any).lucide.createIcons()
      }
    }
  })
}

onMounted(async () => {
  if (!textareaRef.value) return

  await nextTick()

  easyMde = new EasyMDE({
    element: textareaRef.value,
    initialValue: props.modelValue || '',
    autoDownloadFontAwesome: false,
    status: props.status,
    placeholder: props.placeholder,
    spellChecker: props.spellChecker,
    toolbar: props.toolbar as any,
  })

  // Replace icons after a brief delay to ensure toolbar is rendered
  setTimeout(replaceToolbarIcons, 100)

  // Set up two-way binding
  easyMde.codemirror.on('change', () => {
    const value = easyMde?.value() ?? ''
    emit('update:modelValue', value)
  })
})

// Watch for external changes
watch(() => props.modelValue, (newVal) => {
  if (easyMde && typeof newVal === 'string' && easyMde.value() !== newVal) {
    easyMde.value(newVal)
  }
})

onUnmounted(() => {
  if (easyMde) {
    easyMde.toTextArea()
    easyMde = null
  }
})
</script>

<style>
/* Normalize EasyMDE toolbar to avoid oversized buttons */
.editor-toolbar button,
.editor-toolbar a {
  height: 30px !important;
  width: auto !important;
  padding: 0 8px !important;
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
}

.editor-toolbar i[data-lucide] {
  width: 16px;
  height: 16px;
}

/* Make editor responsive */
.markdown-editor-wrapper .CodeMirror {
  border: 1px solid hsl(var(--border));
  border-radius: 0.375rem;
  background: hsl(var(--background));
  color: hsl(var(--foreground));
}

.markdown-editor-wrapper .CodeMirror-focused {
  outline: 2px solid hsl(var(--primary));
  outline-offset: -2px;
}

.markdown-editor-wrapper .editor-toolbar {
  border: 1px solid hsl(var(--border));
  border-bottom: none;
  border-radius: 0.375rem 0.375rem 0 0;
  background: hsl(var(--muted));
}

.markdown-editor-wrapper .editor-toolbar button:hover,
.markdown-editor-wrapper .editor-toolbar a:hover {
  background: hsl(var(--accent));
}

.markdown-editor-wrapper .editor-toolbar.fullscreen {
  z-index: 9999;
}

.markdown-editor-wrapper .CodeMirror.CodeMirror-fullscreen {
  z-index: 9999;
}
</style>
