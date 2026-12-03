<license>
  (c) 2010-present DEMOS plan GmbH.

  This file is part of the package demosplan,
  for more information see the license file.

  All rights reserved
</license>

<template>
  <div class="flex flex-col h-full">
    <!-- Select boilerplate -->
    <!-- The keys are delegated from the search input of the multiselect, the wrapper itself is not interactive -->
    <!-- eslint-disable-next-line vuejs-accessibility/no-static-element-interactions -->
    <div
      class="pb-1 mb-2 flex-shrink-0"
      @focus.capture="syncActiveGroup"
      @keydown="syncActiveGroup"
      @keydown.capture="onKeydownCapture"
      @mouseover="syncActiveGroup"
    >
      <dp-label
        class="mb-2"
        for="boilerplateSelect"
        :text="title"
        :tooltip="tooltipOptions.content"
      />
      <dp-multiselect
        id="boilerplateSelect"
        v-model="selectedBoilerPlate"
        class="inline-block [&_.multiselect\_\_content-wrapper]:pt-0.5 [&_.multiselect\_\_content-wrapper]:shadow-sm [&_.multiselect\_\_option--disabled]:bg-white [&_.multiselect\_\_option--disabled:has([data-active-group])]:bg-neutral-light-4 [&_.multiselect\_\_option--highlight]:text-interactive-hover"
        :group-label="groupLabel"
        :group-select="groupSelect"
        :group-values="groupValues"
        :options="filteredBoilerPlates"
        :sub-slots="['option', 'singleLabel', 'tag']"
        :use-default-search="false"
        label="title"
        track-by="id"
        @input="addToTextArea"
        @search-change="searchTerm = $event"
      >
        <template v-slot:option="{ props }">
          <span
            v-if="props.option.$isLabel"
            :class="{ '-mx-2 px-2 border-t border-neutral mt-1 pt-3': props.index !== 0 }"
            class="block font-semibold text-default leading-3 pb-1"
          >
            {{ props.option.$groupLabel }}
          </span>
          <span
            v-else-if="props.option.isHint"
            class="block italic text-muted"
          >
            {{ props.option.title }}
          </span>
          <!-- By keyboard the group row is toggled with Enter, see onKeydownCapture. It is not focusable itself, the search input keeps the focus -->
          <!-- eslint-disable-next-line vuejs-accessibility/click-events-have-key-events, vuejs-accessibility/interactive-supports-focus, vuejs-accessibility/no-static-element-interactions -->
          <span
            v-else-if="props.option.isGroupRow"
            :aria-expanded="!isGroupCollapsed(props.option.groupId)"
            :class="{
              'border-t border-neutral -mt-0.5 pt-1': props.option.separatorBefore,
              'text-interactive-hover': isGroupActive(props.option.groupId),
              'text-muted': !isGroupActive(props.option.groupId),
            }"
            :data-active-group="isGroupActive(props.option.groupId) ? '' : null"
            :data-group-id="props.option.groupId"
            class="flex items-center gap-1 cursor-pointer pointer-events-auto"
            role="button"
            @click="toggleGroup(props.option.groupId)"
          >
            <dp-icon
              :icon="isGroupCollapsed(props.option.groupId) ? 'folder' : 'folder-open'"
              class="shrink-0"
            />
            {{ props.option.title }}
          </span>
          <div
            v-else
            :class="{ 'border-t border-neutral -mt-0.5 pt-1': props.option.separatorBefore }"
            class="flex items-center gap-2"
          >
            <div class="flex items-center gap-1 min-w-0 grow">
              <!-- Invisible icon keeps boilerplates of a group in line with the group name -->
              <dp-icon
                v-if="props.option.isGroupChild"
                aria-hidden="true"
                class="invisible shrink-0"
                icon="folder"
              />
              <span
                v-tooltip="props.option.title"
                class="o-hellip min-w-0 grow"
              >
                {{ props.option.title }}
              </span>
            </div>
            <dp-badge
              v-if="showVerifiedBadge(props.option)"
              class="shrink-0"
              size="small"
              :text="Translator.trans('verified')"
            />
          </div>
        </template>
        <template v-slot:singleLabel="{ props }">
          <div class="flex items-center gap-1">
            <span class="o-hellip min-w-0 grow">
              {{ props.option.title }}
            </span>
            <dp-badge
              v-if="showVerifiedBadge(props.option)"
              class="shrink-0"
              size="small"
              :text="Translator.trans('verified')"
            />
          </div>
        </template>
      </dp-multiselect>
    </div>
    <!-- Preview of boilerplate text -->
    <div class="flex flex-col flex-1 min-h-0">
      <h4 class="mb-2 flex-shrink-0">
        {{ Translator.trans('preview') }}
      </h4>
      <div class="border rounded-lg flex-1 min-h-11 overflow-auto">
        <div
          id="previewField"
          v-cleanhtml="previewValue"
          class="p-2 c-styled-html"
        />
      </div>
    </div>
  </div>
