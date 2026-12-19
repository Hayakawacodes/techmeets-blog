<script setup>
import { ref } from 'vue'
import PostList from './components/PostList.vue'
import PostForm from './components/PostForm.vue'

// 投稿が作られたら、一覧を読み込み直すための番号
const listKey = ref(0)

function onCreated() {
  listKey.value++
}
</script>

<template>
  <h1>投稿一覧</h1>
  <PostForm @created="onCreated" />
  <PostList :key="listKey" />
</template>