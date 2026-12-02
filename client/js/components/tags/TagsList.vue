<template>
  <div>
    <tags-list-header />

    <dp-inline-notification
      v-if="canViewTagDescription"
      class="my-2"
      :message="Translator.trans('tag.description.notification.message')"
      :title="Translator.trans('tag.description.notification.title')"
      type="warning"
    />

    <div class="flex items-center u-mb-0_5">
      <a
        :href="exportTagListUrl"
        download
      >
        <i
          class="fa fa-download"
          aria-hidden="true"
        />
        {{ Translator.trans('tag.list.export') }}
      </a>
    </div>

    <tags-create-form
      :is-master-procedure="isMasterProcedure"
      :procedure-id="procedureId"
    />

    <div
      v-if="canViewTagDescription"
      class="flex items-center gap-1 mb-2"
    >
      <dp-toggle
        v-model="showOnlyTagsWithoutDescription"
        :aria-label="Translator.trans(descriptionFilterLabel)"
        data-cy="tagsList:showOnlyTagsWithoutDescription"
      />
      <span
        aria-hidden="true"
        v-text="Translator.trans(descriptionFilterLabel)"
      />
    </div>

    <dp-tree-list
      v-if="transformedCategories"
      class="mb-4"
      align-toggle="center"
      :tree-data="transformedCategories"
      :options="{
        branchesSelectable: false,
         <!--
          Drag and drop is disabled while the description filter is on: the drag index is a position
          in the filtered list, but reordering applies it to the topic's full tag list, so tags would
          end up in the wrong place.
        -->
        dragAcrossBranches: !showOnlyTagsWithoutDescription,
        dragLeaves: !showOnlyTagsWithoutDescription,
        leavesSelectable: false,
        selectOn: {
          parentSelect: true,
          childDeselect: true
        }
      }"
      :branch-identifier="isBranch"
      @end="handleTagReorder"
    >
      <template v-slot:header>
        <div class="flex leading-4 items-center">
          <div class="ml-4 flex-1">
            {{ Translator.trans('topic.or.tag') }}
          </div>

          <addon-wrapper
            hook-name="tag.extend.form"
            :class="[canViewTagDescription ? 'w-9' : 'w-11']"
          />

          <div
            v-for="header in headers"
            :key="header.key"
            :class="['ml-1 flex-none', header.class]"
          >
            {{ Translator.trans(header.label) }}
          </div>
        </div>
      </template>
      <template v-slot:branch="{ nodeElement }">
        <tag-list-edit-form
          class="font-bold"
          :node-element="nodeElement"
          :is-in-edit-state="isInEditState"
          :procedure-id="procedureId"
          type="TagTopic"
          @abort="closeEditForm"
          @delete="deleteItem"
          @edit="setEditState"
          @save="save"
        />
      </template>
      <template v-slot:leaf="{ nodeElement }">
        <tag-list-edit-form
          :node-element="nodeElement"
          :is-in-edit-state="isInEditState"
          :procedure-id="procedureId"
          type="Tag"
          @abort="closeEditForm"
          @delete="deleteItem"
          @edit="setEditState"
          @save="save"
        />
      </template>
    </dp-tree-list>

    <dp-loading v-else />

    <tags-import-form
      class="mb-1"
      :procedure-id="procedureId"
    />
  </div>
</template>

