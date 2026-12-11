<template>
  <dp-tree-list
    v-bind="$attrs"
    :branch-identifier="branchIdentifier"
    :options="options"
    :tree-data="treeData"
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

<script>
import { DpTreeList } from '@demos-europe/demosplan-ui'

const ALIGN_CLASSES = {
  start: { header: 'text-left', cell: 'justify-start' },
  center: { header: 'text-center', cell: 'justify-center' },
  end: { header: 'text-right', cell: 'justify-end' },
}

// Same tokens as Tailwind's w-* and gap-* classes; 0 is explicit because not every theme defines --spacing-0
const spacing = step => step === 0 ? '0px' : `var(--spacing-${step}, var(--dp-space-${step}))`

export default {
  name: 'TagsTreeGrid',

  components: {
    DpTreeList,
  },

  inheritAttrs: false,

  props: {
    branchIdentifier: {
      type: Function,
      required: true,
    },

    /**
     * Single source of truth for header and row layout.
     * Shape: [{ key: String, label?: String, width?: Number, align?: 'start'|'center'|'end', permission?: String, headerClass?: String }]
     * width is a Tailwind spacing step (9 = w-9). Columns without width share the remaining space.
     */
    columnDefinitions: {
      type: Array,
      required: true,
    },

    options: {
      type: Object,
      default: () => ({}),
    },

    treeData: {
      type: Array,
      required: true,
    },
  },

  computed: {
    // Cell classes are for flex cells in rows, so header text and cell content align the same way
    columns () {
      return this.columnDefinitions
        .filter(column => !column.permission || hasPermission(column.permission))
        .map(column => ({ ...column, alignClasses: ALIGN_CLASSES[column.align ?? 'start'] }))
    },

    // Named areas let row cells be placed by key, so their DOM order does not have to match the definition
    gridStyle () {
      return {
        columnGap: spacing(3),
        gridTemplateAreas: `"${this.columns.map(column => column.key).join(' ')}"`,
        gridTemplateColumns: this.columns.map(column => column.width === undefined ? 'minmax(0, 1fr)' : spacing(column.width)).join(' '),
      }
    },
  },
}
</script>
