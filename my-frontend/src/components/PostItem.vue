<template>
  <li class="post-item">
    <h2>{{ post.title }}</h2>
    <p class="content">{{ post.content }}</p>
    <p>投稿者：{{ post.user.name }}</p>
  </li>
</template>

<script setup>
// 表示する投稿1件を親（PostList）から受け取る
defineProps({
  post: { type: Object, required: true },
})
</script>

<style scoped>
.post-item {
  padding: 1rem 0;
  border-top: 1px solid #ddd;
}

h2 {
  margin: 0;
  font-size: 1.25rem;
}

p {
  margin: 0.25rem 0 0;
}

/* 本文の改行をそのまま表示する */
.content {
  white-space: pre-wrap;
}
</style>
