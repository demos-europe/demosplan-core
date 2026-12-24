<license>
(c) 2010-present DEMOS plan GmbH.

This file is part of the package demosplan,
for more information see the license file.

All rights reserved
</license>

<documentation>
  <!--
  `ListFilterPanel` renders an accordion per filter category (e.g. tags, assignee, place, procedure, custom fields) in a list's sidebar (segments or statements).
   It reuses `FilterFlyout`'s checkbox/search UI and filter logic, but maintains separate `currentQuery`/`appliedQuery` states per category. A shared pair of buttons applies or resets all filters at once.
   The parent controls visibility via `isActive` and handles closing via `close`. If no static filters are available, only custom field categories are shown.
   List-specific settings (permissions, AND/OR logic, etc.) are defined in `LIST_FILTER_PANEL_CONFIG` and selected by `entity`.
  -->
</documentation>

<template>
  <!--
    v-show hides the panel while the slidebar shows something else,
    the applied selection state survives (unapplied changes are discarded).
    Negative margin is to reset DpSlidebar's u-ml-1_5.
  -->
  <div
    v-show="isActive"
    class="flex flex-col flex-1 min-h-0 -ml-5"
  >
    <h2
      :class="{ 'shadow-[0_3px_4px_-3px_rgba(0,0,0,0.26)]': isScrolled }"
      class="shrink-0 p-4 pt-0 mb-0 border-b border-neutral bg-surface"
    >
      {{ Translator.trans('filter') }}
    </h2>

    <div
      class="flex-1 min-h-0 overflow-y-auto"
      @scroll.passive="onScroll"
    >
      <dp-accordion
        v-for="category in categories"
        :key="category.id"
        :class="['p-4 border-b border-neutral', { 'pb-1': getIsExpandedByCategoryId(category.id) }]"
        :data-cy="`${config.dataCyPrefix}:${category.id}`"
        :is-open="getIsExpandedByCategoryId(category.id)"
        :show-border="false"
        :show-status-dot="categoryHasPendingChanges(category)"
        :status-dot-label="Translator.trans('unsaved.changes')"
        :title="category.label"
        compressed
        @item:toggle="(isExpanded) => setExpanded(category, isExpanded)"
      >
        <div class="pt-3">
          <p
            v-if="category.showHint"
            class="m-0 mb-3 text-sm"
          >
            {{ Translator.trans(config.hintTranslationKey) }}
          </p>

          <dp-resettable-input
            v-if="showSearch(category)"
            :id="`searchField_${category.searchFieldId}`"
            v-model="category.searchTerm"
            :data-cy="`searchField:${category.searchFieldId}`"
            :input-attributes="{ placeholder: Translator.trans('search.list'), type: 'search' }"
            @reset="resetSearch(category)"
          />

          <dp-loading
            v-if="isLoading(category)"
            class="mt-4 ml-2 pb-4"
          />

          <div
            v-else
            class="mt-3"
          >
            <ul
              v-if="getSearchedUngroupedOptions(category).length > 0"
              class="m-0 p-0 pb-1 list-none"
            >
              <filter-flyout-checkbox
                v-for="option in getSearchedUngroupedOptions(category)"
                :key="option.id"
                :checked="isChecked(category, option.id)"
                :option="option"
                :show-count="!category.hasStaticOptions"
                instance="ungrouped"
                @change="(isSelected, option) => updateQuery(category, isSelected, option)"
              />
            </ul>
            <ul
              v-for="group in getSearchedGroupedOptions(category)"
              :key="`list_${group.id}`"
              class="m-0 p-0 pt-3 pb-1 list-none border-t border-neutral"
            >
              <li class="font-semibold text-sm mb-2">
                {{ group.label }}
              </li>
              <filter-flyout-checkbox
                v-for="option in group.options"
                :key="option.id"
                :checked="isChecked(category, option.id)"
                :instance="group.id"
                :option="option"
                :show-count="!category.hasStaticOptions"
                @change="(isSelected, option) => updateQuery(category, isSelected, option)"
              />
            </ul>

            <span v-if="getSearchedGroupedOptions(category).length === 0 && getSearchedUngroupedOptions(category).length === 0">
              {{ Translator.trans('search.results.none') }}
            </span>

            <template v-if="getItemsSelected(category).length > 0">
              <h3 class="text-sm font-normal pt-3 border-t border-neutral">
                {{ Translator.trans('filter.active') }}
              </h3>
              <ul class="m-0 list-none pt-0">
                <filter-flyout-checkbox
                  v-for="item in getItemsSelected(category)"
                  :key="`itemsSelected_${item.id}`"
                  :highlight="!category.appliedQuery.includes(item.id)"
                  :option="item"
                  instance="itemsSelected"
                  checked
                  @change="(isSelected, option) => updateQuery(category, isSelected, option)"
                />
              </ul>
            </template>
          </div>
        </div>
      </dp-accordion>
    </div>

    <div
      :class="{ 'shadow-lg': isScrolled }"
      class="shrink-0 flex justify-end gap-2 p-4 bg-surface border-t border-neutral"
    >
      <dp-button
        :data-cy="`${config.dataCyPrefix}:reset`"
        variant="outline"
        :disabled="hasSelectedFilters === false"
        :text="Translator.trans('filter.reset')"
        @click="resetAllFilters"
      />
      <dp-button
        :data-cy="`${config.dataCyPrefix}:apply`"
        :disabled="hasPendingChanges === false"
        :text="Translator.trans('filter.apply')"
        @click="applyAllFilters"
      />
    </div>
  </div>
