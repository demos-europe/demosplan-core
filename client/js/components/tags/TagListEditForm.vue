<template>
  <div
    class="grid items-center"
    :style="gridStyle"
  >
    <dp-input
      v-if="isInEditState === nodeElement.id"
      :id="`edit-${type}-${nodeElement.id}`"
      v-model="unsavedItem.title"
      :aria-label="Translator.trans('edit.entity', { entity: nodeElement.attributes.title })"
      :style="{ gridArea: 'title' }"
    />
    <div
      v-else
      class="break-words"
      :style="{ gridArea: 'title' }"
      v-text="nodeElement.attributes.title"
    />
    <addon-wrapper
      :addon-props="{ tag: nodeElement }"
      hook-name="tag.edit.form"
      class="flex"
      :class="cellAlignClass('addon')"
      :style="{ gridArea: 'addon' }"
    />
    <div
      v-if="hasColumn('description')"
      class="flex"
      :class="cellAlignClass('description')"
      :style="{ gridArea: 'description' }"
    >
      <dp-popover
        v-if="nodeElement.attributes.description"
        :aria-label="Translator.trans('tag.description.show', { tag: nodeElement.attributes.title })"
        close-button
        :panel-label="Translator.trans('tag.description.popover.title', { tag: nodeElement.attributes.title })"
        variant="subtle"
      >
        <template v-slot:trigger>
          <dp-icon
            aria-hidden="true"
            icon="file-text"
          />
        </template>
        <div class="w-13">
          <div class="pl-4 pr-5 pb-4">
            <h3
              class="m-0 text-base font-semibold"
              v-text="Translator.trans('tag.description.popover.title', {
                tag: nodeElement.attributes.title
              })"
            />
          </div>

          <div class="max-h-12 overflow-y-auto break-words whitespace-pre-line px-4 pb-4">
            {{ nodeElement.attributes.description }}
          </div>
        </div>
      </dp-popover>
    </div>
    <div
      v-if="hasColumn('defaultAssignee')"
      class="break-words"
      :style="{ gridArea: 'defaultAssignee' }"
      v-text="defaultAssigneeName"
    />
    <div
      v-if="hasColumn('boilerplate')"
      class="flex"
      :class="cellAlignClass('boilerplate')"
      :style="{ gridArea: 'boilerplate' }"
    >
      <template v-if="nodeElement.relationships?.boilerplate">
        <dp-contextual-help
          icon="puzzle-piece"
          :text="nodeElement.relationships.boilerplate.attributes.title"
        />
        <span
          class="sr-only"
          v-text="`${Translator.trans('boilerplate')}: ${nodeElement.relationships.boilerplate.attributes.title}`"
        />
      </template>
    </div>
    <div
      class="flex"
      :class="cellAlignClass('actions')"
      :style="{ gridArea: 'actions' }"
    >
      <button
        v-if="isInEditState !== nodeElement.id && nodeElement.type !== 'Tag'"
        :aria-label="Translator.trans('edit.entity', { entity: nodeElement.attributes.title })"
        class="btn--blank o-link--default"
        :data-cy="`tags:edit${type}`"
        type="button"
        @click="editItem"
      >
        <dp-icon
          aria-hidden="true"
          icon="edit"
        />
      </button>
      <a
        v-if="isInEditState !== nodeElement.id && nodeElement.type === 'Tag'"
        :aria-label="Translator.trans('edit.entity', { entity: nodeElement.attributes.title })"
        class="btn--blank o-link--default"
        :data-cy="`tags:edit${type}`"
        :href="Routing.generate('DemosPlan_statement_administration_tag', { tag: nodeElement.id, procedure: procedureId })"
      >
        <dp-icon
          aria-hidden="true"
          icon="edit"
        />
      </a>
      <button
        v-if="isInEditState !== nodeElement.id"
        :aria-label="Translator.trans('delete.entity', { entity: nodeElement.attributes.title })"
        class="btn--blank o-link--default"
        :data-cy="`tags:delete${type}`"
        type="button"
        @click="deleteItem"
      >
        <dp-icon
          aria-hidden="true"
          icon="delete"
        />
      </button>
      <div
        v-else
        class="flex"
      >
        <button
          :aria-label="Translator.trans('save')"
          class="btn--blank o-link--default u-mr-0_25"
          :data-cy="`tags:save${type}`"
          type="button"
          @click="saveItem"
        >
          <dp-icon
            aria-hidden="true"
            icon="check"
          />
        </button>
        <button
          class="btn--blank o-link--default"
          :data-cy="`tags:abortEdit${type}`"
          :aria-label="Translator.trans('abort')"
          type="button"
          @click="abort"
        >
          <dp-icon
            aria-hidden="true"
            icon="xmark"
          />
        </button>
      </div>
      <dp-confirm-dialog
        ref="confirmDialog"
        data-cy="removeTagOrTopic"
        :message="setConfirmMessage()"
      />
    </div>
  </div>
</template>

<script>
import {
  DpConfirmDialog,
  DpContextualHelp,
  DpIcon,
  DpInput,
  DpPopover,
} from '@demos-europe/demosplan-ui'
import AddonWrapper from '@DpJs/components/addon/AddonWrapper.vue'

export default {
  name: 'TagListEditForm',

  components: {
    AddonWrapper,
    DpConfirmDialog,
    DpContextualHelp,
    DpIcon,
    DpInput,
    DpPopover,
  },

  props: {
    // Visible columns from TagsTreeGrid; each cell is placed into the grid area named by its key
    columns: {
      type: Array,
      required: true,
    },

    gridStyle: {
      type: Object,
      required: true,
    },

    isInEditState: {
      type: String,
      required: true,
    },

    nodeElement: {
      type: Object,
      required: true,
    },

    procedureId: {
      type: String,
      required: true,
    },

    type: {
      type: String,
      required: true,
    },
  },

  emits: [
    'abort',
    'delete',
    'edit',
    'save',
  ],

  data () {
    return {
      unsavedItem: {
        title: '',
      },
    }
  },

  computed: {
    defaultAssigneeName () {
      const assignee = this.nodeElement.relationships?.defaultAssignee

      return assignee ? `${assignee.attributes.firstname} ${assignee.attributes.lastname}` : ''
    },
  },

  methods: {
    abort () {
      this.$emit('abort')
    },

    cellAlignClass (key) {
      return this.columns.find(column => column.key === key)?.alignClasses.cell
    },

    hasColumn (key) {
      return this.columns.some(column => column.key === key)
    },

    async deleteItem () {
      const { type, id } = this.nodeElement

      if (this.$refs.confirmDialog?.open) {
        const isConfirmed = await this.$refs.confirmDialog.open()

        if (isConfirmed) {
          this.$emit('delete', { id, type })
        }
      }
    },

    setConfirmMessage () {
      const { type, attributes, children } = this.nodeElement
      const isTagTopic = type === 'TagTopic'
      const topicConfirmMessage = isTagTopic && children?.length === 0 ? 'check.topic.delete' : 'check.topic.delete.tags'

      return isTagTopic ?
        Translator.trans(topicConfirmMessage, { topic: attributes.title }) :
        Translator.trans('check.tag.delete', { tag: attributes.title })
    },

    editItem () {
      this.unsavedItem = { ...this.nodeElement.attributes }
      this.$emit('edit', { id: this.nodeElement.id, type: this.nodeElement.type })
    },

    saveItem () {
      const isTitleChanged = this.nodeElement.attributes.title !== this.unsavedItem.title

      this.$emit('save', { id: this.nodeElement.id, attributes: this.unsavedItem, type: this.nodeElement.type, isTitleChanged })
    },
  },
}
</script>
