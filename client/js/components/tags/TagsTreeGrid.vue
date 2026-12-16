<template>
  <dp-tree-list
    v-bind="$attrs"
    :branch-identifier="branchIdentifier"
    :options="options"
    :tree-data="treeData"
    @end="(event, item, parentId) => emit('end', event, item, parentId)"
  >
    <template v-slot:header>
      <!-- pr-1 matches the u-p-0_25 padding DpTreeListNode puts around row slots -->
      <div
        class="grid items-center h-full leading-4 pr-1"
        :style="gridStyle"
      >
        <div
          v-for="column in columns"
          :key="column.key"
          :class="[column.headerClass, column.alignClasses.header]"
          :data-cy="`tagsList:header:${column.key}`"
          :style="{ gridArea: column.key }"
        >
          <slot
            :column="column"
            :name="`header-${column.key}`"
          >
            {{ column.label ? Translator.trans(column.label) : '' }}
          </slot>
        </div>
      </div>
    </template>

    <template v-slot:branch="scope">
      <slot
        v-bind="scope"
        :columns="columns"
        :grid-style="gridStyle"
        :is-topic="true"
        name="row"
      />
    </template>

    <template v-slot:leaf="scope">
      <slot
        v-bind="scope"
        :columns="columns"
        :grid-style="gridStyle"
        :is-topic="false"
        name="row"
      />
    </template>
  </dp-tree-list>
</template>

<script setup lang="ts">
import { computed, type CSSProperties } from 'vue'
import { DpTreeList } from '@demos-europe/demosplan-ui'

type Alignment = 'start' | 'center' | 'end'

interface ColumnDefinition {
  key: string
  label?: string
  // Tailwind spacing step (9 = w-9); columns without width share the remaining space
  width?: number
  align?: Alignment
  permission?: string
  headerClass?: string
}

interface Column extends ColumnDefinition {
  alignClasses: { header: string, cell: string }
}

interface Props {
  branchIdentifier: (payload: { node: unknown }) => boolean
  // Single source of truth for header and row layout
  columnDefinitions: ColumnDefinition[]
  options?: Record<string, unknown>
  treeData: unknown[]
}

const props = withDefaults(defineProps<Props>(), {
  options: () => ({}),
})

/*
 * Re-emitted explicitly, because with @vue/compat (INSTANCE_LISTENERS) listeners are not part of $attrs
 * and would not reach DpTreeList via v-bind="$attrs"
 */
const emit = defineEmits<{
  end: [event: unknown, item: unknown, parentId: string]
}>()

defineOptions({
  name: 'TagsTreeGrid',
  inheritAttrs: false,
})

const ALIGN_CLASSES: Record<Alignment, Column['alignClasses']> = {
  start: { header: 'text-left', cell: 'justify-start' },
  center: { header: 'text-center', cell: 'justify-center' },
  end: { header: 'text-right', cell: 'justify-end' },
}

// Same tokens as Tailwind's w-* and gap-* classes; 0 is explicit because not every theme defines --spacing-0
const spacing = (step: number): string => step === 0 ? '0px' : `var(--spacing-${step}, var(--dp-space-${step}))`

// Cell classes are for flex cells in rows, so header text and cell content align the same way
const columns = computed<Column[]>(() => props.columnDefinitions
  .filter(column => !column.permission || hasPermission(column.permission))
  .map(column => ({ ...column, alignClasses: ALIGN_CLASSES[column.align ?? 'start'] })))

// Named areas let row cells be placed by key, so their DOM order does not have to match the definition
const gridStyle = computed<CSSProperties>(() => ({
  columnGap: spacing(3),
  gridTemplateAreas: `"${columns.value.map(column => column.key).join(' ')}"`,
  gridTemplateColumns: columns.value
    .map(column => column.width === undefined ? 'minmax(0, 1fr)' : spacing(column.width))
    .join(' '),
}))
</script>