</template>

<script>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import {
  dataTableSearch,
  DpAccordion,
  DpButton,
  DpLoading,
  DpResettableInput,
} from '@demos-europe/demosplan-ui'
import { CUSTOM_FIELD_GROUP_PREFIX } from '@DpJs/composables/useApiPlatformFilters'
import FilterFlyoutCheckbox from '@DpJs/components/procedure/SegmentsList/FilterFlyoutCheckbox.vue'
import { useCustomFields } from '@DpJs/composables/useCustomFields'
import { useStore } from 'vuex'

/**
 * Settings per list, selected via the `entity` prop.
 *
 * categoryOptions: per filter type (key in the `filters` prop), all keys optional
 *   - alwaysSearchable {Boolean} show the option search regardless of the option count (default: false)
 *   - conjunction {'AND'|'OR'} how the selected options are combined (default: 'OR')
 *   - groupKey {String} key of the OR group (default: '<labelTranslationKey>_group', '.' replaced by '-')
 *   - staticOptions {Array} fixed options ({ id, labelTranslationKey }), shown without count instead of requesting facets
 * customFieldPermission: permission needed to filter by custom fields
 * dataCyPrefix: prefix of the data-cy attributes
 * hintTranslationKey: hint shown in OR categories
 */
const LIST_FILTER_PANEL_CONFIG = {
  SEGMENT: {
    categoryOptions: {
      // Saved filter hashes and bookmarks store this group key, useApiPlatformFilters expects it
      assignee: { groupKey: 'assigneeOrUnassigned' },
      submitterType: {
        staticOptions: [
          { id: 'citizen', labelTranslationKey: 'citizen' },
          { id: 'institution', labelTranslationKey: 'invitable_institution' },
        ],
      },
      tags: { alwaysSearchable: true, conjunction: 'AND' },
    },
    customFieldPermission: 'field_segments_custom_fields',
    dataCyPrefix: 'segmentsListFilter',
    hintTranslationKey: 'filter.hint.or.logic',
  },

  STATEMENT: {
    categoryOptions: {},
    customFieldPermission: 'field_statements_custom_fields',
    dataCyPrefix: 'statementsListFilter',
    hintTranslationKey: 'filter.hint.or.logic.statements',
  },
}