<script>
import {
  DpInlineNotification,
  DpLoading,
  dpRpc,
  DpToggle,
  DpTreeList,
} from '@demos-europe/demosplan-ui'
import { mapActions, mapMutations, mapState } from 'vuex'
import AddonWrapper from '@DpJs/components/addon/AddonWrapper.vue'
import loadAddonComponents from '@DpJs/lib/addon/loadAddonComponents'
import TagListEditForm from './TagListEditForm.vue'
import TagsCreateForm from './TagsCreateForm.vue'
import TagsImportForm from './TagsImportForm.vue'
import TagsListHeader from './TagsListHeader.vue'
export default {
  name: 'TagsList',

  components: {
    AddonWrapper,
    DpInlineNotification,
    DpLoading,
    DpToggle,
    DpTreeList,
    TagsCreateForm,
    TagsImportForm,
    TagListEditForm,
    TagsListHeader,
  },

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
      dataIsRequested: false,
      hasTopicalTags: false,
      isInEditState: '',
      showOnlyTagsWithoutDescription: false,
    }
  },

  computed: {
    ...mapState('Tag', {
      Tag: 'items',
    }),
    ...mapState('TagTopic', {
      TagTopic: 'items',
    }),

    canViewTagDescription () {
      return hasPermission('field_tag_description')
    },

    headers () {
      const headers = [
        { key: 'description', label: 'description', class: 'w-9', permission: 'field_tag_description' },
        { key: 'defaultAssignee', label: 'assignee', class: 'w-10', permission: 'feature_tag_default_assignee' },
        { key: 'boilerplate', label: 'boilerplates', class: 'w-9' },
        { key: 'actions', label: 'actions', class: 'w-8 text-right' },
      ]

      return headers.filter(header => !header.permission || hasPermission(header.permission))
    },

    descriptionFilterLabel () {
      return this.hasTopicalTags ?
        'tag.filter.without.description.topical' :
        'tag.filter.without.description'
    },

    exportTagListUrl () {
      return Routing.generate('DemosPlan_statement_administration_tags_export', {
        procedureId: this.procedureId,
      })
    },

    transformedCategories () {
      // Sort topics naturally (handles numbers: "1, 2, 3, 11, 12" instead of "1, 11, 12, 2, 3")
      return Object.values(this.TagTopic)
        .sort((a, b) => a.attributes.title.localeCompare(b.attributes.title, undefined, { numeric: true, sensitivity: 'base' }))
        .map(category => {
          const { attributes, id, relationships, type } = category
          const allTags = category.relationships?.tags?.data.length > 0 ? Object.values(category.relationships.tags.list()) : []
          const tags = this.showOnlyTagsWithoutDescription ?
            allTags.filter(tag => !tag.attributes.description) :
            allTags

          return {
            id,
            attributes,
            children: tags.map(tag => {
              const { attributes, id, relationships, type } = tag
              const boilerplate = relationships?.boilerplate?.get ? relationships.boilerplate.get() : null
              const defaultAssignee = relationships?.defaultAssignee?.get ? relationships.defaultAssignee.get() : null

              return {
                attributes,
                id,
                relationships: { boilerplate, defaultAssignee },
                type,
              }
            }),
            relationships,
            type,
          }
        })
        // While filtering, hide topics that have no tags left to show
        .filter(category => !this.showOnlyTagsWithoutDescription || category.children.length > 0)
    },
  },

  methods: {
    ...mapMutations('Tag', {
      updateTag: 'setItem',
    }),

    ...mapMutations('TagTopic', {
      updateTagTopic: 'setItem',
    }),

    ...mapActions('Tag', {
      createTag: 'create',
      listTags: 'list',
      saveTag: 'save',
    }),

    ...mapActions('TagTopic', {
      createTagTopic: 'create',
      listTagTopics: 'list',
      saveTagTopic: 'save',
    }),

    // Apply tagList.reorder RPC response — sync sortIndex in the Tag store for every changed tag
    applyReorderResponse (response) {
      const result = response.data[0].result

      for (const [id, { sortIndex }] of Object.entries(result)) {
        const tag = this.Tag[id]

        if (tag) {
          this.updateTag({
            ...tag,
            attributes: { ...tag.attributes, sortIndex },
          })
        }
      }

      dplan.notify.confirm(Translator.trans('confirm.saved'))
    },

    closeEditForm () {
      this.isInEditState = ''
    },

    // Persist cross-topic move via tagList.reorder RPC — optimistic update on both topics + rollback
    crossTopicReorder (tagId, newIndex, targetTopicId) {
      const newParent = this.TagTopic[targetTopicId]

      if (!newParent) {
        return
      }

      const oldParent = Object.values(this.TagTopic).find(topic =>
        topic.relationships?.tags.data.some(tag => tag.id === tagId),
      )

      if (!oldParent) {
        return
      }

      const oldSourceData = [...oldParent.relationships.tags.data]
      const oldTargetData = [...(newParent.relationships?.tags?.data || [])]

      const newSourceData = oldSourceData.filter(tag => tag.id !== tagId)
      const newTargetData = [...oldTargetData]

      newTargetData.splice(newIndex, 0, { type: 'Tag', id: tagId })

      this.updateTagTopic({
        id: oldParent.id,
        type: 'TagTopic',
        attributes: oldParent.attributes,
        relationships: { ...oldParent.relationships, tags: { data: newSourceData } },
      })

      this.updateTagTopic({
        id: newParent.id,
        type: 'TagTopic',
        attributes: newParent.attributes,
        relationships: { ...newParent.relationships, tags: { data: newTargetData } },
      })

      dpRpc('tagList.reorder', { tagId, topicId: targetTopicId, newIndex })
        .then((response) => this.applyReorderResponse(response))
        .catch(error => {
          console.error(error)
          this.updateTagTopic({
            id: oldParent.id,
            type: 'TagTopic',
            attributes: oldParent.attributes,
            relationships: { ...oldParent.relationships, tags: { data: oldSourceData } },
          })
          this.updateTagTopic({
            id: newParent.id,
            type: 'TagTopic',
            attributes: newParent.attributes,
            relationships: { ...newParent.relationships, tags: { data: oldTargetData } },
          })
          dplan.notify.error(Translator.trans('error.changes.not.saved'))
        })
    },

    deleteItem (item) {
      dpRpc('bulk.delete.tags.and.topics', { ids: [item] })
        .then(() => {
          this.loadTagsAndTopics()
        })
    },

    handleTagReorder (event, item, parentId) {
      if (event.oldIndex === event.newIndex && event.from === event.to) {
        return
      }

      const isCrossTopic = event.from !== event.to

      if (isCrossTopic) {
        this.crossTopicReorder(item.id, event.newIndex, event.to.id)
      } else {
        this.reorderTagInTopic(parentId, item.id, event.newIndex)
      }
    },

    isBranch ({ node }) {
      return node.type === 'TagTopic'
    },

    loadTagsAndTopics () {
      if (this.dataIsRequested) {
        return
      }

      this.dataIsRequested = true
      const hasDefaultAssignee = hasPermission('feature_tag_default_assignee')
      const topicAttributes = [
        'title',
        'tags',
      ]
      const tagAttributes = hasDefaultAssignee ?
        ['boilerplate', 'defaultAssignee', 'sortIndex', 'title'] :
        ['boilerplate', 'sortIndex', 'title']

      if (hasPermission('field_tag_description')) {
        tagAttributes.push('description')
      }

      const include = hasDefaultAssignee ?
        'tags,tags.boilerplate,tags.defaultAssignee' :
        'tags,tags.boilerplate'

      const fields = {
        Tag: tagAttributes.join(),
        TagTopic: topicAttributes.join(),
        Boilerplate: [
          'title',
        ].join(),
      }

      if (hasDefaultAssignee) {
        fields.AssignableUser = ['firstname', 'lastname'].join()
      }

      this.listTagTopics({
        fields,
        include,
        sort: 'title',
      }).then(() => {
        this.dataIsRequested = false
      })
    },

    // Persist new tag order within a topic — optimistic update + rollback on failure
    reorderTagInTopic (parentId, tagId, newIndex) {
      const topic = this.TagTopic[parentId]

      if (!topic) {
        return
      }

      const oldTagsData = [...(topic.relationships?.tags?.data || [])]
      const newTagsData = oldTagsData.filter(tag => tag.id !== tagId)

      newTagsData.splice(newIndex, 0, { type: 'Tag', id: tagId })

      // Optimistic UI update
      this.updateTagTopic({
        id: topic.id,
        type: 'TagTopic',
        attributes: topic.attributes,
        relationships: {
          ...topic.relationships,
          tags: {
            data: newTagsData,
          },
        },
      })

      dpRpc('tagList.reorder', { tagId, topicId: parentId, newIndex })
        .then((response) => this.applyReorderResponse(response))
        .catch(error => {
          console.error(error)
          // Rollback
          this.updateTagTopic({
            id: topic.id,
            type: 'TagTopic',
            attributes: topic.attributes,
            relationships: { ...topic.relationships, tags: { data: oldTagsData } },
          })
          dplan.notify.error(Translator.trans('error.changes.not.saved'))
        })
    },

    save ({ id, attributes, type, isTitleChanged }) {
      if (!id || !isTitleChanged) {
        this.closeEditForm()

        return
      }

      const updateMethod = `update${type}`
      const saveMethod = `save${type}`

      this[updateMethod]({
        attributes,
        id,
        relationships: this[type][id]?.relationships,
        type,
      })
      this[saveMethod](id)
        .then(() => {
          this.closeEditForm()
        })
    },

    setEditState ({ id }) {
      this.isInEditState = id
    },
  },

  async mounted () {
    this.loadTagsAndTopics()

    // The topical tags addon registers this hook, so a non-empty result means the addon is enabled
    const addons = await loadAddonComponents('tag.extend.form')

    this.hasTopicalTags = addons.length > 0
  },
}
</script>
