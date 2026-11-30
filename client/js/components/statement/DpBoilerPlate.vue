<license>
  (c) 2010-present DEMOS plan GmbH.

  This file is part of the package demosplan,
  for more information see the license file.

  All rights reserved
</license>

<template>
  <div class="flex flex-col h-full">
    <!-- Select boilerplate -->
    <div class="pb-1 mb-2 flex-shrink-0">
      <dp-label
        class="mb-2"
        for="boilerplateSelect"
        :text="title"
        :tooltip="tooltipOptions.content"
      />
      <dp-multiselect
        id="boilerplateSelect"
        v-model="selectedBoilerPlate"
        class="inline-block"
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
            class="block"
            :class="{ 'border-t border-neutral pt-2 mt-1': props.index !== 0 }"
          >
            {{ props.option.$groupLabel }}
          </span>
          <span
            v-else-if="props.option.isHint"
            class="block text-sm text-neutral-dark-1 whitespace-normal"
          >
            {{ props.option.title }}
          </span>
          <span
            v-else-if="props.option.isGroupRow"
            class="font-semibold text-sm text-default block"
            :class="{ 'border-t border-neutral pt-2 mt-1': props.option.separatorBefore }"
          >
            {{ props.option.title }}
          </span>
          <div
            v-else
            class="flex items-center gap-1"
            :class="{
              'pl-3': props.option.isGroupChild,
              'border-t border-neutral pt-2 mt-1': props.option.separatorBefore,
            }"
          >
            <span
              v-tooltip="props.option.title"
              class="o-hellip min-w-0 grow"
            >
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
import { CleanHtml, DpBadge, DpLabel, DpMultiselect, Tooltip } from '@demos-europe/demosplan-ui'

export default {
  name: 'DpBoilerPlate',
  components: {
    DpBadge,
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

      if (term === '') {
        return this.boilerPlates
      }

      // Flat options without groups
      if (this.groupValues === '') {
        return this.boilerPlates.filter(option => this.getSearchLabel(option).toLowerCase().includes(term))
      }

      return this.boilerPlates
        .map(group => ({
          ...group,
          [this.groupValues]: group[this.groupValues].filter(option => this.getSearchLabel(option).toLowerCase().includes(term)),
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

    resetBoilerPlateMultiSelect () {
      this.searchTerm = ''
      this.selectedBoilerPlate = ''
      this.previewValue = ''
    },

    showVerifiedBadge (option) {
      return option.verified === true && hasPermission('feature_boilerplate_verified_marker')
    },
  },
}
</script>