</template>

<script>
import { CleanHtml, DpBadge, DpIcon, DpLabel, DpMultiselect, Tooltip } from '@demos-europe/demosplan-ui'

export default {
  name: 'DpBoilerPlate',
  components: {
    DpBadge,
    DpIcon,
    DpLabel,
    DpMultiselect,
  },

  directives: {
    cleanhtml: CleanHtml,
    tooltip: Tooltip,
  },

  props: {
    boilerPlates: {
      required: false,
      type: Array,
      default: () => [],
    },

    groupValues: {
      required: false,
      type: String,
      default: '',
    },

    groupLabel: {
      required: false,
      type: String,
      default: '',
    },

    groupSelect: {
      required: false,
      type: Boolean,
      default: false,
    },

    isGroupSelect: {
      required: false,
      type: Boolean,
      default: false,
    },

    title: {
      required: false,
      type: String,
      default: 'boilerplate',
    },
  },

  emits: [
    'boilerplateText:added',
  ],

  data () {
    return {
      // Id of the group row the keyboard pointer of the multiselect is on
      activeGroupId: '',
      // Ids of the groups whose boilerplates are hidden
      collapsedGroupIds: [],
      searchTerm: '',
      selectedBoilerPlate: '',
      previewValue: '',
    }
  },

  computed: {
    /*
     * The built-in search of the multiselect re-sorts the matches by label length, which would
     * put group rows behind their children. So the options are filtered here, keeping their order.
     */
    filteredBoilerPlates () {
      const term = this.searchTerm.trim().toLowerCase()

      // Flat options without groups
      if (this.groupValues === '') {
        return this.boilerPlates.filter(option => this.isOptionVisible(option, term))
      }

      return this.boilerPlates
        .map(group => ({
          ...group,
          [this.groupValues]: group[this.groupValues].filter(option => this.isOptionVisible(option, term)),
        }))
        .filter(group => group[this.groupValues].length > 0)
    },

    tooltipOptions () {
      return {
        classes: 'z-modal',
        content: Translator.trans('boilerplates.categories.explanation'),
      }
    },
  },

  methods: {
    addToTextArea (data) {
      this.previewValue = data.text
      this.$emit('boilerplateText:added', this.previewValue, data.id)
    },

    // Text the multiselect searches in; group rows and their children share their titles
    getSearchLabel (option) {
      return option.searchText ?? option.title
    },

    /*
     * The multiselect marks the option of its keyboard pointer with the id of the search input,
     * but only after the pointer moved. Before that, the pointer is on the first option.
     */
    getActiveGroupId () {
      const input = this.$el.querySelector('.multiselect__input')

      if (!input) {
        return ''
      }

      const optionId = input.getAttribute('aria-activedescendant') || `${input.id}-0`
      const option = this.$el.querySelector(`[id="${optionId}"]`)

      return option?.querySelector('[data-group-id]')?.dataset.groupId ?? ''
    },

    isGroupActive (groupId) {
      return this.activeGroupId === groupId
    },

    isGroupCollapsed (groupId) {
      return this.collapsedGroupIds.includes(groupId)
    },

    /*
     * Without a search term, boilerplates of collapsed groups are hidden.
     * While searching, all matches are shown so none gets lost.
     */
    isOptionVisible (option, term) {
      if (term === '') {
        return !(option.isGroupChild && this.isGroupCollapsed(option.groupId))
      }

      return this.getSearchLabel(option).toLowerCase().includes(term)
    },

    /*
     * Group rows are disabled options, so the multiselect ignores Enter on them.
     * Enter toggles the group the keyboard pointer is on, as long as the list is open.
     * Runs in the capture phase and stops the event, because the search input handles Enter itself
     * (and resets its pointer) before the event could bubble up.
     */
    onKeydownCapture (event) {
      if (event.key !== 'Enter') {
        return
      }

      const groupId = this.getActiveGroupId()

      if (groupId !== '' && this.$el.querySelector('.multiselect--active')) {
        event.preventDefault()
        event.stopPropagation()
        this.toggleGroup(groupId)
      }
    },

    resetBoilerPlateMultiSelect () {
      this.activeGroupId = ''
      this.collapsedGroupIds = []
      this.searchTerm = ''
      this.selectedBoilerPlate = ''
      this.previewValue = ''
    },

    // Waits for the multiselect, which updates its pointer after the event
    syncActiveGroup () {
      this.$nextTick(() => {
        this.activeGroupId = this.getActiveGroupId()
      })
    },

    toggleGroup (groupId) {
      if (this.isGroupCollapsed(groupId)) {
        this.collapsedGroupIds = this.collapsedGroupIds.filter(id => id !== groupId)
      } else {
        this.collapsedGroupIds = [...this.collapsedGroupIds, groupId]
      }
    },

    showVerifiedBadge (option) {
      return option.verified === true && hasPermission('feature_boilerplate_verified_marker')
    },
  },
}
</script>
