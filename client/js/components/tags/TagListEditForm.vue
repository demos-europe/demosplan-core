<template>
  <div class="flex items-center">
    <dp-input
      v-if="isInEditState === nodeElement.id"
      :id="`edit-${type}-${nodeElement.id}`"
      v-model="unsavedItem.title"
      aria-labelledby="categoryOrTagLabel"
      class="flex-1"
    />
    <div
      v-else
      class="flex-1 break-words"
      v-text="nodeElement.attributes.title"
    />
    <addon-wrapper
      :addon-props="{ tag: nodeElement }"
      hook-name="tag.edit.form"
      class="w-9 flex justify-center"
    />
    <div class="ml-1 w-9 flex justify-center">
      <dp-popover
        v-if="hasPermission('field_tag_description') && nodeElement.attributes.description"
        :text="nodeElement.attributes.description"
        :title="Translator.trans('tag.description.popover.title', { tag: nodeElement.attributes.title })"
        variant="subtle"
      >
        <template v-slot:trigger>
          <dp-icon
            aria-hidden="true"
            icon="file-text"
          />
        </template>
        <div class="w-13">
          <div class="pl-4 pr-5 pt-4 pb-3">
            <h3
              class="m-0 text-base font-semibold"
              v-text="Translator.trans('tag.description.popover.title', { tag: nodeElement.attributes.title })"
            />
          </div>

          <div class="overflow-y-auto max-h-12 break-words whitespace-pre-line">
            <span class="block px-4 pb-4">
              {{ nodeElement.attributes.description }}
            </span>
          </div>
        </div>
      </dp-popover>
    </div>
    <div
      v-if="hasPermission('feature_tag_default_assignee')"
      class="ml-1 flex-none w-10 break-words"
      v-text="defaultAssigneeName"
    />
    <div class="ml-1 flex w-9 justify-center">
      <dp-contextual-help
        v-if="nodeElement.relationships?.boilerplate"
        icon="puzzle-piece"
        :text="nodeElement.relationships.boilerplate.attributes.title"
      />
    </div>
    <div class="ml-1 flex-none justify-center w-8 flex">
      <button
        v-if="isInEditState !== nodeElement.id && nodeElement.type !== 'Tag'"
        :aria-label="Translator.trans('item.edit')"
        class="btn--blank o-link--default"
        :data-cy="`tags:edit${type}`"
        @click="editItem"
      >
        <dp-icon
          aria-hidden="true"
          icon="edit"
        />
      </button>
      <a
        v-if="isInEditState !== nodeElement.id && nodeElement.type === 'Tag'"
        :aria-label="Translator.trans('item.edit')"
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
        :aria-label="Translator.trans('delete')"
        class="btn--blank o-link--default"
        :data-cy="`tags:abortEdit${type}`"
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
