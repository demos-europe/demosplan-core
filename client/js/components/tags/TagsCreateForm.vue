<template>
  <div>
    <div
      v-if="currentForm === 'tag'"
      id="new-tag-form"
      class="border rounded-sm p-4 my-4"
      data-dp-validate="addNewTagForm"
    >
      <dp-label
        class="mb-4"
        for="new-tag-form"
        :text="Translator.trans('entity.create', { entity: Translator.trans('tag') })"
        bold
      />
      <dp-input
        id="new-tag-title"
        v-model="newTag.title"
        class="mb-4"
        data-cy="tagsList:newTag:title"
        :label="{
          text: Translator.trans('title')
        }"
        maxlength="250"
        required
      />
      <dp-select
        v-model="newTag.topic"
        class="mb-4"
        data-cy="tagsList:newTag:topic"
        :label="{
          text: Translator.trans('entity.choose', { entity: Translator.trans('tag.category') })
        }"
        :options="topicsAsOptions"
        required
      />
      <addon-wrapper
        class="block mb-4"
        hook-name="tag.create.form"
        @input="updateForm"
        @change="updateForm"
      />
      <dp-text-area
        v-if="hasPermission('field_tag_description')"
        id="new-tag-description"
        v-model="newTag.description"
        class="mb-4"
        data-cy="tagsList:newTag:description"
        :hint="Translator.trans('tag.description.hint')"
        :label="Translator.trans('description')"
        :maxlength="1000"
      />
      <dp-button-row
        data-cy="tagsList:addNewTag"
        primary
        secondary
        @primary-action="dpValidateAction('addNewTagForm', () => saveNewTag(), false)"
        @secondary-action="closeForm"
      />
    </div>

    <div
      v-else-if="currentForm === 'topic'"
      id="new-topic-form"
      class="border rounded-sm p-4 my-4"
      data-dp-validate="addNewTopicForm"
    >
      <dp-label
        class="mb-4"
        for="new-topic-form"
        :text="Translator.trans('entity.create', { entity: Translator.trans('tag.category')})"
        bold
      />
      <dp-input
        id="new-topic-title"
        v-model="newTopic.title"
        class="mb-4"
        :label="{
          text: Translator.trans('title')
        }"
        maxlength="250"
        required
      />
      <div class="flex justify-end mt-2">
        <dp-button-row
          data-cy="tagsList:addNewTopic"
          primary
          secondary
          @primary-action="dpValidateAction('addNewTopicForm', () => saveNewTopic(), false)"
          @secondary-action="closeForm"
        />
      </div>
    </div>

    <div
      v-else
      class="flex gap-2 justify-end my-4"
    >
      <dp-button
        data-cy="tagsList:openTagForm"
        :text="Translator.trans('entity.create', { entity: Translator.trans('tag') })"
        @click="() => openForm('tag')"
      />
      <dp-button
        data-cy="tagsList:openTopicForm"
        :text="Translator.trans('entity.create', { entity: Translator.trans('tag.category') })"
        variant="outline"
        @click="() => openForm('topic')"
      />
    </div>
  </div>
</template>

<script>
import {
  DpButton,
  DpButtonRow,
  DpInput,
  DpLabel,
  DpSelect,
  DpTextArea,
  dpValidateMixin,
} from '@demos-europe/demosplan-ui'
import { mapActions, mapMutations, mapState } from 'vuex'
import AddonWrapper from '@DpJs/components/addon/AddonWrapper.vue'

export default {
  name: 'TagsCreateForm',

  components: {
    AddonWrapper,
    DpButton,
    DpButtonRow,
    DpInput,
    DpLabel,
    DpSelect,
    DpTextArea,
  },

  mixins: [dpValidateMixin],

  props: {
    isMasterProcedure: {
      type: Boolean,
      required: false,
      default: false,
    },

    procedureId: {
      type: String,
      required: true,
    },
  },

  data () {
    return {
      currentForm: '',
      newTag: {
        description: '',
        title: '',
        topic: '',
      },
      newTopic: {
        title: '',
      },
    }
  },

  computed: {
    ...mapState('TagTopic', {
      TagTopic: 'items',
    }),

    topicsAsOptions () {
      return Object.values(this.TagTopic)
        .map(category => {
          const { attributes, id } = category

          return {
            label: attributes.title,
            value: id,
          }
        })
        .sort((a, b) => a.label.localeCompare(b.label, undefined, { numeric: true, sensitivity: 'base' }))
    },
  },

  methods: {
    ...mapMutations('TagTopic', {
      updateTagTopic: 'setItem',
    }),

    ...mapActions('Tag', {
      createTag: 'create',
    }),

    ...mapActions('TagTopic', {
      createTagTopic: 'create',
      saveTagTopic: 'save',
    }),

    closeForm () {
      this.currentForm = ''
      this.resetFormData()
    },

    openForm (form) {
      this.currentForm = form
    },

    resetFormData () {
      this.newTopic.title = ''
      this.newTag = {
        description: '',
        title: '',
        topic: '',
      }
    },

    saveNewTag () {
      this.createTag({
        type: 'Tag',
        attributes: {
          // Only send the optional description when filled, so the API field stays untouched otherwise.
          ...(this.newTag.description ? { description: this.newTag.description } : {}),
          title: this.newTag.title,
        },
        relationships: {
          topic: {
            data: {
              type: 'TagTopic',
              id: this.newTag.topic,
            },
          },
        },
      })
        .then(response => {
          if (!response.data.Tag || !this.TagTopic[this.newTag.topic]) {
            return
          }

          const parentTopic = this.TagTopic[this.newTag.topic]
          const newTagId = Object.keys(response.data.Tag)[0]

          this.updateTagTopic({
            id: this.newTag.topic,
            type: 'TagTopic',
            attributes: parentTopic.attributes,
            relationships: parentTopic.relationships ?
              {
                ...parentTopic.relationships,
                tags: {
                  data: parentTopic.relationships.tags.data.concat({
                    type: 'Tag',
                    id: newTagId,
                  }),
                },
              } :
              {
                tags: {
                  data: [{ type: 'Tag', id: newTagId }],
                },
              },
          })

          this.saveTagTopic(this.newTag.topic)
          this.$root.$emit('tag:created', newTagId)
          this.closeForm()
        })
    },

    saveNewTopic () {
      this.createTagTopic({
        type: 'TagTopic',
        attributes: {
          title: this.newTopic.title,
        },
        relationships: {
          procedure: {
            data: {
              type: this.isMasterProcedure ? 'ProcedureTemplate' : 'Procedure',
              id: this.procedureId,
            },
          },
        },
      })
        .then(() => {
          this.closeForm()
        })
    },

    updateForm (value) {
      this.newTag[value.key] = value.value
    },
  },
}
</script>
