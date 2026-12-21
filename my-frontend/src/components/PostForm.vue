<template>
  <form @submit.prevent="createPost">
    <input v-model="form.title" placeholder="タイトル" required />
    <textarea v-model="form.content" placeholder="本文" rows="6" required></textarea>
    <button type="submit">投稿する</button>
  </form>
</template>

<script setup>
import { ref } from 'vue'
import axios from 'axios'

const emit = defineEmits(['created'])
const form = ref({ title: '', content: '' })

async function createPost() {
  try {
    const response = await axios.post('http://localhost:80/api/v1/posts', form.value)
    emit('created', response.data.data)  // 親コンポーネントに通知
    form.value = { title: '', content: '' }  // フォームをリセット
  } catch (e) {
    console.error('登録失敗:', e.response?.data)
  }
}
</script>

<style scoped>
/* タイトル・本文・ボタンを縦に並べる */
form {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  margin-bottom: 2rem;
}

input,
textarea {
  padding: 0.5rem;
  border: 1px solid #ccc;
  border-radius: 4px;
  font: inherit;
}

/* 本文の入力欄は縦方向だけ広げられるようにする */
textarea {
  resize: vertical;
}

/* ボタンは横いっぱいに広げず、左に寄せる */
button {
  align-self: flex-start;
  padding: 0.5rem 1.5rem;
  font: inherit;
  cursor: pointer;
}
</style>