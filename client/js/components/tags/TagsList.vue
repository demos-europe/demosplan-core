<template>
  <div>
    <tags-list-header />

    <dp-inline-notification
      v-if="canViewTagDescription"
      class="my-2"
      data-cy="tagsList:descriptionNotification"
      :message="Translator.trans('tag.description.notification.message')"
      :title="Translator.trans('tag.description.notification.title')"
      type="warning"
    />

    <div class="flex items-center u-mb-0_5">
      <a
        :href="exportTagListUrl"
        data-cy="tagsList:export"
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
      data-cy="tagsList:createForm"
    />

    <div
      v-if="canViewTagDescription"
      class="flex items-center gap-1 mb-2"
    >
      <dp-toggle
        v-model="showOnlyTagsWithoutDescription"
        :aria-label="descriptionFilterLabel"
        data-cy="tagsList:showOnlyTagsWithoutDescription"
      />
      <span
        aria-hidden="true"
        data-cy="tagsList:showOnlyTagsWithoutDescriptionLabel"
        v-text="descriptionFilterLabel"
      />
    </div>

    <tags-tree-grid
      v-if="transformedCategories"
      class="mb-4"
      align-toggle="center"
      :branch-identifier="isBranch"
      :column-definitions="columnDefinitions"
      :options="treeListOptions"
      :tree-data="transformedCategories"
      data-cy="tagsList:treeList"
      @end="handleTagReorder"
    >
      <template v-slot:header-addon>
        <addon-wrapper
          hook-name="tag.extend.form"
          @addons:loaded="names => isTagAddonLoaded = names.length > 0"
          @tag-filter:set="setAddonTagFilter"
          @tag-import-columns-hint:set="setAddonImportColumnsHint"
        />
      </template>
      <template v-slot:row="{ nodeElement, columns, gridStyle, isTopic }">
        <tag-list-edit-form
          :class="{ 'font-bold': isTopic }"
          :columns="columns"
          :data-cy="`tagsList:${isTopic ? 'topic' : 'tag'}:${nodeElement.id}`"
          :grid-style="gridStyle"
          :is-in-edit-state="isInEditState"
          :node-element="nodeElement"
          :procedure-id="procedureId"
          :type="isTopic ? 'TagTopic' : 'Tag'"
          @abort="closeEditForm"
          @delete="deleteItem"
          @edit="setEditState"
          @save="save"
        />
      </template>
    </tags-tree-grid>

    <dp-loading
      v-else
      data-cy="tagsList:loading"
    />

    <tags-import-form
      :addon-columns-hint="addonImportColumnsHint"
      class="mb-1"
      :procedure-id="procedureId"
      data-cy="tagsList:importForm"
    />
  </div>
</template>

<script>
import {
  DpInlineNotification,
  DpLoading,
  dpRpc,
  DpToggle,
} from '@demos-europe/demosplan-ui'
import { mapActions, mapMutations, mapState } from 'vuex'
import AddonWrapper from '@DpJs/components/addon/AddonWrapper.vue'
import TagListEditForm from './TagListEditForm.vue'
import TagsCreateForm from './TagsCreateForm.vue'
import TagsImportForm from './TagsImportForm.vue'
import TagsListHeader from './TagsListHeader.vue'
import TagsTreeGrid from './TagsTreeGrid.vue'

export default {
  name: 'TagsList',

  components: {
    AddonWrapper,
    DpInlineNotification,
    DpLoading,
    DpToggle,
    TagsCreateForm,
    TagsImportForm,
    TagListEditForm,
    TagsListHeader,
    TagsTreeGrid,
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
      /*
       * List of the import columns provided by an addon via the event 'tagImportColumnsHint:set'. It replaces
       * the core text in the tooltip of the import form, as an addon may support additional columns.
       */
      addonImportColumnsHint: '',
      /*
       * Additional tag filter provided by an addon via the event 'tagFilter:set'. It is applied together with
       * the check for a missing description, so that only tags included by the addon are shown, and it
       * replaces the label of the filter toggle.
       * Shape: { includesTag: Function(tag): Boolean, label: String }
       */
      addonTagFilter: null,
      dataIsRequested: false,
      isInEditState: '',
      isTagAddonLoaded: false,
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

    descriptionFilterLabel () {
      return this.addonTagFilter?.label ?? Translator.trans('tag.filter.without.description')
    },

    addonColumnWidth () {
      if (!this.isTagAddonLoaded) {
        return 0
      }

      // Narrower next to the description column, so its header wraps instead of squeezing the title
      return this.canViewTagDescription ? 9 : 10
    },

    columnDefinitions () {
      return [
        { key: 'title', label: 'topic.or.tag', headerClass: 'ml-4' },
        // Stays in the grid at 0px until loaded, because the header slot hosts the wrapper that reports loading
        { key: 'addon', width: this.addonColumnWidth, align: 'center' },
        { key: 'description', label: 'description', width: 9, align: 'center', permission: 'field_tag_description' },
        { key: 'defaultAssignee', label: 'assignee', width: 9, permission: 'feature_tag_default_assignee' },
        { key: 'boilerplate', label: 'boilerplates', width: 9, align: 'center' },
        { key: 'actions', label: 'actions', width: 8, align: 'end' },
      ]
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
            allTags.filter(tag => this.matchesDescriptionAndAddonFilter(tag)) : allTags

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

    treeListOptions () {
      /*
       * Drag and drop is disabled while the description filter is active: the tree then only shows a subset
       * of the tags, so the drop index reported by the tree refers to the filtered list and would be saved
       * as a wrong sort position for the complete list of tags in that topic.
       */
      const isDragAndDropEnabled = !this.showOnlyTagsWithoutDescription

      return {
        branchesSelectable: false,
        dragAcrossBranches: isDragAndDropEnabled,
        dragLeaves: isDragAndDropEnabled,
        leavesSelectable: false,
        selectOn: {
          parentSelect: true,
          childDeselect: true,
        },
      }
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

      if (this.canViewTagDescription) {
        tagAttributes.push('description')
      }

      const include = hasDefaultAssignee ?
        'tags,tags.boilerplate,tags.defaultAssignee' :
        'tags,tags.boilerplate'

      const fields = {
        tags: tagAttributes.join(),
        TagTopic: topicAttributes.join(),
        'tags.boilerplate': [
          'title',
        ].join(),
      }

      if (hasDefaultAssignee) {
        fields['tags.defaultAssignee'] = ['firstname', 'lastname'].join()
      }

      this.listTagTopics({
        fields,
        include,
        sort: 'title',
      }).then(() => {
        this.dataIsRequested = false
      })
    },

    /**
     * A tag matches if it has no description. If an addon has set a tag filter (see addonTagFilter), the tag
     * also has to be included by that filter. Without an addon filter, every tag without a description matches.
     */
    matchesDescriptionAndAddonFilter (tag) {
      if (tag.attributes.description) {
        return false
      }

      return this.addonTagFilter?.includesTag(tag) ?? true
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

    setAddonImportColumnsHint ({ text }) {
      this.addonImportColumnsHint = text
    },

    setAddonTagFilter ({ includesTag, label }) {
      this.addonTagFilter = { includesTag, label }
    },

    setEditState ({ id }) {
      this.isInEditState = id
    },
  },

  mounted () {
    this.loadTagsAndTopics()
  },
}
</script>
