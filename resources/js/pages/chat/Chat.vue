<template>
  <div class="h-screen flex flex-col bg-gray-900 text-gray-100">
    <div
      class="flex items-center justify-between px-4 py-2 border-b border-gray-700 bg-gray-800"
    >
      <h1 class="font-bold text-lg">Чат</h1>
      <button
        @click="logout"
        class="bg-red-600 hover:bg-red-700 px-3 py-1 rounded-lg transition text-white"
      >
        Выйти
      </button>
    </div>

    <div
      ref="messagesContainer"
      class="flex-1 overflow-y-auto p-4 space-y-3 scrollbar-thin scrollbar-thumb-gray-700 scrollbar-track-gray-800"
    >
      <div
        v-for="msg in messages"
        :key="msg.id"
        class="max-w-xl px-4 py-2 rounded-2xl break-words"
        :class="
          msg.user.id === currentUserId
            ? 'ml-auto bg-blue-600 text-white'
            : 'mr-auto bg-gray-800 text-gray-100 shadow'
        "
      >
        <div class="text-xs font-semibold opacity-70">{{ msg.user.name }}</div>
        <div class="mt-1 whitespace-pre-wrap">{{ msg.body }}</div>

        <div v-if="msg.attachments.length" class="mt-2 flex flex-wrap gap-2">
          <a
            v-for="file in msg.attachments"
            :key="file.id"
            :href="file.url"
            target="_blank"
            class="flex items-center gap-2 px-2 py-1 bg-gray-700 rounded-lg hover:bg-gray-600 transition max-w-full"
          >
            <span class="text-gray-300">📄</span>
            <span class="text-sm truncate max-w-[150px] text-gray-100">{{
              file.name
            }}</span>
          </a>
        </div>
      </div>
    </div>

    <form
      @submit.prevent="sendMessage"
      class="p-4 flex gap-2 border-t border-gray-700 bg-gray-800 items-center"
    >
      <input
        v-model="body"
        type="text"
        placeholder="Напишите сообщение..."
        class="flex-1 border border-gray-600 rounded-lg px-3 py-2 bg-gray-900 text-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500"
      />

      <label
        class="flex justify-center items-center px-4 py-2 bg-gray-700 rounded-lg cursor-pointer hover:bg-gray-600 transition text-sm text-gray-100 max-w-[150px] overflow-hidden whitespace-nowrap"
        title="Выбрать файл"
      >
        <span class="truncate block text-center w-full">{{
          selectedFileName || "Прикрепить"
        }}</span>
        <input type="file" @change="handleFiles" multiple class="hidden" />
      </label>

      <button
        type="submit"
        class="flex-shrink-0 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition text-sm truncate max-w-[120px]"
      >
        Отправить
      </button>
    </form>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, nextTick, computed } from "vue";
import axios from "axios";
import Echo from "laravel-echo";
import Pusher from "pusher-js";

window.Pusher = Pusher as any;
let echo: Echo | null = null;

interface Attachment {
  id: number;
  url: string;
  name: string;
}
interface Message {
  id: number;
  body: string;
  user: { id: number; name: string };
  attachments: Attachment[];
}

const messages = ref<Message[]>([]);
const body = ref("");
const files = ref<File[]>([]);
const messagesContainer = ref<HTMLDivElement>();
const currentUserId = ref<number>(0);

const API_BASE = "/api/messages";

const selectedFileName = computed(() => {
  if (files.value.length === 0) return "Прикрепить";
  if (files.value.length === 1) return files.value[0].name;
  return `${files.value.length} файла${files.value.length > 1 ? "ов" : ""}`;
});

async function fetchMessages() {
  await axios.get("/sanctum/csrf-cookie", { withCredentials: true });
  const res = await axios.get(API_BASE, { withCredentials: true });
  messages.value = res.data.messages ?? [];
  currentUserId.value = res.data.user_id ?? 0;
  await nextTick();
  scrollToBottom();
}

async function sendMessage() {
  if (!body.value && files.value.length === 0) return;
  const headers = echo ? { "X-Socket-ID": echo.socketId() } : {};
  const formData = new FormData();
  formData.append("body", body.value);
  files.value.forEach((file) => formData.append("files[]", file));
  const res = await axios.post(API_BASE, formData, { withCredentials: true, headers });
  messages.value.push(res.data.data ?? res.data);
  body.value = "";
  files.value = [];
  await nextTick();
  scrollToBottom();
}

function handleFiles(event: Event) {
  const target = event.target as HTMLInputElement;
  files.value = target.files ? Array.from(target.files) : [];
}

function scrollToBottom() {
  if (messagesContainer.value)
    messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
}

async function logout() {
  try {
    await axios.post("/logout", {}, { withCredentials: true });
    window.location.reload();
  } catch (err) {
    console.error("Ошибка:", err);
  }
}

onMounted(async () => {
  await fetchMessages();
  echo = new Echo({
    broadcaster: "reverb",
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: "localhost",
    wsPort: import.meta.env.VITE_REVERB_PORT,
    forceTLS: import.meta.env.VITE_REVERB_SCHEME === "https",
    enabledTransports: ["ws", "wss"],
    authEndpoint: "/broadcasting/auth",
    path: "/app",
    auth: {
      headers: {
        "X-CSRF-TOKEN": document
          .querySelector('meta[name="csrf-token"]')
          ?.getAttribute("content")!,
      },
    },
  });

  echo.join("chat").listen(".message.created", async (msg: Message) => {
    messages.value.push(msg);
    await nextTick();
    scrollToBottom();
  });
});
</script>

<style>
.scrollbar-thin {
  scrollbar-width: thin;
}
.scrollbar-thumb-gray-700::-webkit-scrollbar-thumb {
  background-color: #374151;
  border-radius: 4px;
}
.scrollbar-track-gray-800::-webkit-scrollbar-track {
  background-color: #1f2937;
}
</style>