export default {
  name: 'ListFilterPanel',

  components: {
    DpAccordion,
    DpButton,
    DpLoading,
    DpResettableInput,
    FilterFlyoutCheckbox,
  },

  props: {
    entity: {
      type: String,
      required: true,
      validator: (value) => Object.keys(LIST_FILTER_PANEL_CONFIG).includes(value),
    },

    /**
     * {Object of objects}
     * {
     *   assignee: {
     *     comparisonOperator: string,
     *     labelTranslationKey: string,
     *     rootPath: string,
     *   },
     *   place: s. assignee,
     *   tags: s. assignee
     * }
     */
    filters: {
      type: Object,
      required: false,
      default: () => ({}),
    },

    initialFilter: {
      type: [Object, Array],
      required: false,
      default: () => ({}),
    },

    isActive: {
      type: Boolean,
      required: false,
      default: false,
    },

    procedureId: {
      type: String,
      required: true,
    },
  },

  emits: [
    'close',
    'filterApply',
    'filterOptions:request',
  ],

  setup (props, { emit }) {
    const store = useStore()
    const config = LIST_FILTER_PANEL_CONFIG[props.entity]

    // *** STORE BINDINGS ***
    const getFilterQuery = computed(() => store.getters['FilterFlyout/getFilterQuery'])
    const getIsExpandedByCategoryId = (categoryId) => store.getters['FilterFlyout/getIsExpandedByCategoryId'](categoryId)

    const commitFilterQuery = () => store.dispatch('FilterFlyout/commitFilterQuery')
    const discardUnappliedChanges = () => store.dispatch('FilterFlyout/discardUnappliedChanges')
    const updateFilters = (query) => store.dispatch('FilterFlyout/updateFilterQuery', query)

    const setGroupedOptions = (payload) => store.commit('FilterFlyout/setGroupedOptions', payload)
    const setGroupedSelected = (payload) => store.commit('FilterFlyout/setGroupedOptionSelected', payload)
    const setIsExpanded = (payload) => store.commit('FilterFlyout/setIsExpanded', payload)
    const setIsLoadingMutation = (payload) => store.commit('FilterFlyout/setIsLoading', payload)
    const setUngroupedOptions = (payload) => store.commit('FilterFlyout/setUngroupedOptions', payload)
    const setUngroupedSelected = (payload) => store.commit('FilterFlyout/setUngroupedOptionSelected', payload)

    // *** SCROLL STATE ***
    const isScrolled = ref(false)

    // Shadows below the h2 and above the buttons appear on scroll
    const onScroll = (event) => {
      isScrolled.value = event.target.scrollTop > 0
    }

    // *** CATEGORIES ***
    /*
     * Filters within one OR category share a group key (memberOf), AND categories use none.
     * The default key is built from labelTranslationKey (not filterType) because saved hashes and
     * bookmarks store it. It can't contain '.', so 'workflow.place' becomes 'workflow-place_group'.
     */
    const getGroupKey = (labelTranslationKey, options) => {
      if (options.conjunction === 'AND') {
        return null
      }

      return options.groupKey ?? `${labelTranslationKey.replaceAll('.', '-')}_group`
    }

    // Static options need no facet request, so their selection is read directly from the filters in the URL
    const getInitialStaticOptionIds = (path) => Object.values(props.initialFilter ?? {})
      .filter((el) => el.condition?.path === path)
      .map((el) => el.condition.value)

    const buildCategory = ([filterType, filterDefinition], idx) => {
      const options = config.categoryOptions[filterType] ?? {}
      const memberOf = getGroupKey(filterDefinition.labelTranslationKey, options)
      const hasStaticOptions = Array.isArray(options.staticOptions)
      const id = `${filterDefinition.labelTranslationKey}:${idx}`
      const initialIds = hasStaticOptions ? getInitialStaticOptionIds(filterDefinition.rootPath) : []

      if (hasStaticOptions) {
        setUngroupedOptions({
          categoryId: id,
          options: options.staticOptions.map((option) => ({
            id: option.id,
            label: Translator.trans(option.labelTranslationKey),
            selected: initialIds.includes(option.id),
            ungrouped: true,
          })),
        })
      }

      return {
        alwaysSearchable: options.alwaysSearchable ?? false,
        appliedQuery: [...initialIds],
        currentQuery: [...initialIds],
        hasStaticOptions,
        showHint: memberOf !== null, // The hint explains the OR logic
        id,
        label: Translator.trans(filterDefinition.labelTranslationKey),
        memberOf,
        operator: filterDefinition.comparisonOperator,
        path: filterDefinition.rootPath,
        searchFieldId: filterDefinition.rootPath,
        searchTerm: '',
      }
    }

    const categories = reactive(Object.entries(props.filters).map((filterEntry, idx) => buildCategory(filterEntry, idx)))

    const categoryHasPendingChanges = (category) => {
      if (category.currentQuery.length !== category.appliedQuery.length) {
        return true
      }

      return category.currentQuery.some((id) => category.appliedQuery.includes(id) === false)
    }

    const hasPendingChanges = computed(() => categories.some((category) => categoryHasPendingChanges(category)))

    const hasSelectedFilters = computed(() => categories.some((category) => category.currentQuery.length > 0))

    // *** CUSTOM FIELDS ***
    const getCustomFieldCategoryId = (field) => `${CUSTOM_FIELD_GROUP_PREFIX}${field.id}`

    // If reset happens before the custom fields are loaded, prevent their checkboxes from restoring the set selection.
    let isResetDone = false

    // Category of all custom fields without a separate column, same as their shared column in the list
    const CUSTOM_FIELDS_COLLECTION_ID = 'customFieldsCollection'

    // Option ids of custom fields from the filters in the URL, so the matching checkboxes start out selected
    const getInitialCustomFieldOptionIds = (fields) => {
      if (isResetDone || Array.isArray(props.initialFilter)) {
        return []
      }

      const groupKeys = fields.map((field) => getCustomFieldCategoryId(field))

      return Object.values(props.initialFilter)
        .filter((el) => groupKeys.includes(el.condition?.memberOf))
        .map((el) => el.condition.value)
    }

    // Same shape as the static categories, so apply/reset/discard work for custom fields too
    const buildCustomFieldCategory = ({ fields, id, label, memberOf = null, optionGroupKeys = {} }) => ({
      appliedQuery: getInitialCustomFieldOptionIds(fields),
      currentQuery: getInitialCustomFieldOptionIds(fields),
      hasStaticOptions: true,
      showHint: true, // Also for the collection: its options are OR-grouped per field via optionGroupKeys, even without memberOf
      id,
      label,
      memberOf,
      operator: '=',
      optionGroupKeys,
      path: 'customFields',
      searchFieldId: id,
      searchTerm: '',
    })

    const getCustomFieldOptions = (field) => field.attributes.options.map((option) => ({ ...option, selected: false }))

    const addSeparateCustomFieldCategory = (field) => {
      const id = getCustomFieldCategoryId(field)

      categories.push(buildCustomFieldCategory({ fields: [field], id, label: field.attributes.name, memberOf: id }))
      setUngroupedOptions({ categoryId: id, options: getCustomFieldOptions(field) })
    }

    /*
     * One shared category for the fields without a separate column, with a group of options per field.
     * Each option keeps the OR group of its own field, so the filter is the same as with separate categories.
     */
    const addCustomFieldsCollectionCategory = (fields) => {
      const optionGroupKeys = Object.fromEntries(fields.flatMap((field) =>
        field.attributes.options.map((option) => [option.id, getCustomFieldCategoryId(field)]),
      ))

      categories.push(buildCustomFieldCategory({
        fields,
        id: CUSTOM_FIELDS_COLLECTION_ID,
        label: Translator.trans('custom.fields.collection'),
        optionGroupKeys,
      }))
      setGroupedOptions({
        categoryId: CUSTOM_FIELDS_COLLECTION_ID,
        groupedOptions: fields.map((field) => ({
          id: field.id,
          label: field.attributes.name,
          options: getCustomFieldOptions(field),
        })),
      })
    }

    if (hasPermission(config.customFieldPermission)) {
      const { fetchCustomFields } = useCustomFields()

      // Served from the module cache when the list already fetched the same definitions for its columns
      fetchCustomFields(props.procedureId, { sourceEntity: 'PROCEDURE', targetEntity: props.entity })
        .then((definitions) => {
          // Fields without options (e.g. text type) have nothing to filter by
          const optionFields = definitions.filter((field) => (field.attributes.options?.length ?? 0) > 0)

          // IsSeparateColumn defaults to true, fields with false are shown in a shared column of the list
          const collectionFields = optionFields.filter((field) => field.attributes.isSeparateColumn === false)

          optionFields
            .filter((field) => field.attributes.isSeparateColumn !== false)
            .forEach((field) => addSeparateCustomFieldCategory(field))

          if (collectionFields.length > 0) {
            addCustomFieldsCollectionCategory(collectionFields)
          }
        })
        .catch(() => {
          /* Notification already shown by useCustomFieldDefinitions */
        })
    }

    // Option ids selected in initialFilter; a condition without value (IS NULL) is the 'unassigned' option
    const queryIds = computed(() => {
      let ids = []

      if (
        Array.isArray(props.initialFilter) === false &&
        Object.values(props.initialFilter).length > 0
      ) {
        ids = Object.values(props.initialFilter)
          .filter((el) => el.condition) // Remove group objects
          .map((el) => {
            if (!el.condition.value) {
              return 'unassigned'
            }

            return el.condition.value
          })
      }

      return ids
    })

    // *** DISPLAY OPTIONS ***
    const getGroupedOptions = (category) => store.getters['FilterFlyout/getGroupedOptionsByCategoryId'](category.id) || []

    const getUngroupedOptions = (category) => store.getters['FilterFlyout/getUngroupedOptionsByCategoryId'](category.id) || []

    /**
     * {Array of Objects} selected filterItems, same structure as items
     */
    const getItemsSelected = (category) => {
      // Static options (e.g. of custom fields) are never refetched, so their selected flags would go stale
      const items = [
        ...getUngroupedOptions(category),
        ...getGroupedOptions(category).flatMap((group) => group.options),
      ]

      if (category.hasStaticOptions) {
        return items.filter((item) => category.currentQuery.includes(item.id))
      }

      return items.filter((item) => item.selected)
    }

    const getSearchedGroupedOptions = (category) => getGroupedOptions(category).map((group) => ({
      ...group,
      options: dataTableSearch(category.searchTerm, group.options, ['label']),
    })).filter((group) => group.options.length > 0)

    const getSearchedUngroupedOptions = (category) => dataTableSearch(category.searchTerm, getUngroupedOptions(category), ['label'])

    const isChecked = (category, optionId) => category.currentQuery.includes(optionId)

    // Searchable with at least 10 options, or always if the category is configured so
    const showSearch = (category) => {
      if (category.alwaysSearchable) {
        return true
      }

      const optionCount = getUngroupedOptions(category).length +
        getGroupedOptions(category).flatMap((group) => group.options).length

      return optionCount >= 10
    }

    const isLoading = (category) => store.getters['FilterFlyout/getIsLoadingByCategoryId'](category.id) ?? false

    // *** FILTER ACTIONS ***
    const buildFilterCondition = (category, id) => {
      // Builds the JSON:API condition for one option id; 'unassigned' maps to IS NULL.
      const condition = id === 'unassigned' ?
        { path: category.path, operator: 'IS NULL' } :
        { path: category.path, value: id, operator: category.operator }

      // Options of the custom fields collection each belong to the OR group of their own field
      const memberOf = category.optionGroupKeys?.[id] ?? category.memberOf

      if (memberOf) {
        condition.memberOf = memberOf
      }

      return { condition }
    }

    // Builds the JSON:API filter map for all of a category's selected ids.
    const getFilter = (category) => {
      const filter = {}

      category.currentQuery.forEach((id) => {
        filter[id] = buildFilterCondition(category, id)
      })

      return filter
    }

    // Emits a 'filterOptions:request' event with the provided query parameters.
    const requestFilterOptions = (category, isInitialWithQuery = false) => {
      if (category.hasStaticOptions) {
        return
      }

      // Conditions of custom fields and other static options are not supported by facets yet
      const staticOptionPaths = categories
        .filter((category) => category.hasStaticOptions)
        .map((category) => category.path)

      let filter = Object.fromEntries(
        Object.entries(getFilterQuery.value).filter(([, val]) =>
          val.condition?.memberOf?.startsWith(CUSTOM_FIELD_GROUP_PREFIX) !== true &&
          staticOptionPaths.includes(val.condition?.path) === false,
        ),
      )

      // For OR groups (memberOf is set), exclude this group's own filters so counts always show full availability
      if (category.memberOf && !isInitialWithQuery) {
        filter = Object.fromEntries(
          Object.entries(filter).filter(([key, val]) => {
            if (key === category.memberOf) {
              return false
            }

            return val.condition?.memberOf !== category.memberOf
          }),
        )
      }

      emit('filterOptions:request', {
        category: { id: category.id, label: category.label },
        currentQuery: category.currentQuery,
        filter,
        isInitialWithQuery,
        path: category.path,
      })
    }

    const applyAllFilters = () => {
      const mergedFilter = categories.reduce((acc, category) => ({ ...acc, ...getFilter(category) }), {})

      categories.forEach((category) => {
        category.appliedQuery = [...category.currentQuery]
      })

      /*
       * Snapshot the current selection as applied before emitting: applyQuery reads this snapshot
       * (getLastAppliedFilterQuery) for the fetch, so it must be up to date first.
       */
      commitFilterQuery()
      emit('filterApply', mergedFilter)
      emit('close')
    }

    const resetCategory = (category) => {
      Object.values(getFilter(category)).forEach((el) => {
        const query = {}

        query[el.condition.value ?? 'unassigned'] = el
        updateFilters(query)
      })

      category.currentQuery = []
      category.appliedQuery = []

      requestFilterOptions(category)
    }

    // Resets every category's selection and notifies the parent, mirroring FilterFlyout's resetAndApply.
    const resetAllFilters = () => {
      isResetDone = true
      categories.forEach((category) => resetCategory(category))
      // Also clears conditions of categories not loaded yet (e.g. custom fields from the URL)
      updateFilters({})
      commitFilterQuery()
      emit('filterApply', {})
    }

    const resetSearch = (category) => {
      category.searchTerm = ''
    }

    // Sync the local view to the applied state after the store discards unapplied changes
    const resetCategoryView = (category) => {
      resetSearch(category)
      category.currentQuery = [...category.appliedQuery]
      setIsExpanded({ categoryId: category.id, isExpanded: false })
    }

    const setExpanded = (category, isExpanded) => {
      if (isExpanded) {
        // Only one accordion stays open
        categories
          .filter((other) => other.id !== category.id)
          .forEach((other) => setIsExpanded({ categoryId: other.id, isExpanded: false }))
      }

      setIsExpanded({ categoryId: category.id, isExpanded })

      if (isExpanded) {
        requestFilterOptions(category)
      }
    }

    /**
     *
     * @param category
     * @param isSelected {Boolean}
     * @param option {Object} - { id: string, label: string, selected: boolean }
     */
    const updateQuery = (category, isSelected, option) => {
      if (isSelected) {
        category.currentQuery.push(option.id)
        updateFilters({ [option.id]: buildFilterCondition(category, option.id) })
      } else {
        updateFilters({ [option.id]: buildFilterCondition(category, option.id) })
        category.currentQuery.splice(category.currentQuery.indexOf(option.id), 1)
      }

      // Update ungroupedOptions
      if (option.ungrouped) {
        setUngroupedSelected({ categoryId: category.id, optionId: option.id, value: isSelected })
      } else {
        // Update groupedOptions
        const group = getGroupedOptions(category).find((group) => group.options.some((item) => item.id === option.id))

        if (group) {
          setGroupedSelected({ categoryId: category.id, groupId: group.id, optionId: option.id, value: isSelected })
        }
      }

      requestFilterOptions(category)
    }

    /*
     * Discard unapplied changes and collapse accordions when the filter panel stops showing
     * (slidebar closed or switched to another tab)
     */
    watch(() => props.isActive, (isActive, wasActive) => {
      if (wasActive && isActive === false) {
        discardUnappliedChanges()
        categories.forEach((category) => resetCategoryView(category))
      }
    })

    onMounted(() => {
      categories.forEach((category) => {
        // Static options (e.g. of custom fields) need no loading flag or an initial facet request
        if (category.hasStaticOptions) {
          return
        }

        setIsLoadingMutation({ categoryId: category.id, isLoading: true })
        setIsExpanded({ categoryId: category.id, isExpanded: false })

        /*
         * When the page loads with filters in the URL, their ids arrive asynchronously in the FilterFlyout
         * store; copy them into the category so the matching checkboxes start out selected.
         */
        watch(
          () => store.getters['FilterFlyout/getInitialFlyoutFilterIdsByCategoryId'](category.id),
          (newIds, oldIds) => {
            if (newIds && JSON.stringify(newIds) !== JSON.stringify(oldIds)) {
              category.currentQuery = [...newIds]
              category.appliedQuery = [...newIds]
            }
          },
          { deep: true },
        )

        if (queryIds.value.length) {
          requestFilterOptions(category, true)
        }
      })
    })

    /**
     * Syncs the filter categories' local state from bookmark filters.
     * Called by parent component when a bookmark is applied.
     *
     * @param {Object} bookmarkFilters - The filter object from the bookmark
     */
    const syncFromBookmark = (bookmarkFilters) => {
      if (!bookmarkFilters || Array.isArray(bookmarkFilters) || Object.keys(bookmarkFilters).length === 0) {
        isResetDone = true
        categories.forEach((category) => {
          category.currentQuery = []
          category.appliedQuery = []
        })

        return
      }

      // Group filter IDs by path
      const filtersByPath = {}

      Object.entries(bookmarkFilters).forEach(([key, filter]) => {
        if (!filter.condition) {
          return
        }

        const path = filter.condition.path

        if (!filtersByPath[path]) {
          filtersByPath[path] = []
        }

        // The filter ID is the key (which equals condition.value for assigned, or 'unassigned' for null)
        const filterId = filter.condition.value === undefined ? 'unassigned' : key

        filtersByPath[path].push(filterId)
      })

      categories.forEach((category) => {
        const matchingFilterIds = filtersByPath[category.path] || []

        category.currentQuery = [...matchingFilterIds]
        category.appliedQuery = [...matchingFilterIds]
      })
    }

    return {
      applyAllFilters,
      categories,
      config,
      categoryHasPendingChanges,
      getIsExpandedByCategoryId,
      getItemsSelected,
      getSearchedGroupedOptions,
      getSearchedUngroupedOptions,
      hasPendingChanges,
      hasSelectedFilters,
      isChecked,
      isLoading,
      isScrolled,
      onScroll,
      resetAllFilters,
      resetSearch,
      setExpanded,
      showSearch,
      syncFromBookmark,
      updateQuery,
    }
  },
}
</script>
