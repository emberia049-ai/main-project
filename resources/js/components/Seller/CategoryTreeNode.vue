<script setup>
defineOptions({ name: 'CategoryTreeNode' })
const props = defineProps({
    item: { type: Object, required: true }, selectedIds: { type: Array, required: true },
    mainCategoryId: { type: [Number, String, null], default: null }, labels: { type: Object, required: true },
})
const emit = defineEmits(['toggle', 'select-main'])
</script>

<template>
    <li class="bh-category-tree__node">
        <label><input type="checkbox" :checked="selectedIds.includes(Number(item.id))" @change="emit('toggle', Number(item.id), $event.target.checked)"><span>{{ item.name }}</span></label>
        <label class="bh-category-tree__main"><input type="radio" name="category_id" :value="item.id" :checked="Number(mainCategoryId) === Number(item.id)" @change="emit('select-main', Number(item.id))"><span>{{ labels.selectMain }}</span></label>
        <ul v-if="item.children?.length"><CategoryTreeNode v-for="child in item.children" :key="child.id" :item="child" :selected-ids="selectedIds" :main-category-id="mainCategoryId" :labels="labels" @toggle="(...args) => emit('toggle', ...args)" @select-main="emit('select-main', $event)" /></ul>
    </li>
</template>
