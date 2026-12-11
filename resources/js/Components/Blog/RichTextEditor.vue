<script setup>
import { computed, onMounted, ref, watch } from 'vue';

const props = defineProps({ modelValue: { type: String, default: '' } });
const emit = defineEmits(['update:modelValue']);
const editor = ref(null);
const selection = ref(null);
const focused = ref(false);
const count = ref(0);
const heading = ref('p');
const minutes = computed(() => Math.max(1, Math.ceil(count.value / 200)));
const tools = [
  ['Bold', 'bold', 'B'], ['Italic', 'italic', 'I'], ['Underline', 'underline', 'U'],
  ['Strikethrough', 'strikeThrough', 'S'], ['Bulleted list', 'insertUnorderedList', '• List'],
  ['Numbered list', 'insertOrderedList', '1. List'], ['Quote', 'formatBlock', 'Quote', 'blockquote'],
  ['Align left', 'justifyLeft', 'Left'], ['Align center', 'justifyCenter', 'Center'],
  ['Align right', 'justifyRight', 'Right'], ['Justify', 'justifyFull', 'Justify'],
  ['Divider', 'insertHorizontalRule', '—'], ['Undo', 'undo', '↶'], ['Redo', 'redo', '↷'],
];
function sync() {
  if (!editor.value) return;
  count.value = (editor.value.innerText || '').trim().split(/\s+/).filter(Boolean).length;
  emit('update:modelValue', editor.value.innerHTML);
  remember();
}
function remember() {
  const s = window.getSelection();
  if (s?.rangeCount && editor.value?.contains(s.anchorNode) && editor.value?.contains(s.focusNode)) {
    selection.value = s.getRangeAt(0).cloneRange();
  }
}
function command(name, value = null) {
  editor.value.focus();
  const s = window.getSelection();
  if (selection.value && editor.value.contains(selection.value.commonAncestorContainer)) {
    s.removeAllRanges();
    s.addRange(selection.value);
  }
  document.execCommand(name, false, value);
  sync();
}
function link() {
  const url = window.prompt('Link URL (https:// or /path)');
  if (url && /^(https?:\/\/|mailto:|tel:|\/(?!\/)|#)/i.test(url) && !/[\s\\]/.test(url)) command('createLink', url);
}
function paste(event) {
  event.preventDefault();
  document.execCommand('insertText', false, event.clipboardData?.getData('text/plain') || '');
  sync();
}
function load(value) {
  if (!editor.value || editor.value.innerHTML === value) return;
  editor.value.innerHTML = value || '';
  selection.value = null;
  count.value = (editor.value.innerText || '').trim().split(/\s+/).filter(Boolean).length;
}
onMounted(() => load(props.modelValue));
watch(() => props.modelValue, load);
</script>

<template>
  <div :class="focused ? 'fixed inset-0 z-50 overflow-y-auto bg-white p-6 dark:bg-slate-900' : 'rounded-xl border border-slate-300 dark:border-slate-700'">
    <div class="sticky top-0 z-10 flex flex-wrap items-center gap-1 border-b bg-slate-50 p-2 dark:bg-slate-800" role="toolbar" aria-label="Article formatting">
      <select v-model="heading" aria-label="Heading level" class="rounded border-slate-300 text-sm" @mousedown="remember" @change="command('formatBlock', heading)">
        <option value="p">Paragraph</option>
        <option v-for="n in 6" :key="n" :value="'h'+n">Heading {{ n }}</option>
      </select>
      <button v-for="tool in tools" :key="tool[0]" type="button" :title="tool[0]" :aria-label="tool[0]" class="rounded px-2 py-2 text-sm font-semibold hover:bg-slate-200 dark:hover:bg-slate-700" @mousedown.prevent="remember" @click="command(tool[1], tool[3])">{{ tool[2] }}</button>
      <button type="button" class="rounded px-2 py-2 text-sm font-semibold" @mousedown.prevent="remember" @click="link">Link</button>
      <button type="button" class="rounded px-2 py-2 text-sm font-semibold" @mousedown.prevent="remember" @click="command('unlink')">Unlink</button>
      <button type="button" class="ml-auto rounded border px-2 py-2 text-sm" @click="focused = !focused">{{ focused ? 'Exit focus' : 'Focus mode' }}</button>
    </div>
    <div ref="editor" contenteditable="true" role="textbox" aria-label="Post body" aria-multiline="true" class="prose prose-slate max-w-none min-h-[32rem] px-6 py-5 outline-none dark:prose-invert" @input="sync" @keyup="remember" @mouseup="remember" @blur="remember" @paste="paste" @drop.prevent></div>
    <div class="border-t px-4 py-2 text-xs text-slate-500">{{ count }} words · {{ count ? minutes : 0 }} min read</div>
  </div>
</template>
