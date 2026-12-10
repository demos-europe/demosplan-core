<license>
  (c) 2010-present DEMOS plan GmbH.

  This file is part of the package demosplan,
  for more information see the license file.

  All rights reserved
</license>

<template>
  <dp-modal
    ref="boilerPlateModal"
    :content-classes="isSegmentAvailable ? 'w-3/5' : 'w-1/2'"
    @modal:toggled="onModalToggled"
  >
    <h3>{{ Translator.trans('boilerplate.insert') }}</h3>
    <div class="flex overflow-hidden max-h-[50vh]">
      <div
        v-if="isSegmentAvailable"
        :class="isTagsExpanded ? 'overflow-y-auto overflow-x-hidden' : 'overflow-hidden'"
        class="w-1/3 pr-4 flex flex-col flex-none"
      >
        <h4>{{ Translator.trans('segment') }}</h4>
        <div class="pt-3 pb-3 mb-3 border-t border-b border-neutral flex-none">
          <dp-label
            :text="Translator.trans('segment.tags')"
            :tooltip="hasStyledTags ? Translator.trans('tag.styling.hint') : ''"
            class="mb-2"
            for="boilerplateModalSegmentTags"
            bold
          />
          <div
            id="boilerplateModalSegmentTags"
            :ref="setTagListElement"
            :class="{ 'overflow-hidden': !isTagsExpanded }"
            :style="collapsedTagListStyle"
            class="flex flex-wrap gap-1 items-center"
          >
            <span
              v-if="segmentTags.length === 0"
              class="text-neutral-dark-1 text-sm"
            >
              {{ Translator.trans('segment.tags.none.assigned') }}
            </span>
            <addon-wrapper
              v-else-if="hasStyledTags"
              :addon-props="{ tags: segmentTags, isLocked: true }"
              hook-name="tag.style.segment.recommendation"
              wrapper-classes="flex flex-wrap gap-1 items-center min-w-0"
            />
            <template v-else>
              <span
                v-for="tag in segmentTags"
                :key="`tag_${tag.id}`"
                class="inline-block max-w-full text-sm py-0.5 px-2 rounded-md bg-surface border border-neutral text-status-neutral overflow-hidden text-ellipsis whitespace-nowrap"
                data-tag-chip
              >
                {{ tag.attributes.title }}
              </span>
            </template>
          </div>
          <!-- One persistent button, so the focus is kept when toggling -->
          <button
            v-if="hiddenTagCount > 0"
            :aria-expanded="isTagsExpanded ? 'true' : 'false'"
            aria-controls="boilerplateModalSegmentTags"
            class="btn--blank o-link--default text-sm font-semibold mt-1"
            type="button"
            @click="toggleTags"
          >
            {{ isTagsExpanded ? Translator.trans('segment.tags.show.less') : Translator.trans('segment.tags.show.more', { count: hiddenTagCount }) }}
          </button>
        </div>
        <h4>{{ Translator.trans('segment.text') }}</h4>
        <div :class="isTagsExpanded ? '' : 'min-h-0 flex-1 overflow-y-auto overflow-x-hidden'">
          <text-content-renderer
            class="c-styled-html"
            :text="segments[previewSegmentId].attributes.text"
          />
        </div>
      </div>
      <div :class="isSegmentAvailable ? 'max-h-full overflow-y-auto overflow-x-hidden flex-auto px-1 pb-1' : 'w-full'">
        <dp-boiler-plate
          ref="boilerplateDropdown"
          :title="Translator.trans('boilerplates.category', { category: Translator.trans(boilerPlateType) })"
          :boiler-plates="displayedBoilerplates"
          :group-label="hasMatchingSection ? 'groupName' : ''"
          :group-select="false"
          :group-values="hasMatchingSection ? 'boilerplates' : ''"
          @boilerplate-text:added="addBoilerplateText"
        />
      </div>
    </div>
    <div class="flex items-center mt-4">
      <a
        class="weight--bold font-size-small"
        :href="Routing.generate('DemosPlan_procedure_boilerplate_list', { procedure: procedureId })"
      >
        {{ Translator.trans('boilerplates.edit') }} ({{ Translator.trans('view.leave.hint') }})
      </a>
      <dp-button-row
        class="ml-auto"
        :disabled="{ primary: textToBeAdded === '' }"
        primary
        :primary-text="Translator.trans('insert')"
        secondary
        @primary-action="insertBoilerPlate"
        @secondary-action="resetAndClose"
      />
    </div>
  </dp-modal>
</template>

<script>
import { DpButtonRow, DpLabel, DpModal, sortAlphabetically } from '@demos-europe/demosplan-ui'
import { mapActions, mapGetters, mapState } from 'vuex'
import AddonWrapper from '@DpJs/components/addon/AddonWrapper.vue'
import DpBoilerPlate from '@DpJs/components/statement/DpBoilerPlate.vue'
import loadAddonComponents from '@DpJs/lib/addon/loadAddonComponents'
import TextContentRenderer from '@DpJs/components/shared/TextContentRenderer.vue'

export default {
  name: 'DpBoilerPlateModal',

  components: {
    AddonWrapper,
    DpBoilerPlate,
    DpButtonRow,
    DpLabel,
    DpModal,
    TextContentRenderer,
  },

  props: {
    // Needed to get boilerplates from BE via store
    procedureId: {
      required: true,
      type: String,
    },

    /**
     * Defines which boilerplate types we want to see in modal. Possible are: consideration, email, news.notes
     */
    boilerPlateType: {
      required: false,
      type: String,
      default: '',
    },

    editorId: {
      required: false,
      type: String,
      default: '',
    },

    previewSegmentId: {
      required: false,
      type: String,
      default: '',
    },

    // Tags of the segment, shown next to the segment text
    segmentTags: {
      required: false,
      type: Array,
      default: () => [],
    },
  },

  emits: [
    'closed',
    'insert',
  ],

  data () {
    return {
      // Needed to make sure boilerplates are loaded from the BE before <dp-boiler-plate> component is mounted
      boilerPlatesLoaded: false,
      // The id of the boilerplate the text was taken from, emitted alongside the text on click of 'insert' button
      boilerplateIdToBeAdded: '',
      // True if an addon styles the tags (topical vs. non-topical)
      hasStyledTags: false,
      // Number of segment tags that do not fit into the first row
      hiddenTagCount: 0,
      // All segment tags are shown instead of only the first row
      isTagsExpanded: false,
      // Height of the first row of segment tags, measured in the browser
      tagRowHeight: 0,
      // The boilerplate text emitted from dp-boiler-plate, then emitted to TipTapTextEditor.vue on click of 'insert' button
      textToBeAdded: '',
    }
  },

  computed: {
    ...mapState('Boilerplates', ['getBoilerplatesRequestFired', 'moduleRegistered', 'tagBoilerplateIds', 'tagBoilerplateIdsLoaded']),

    ...mapGetters('Boilerplates', ['getBoilerplateEntries']),

    ...mapState('StatementSegment', {
      segments: 'items',
    }),

    /*
     * Section "matching" (linked to the segment tags) first, then "more".
     * Without a matching section (e.g. no segment) the options are one flat list without headings.
     */
    displayedBoilerplates () {
      const sections = []
      const matching = this.matchingBoilerplates
      const matchingIds = new Set(matching.map(bp => bp.id))
      const more = this.getMoreOptions(matchingIds)

      if (!this.hasMatchingSection) {
        return more
      }

      if (this.segmentTags.length > 0 && !this.tagBoilerplateIdsLoaded) {
        // Avoid showing the "none" hint and moving entries around while the tag links are loading
        return [{
          groupName: Translator.trans('boilerplates.matching'),
          boilerplates: [{ id: 'matching_loading', title: Translator.trans('loading.data'), isHint: true, $isDisabled: true }],
        }]
      }

      if (matching.length > 0) {
        sections.push({ groupName: Translator.trans('boilerplates.matching'), boilerplates: matching })
      } else if (this.segmentTags.length > 0) {
        // Not selectable hint that no tag of the segment is linked to a boilerplate
        sections.push({
          groupName: Translator.trans('boilerplates.matching'),
          boilerplates: [{ id: 'matching_none', title: this.noMatchingHint, isHint: true, $isDisabled: true }],
        })
      }

      if (more.length > 0) {
        sections.push({ groupName: Translator.trans('boilerplates.more'), boilerplates: more })
      }

      return sections
    },

    // True if the segment has tags, so the section "matching" is shown (with boilerplates or a hint)
    hasMatchingSection () {
      return this.matchingBoilerplates.length > 0 || this.segmentTags.length > 0
    },

    noMatchingHint () {
      if (this.segmentTags.length === 1) {
        return Translator.trans('boilerplates.matching.none.single', { tag: this.segmentTags[0].attributes.title })
      }

      return Translator.trans('boilerplates.matching.none.multiple')
    },

    // Boilerplates linked to the tags of the segment, each only once
    matchingBoilerplates () {
      const linkedIds = new Set(
        this.segmentTags
          .map(tag => this.tagBoilerplateIds[tag.id])
          .filter(Boolean),
      )
      const matches = []

      this.getBoilerplateEntries.forEach(entry => {
        const candidates = entry.isGroup ? entry.boilerplates : [entry]

        candidates.forEach(bp => {
          if (linkedIds.has(bp.id) && this.matchesBoilerplateType(bp)) {
            matches.push(bp)
          }
        })
      })

      return sortAlphabetically(matches, 'title')
    },

    displayedBoilerplateType () {
      let boilerplateString = ''

      if (typeof this.boilerPlateType === 'string') {
        boilerplateString = Translator.trans(this.boilerPlateType)
      } else if (Array.isArray(this.boilerPlateType)) {
        boilerplateString = this.boilerPlateType.map(bp => Translator.trans(bp)).join(', ')
      }

      return boilerplateString
    },

    // Limits the tag list to its first row while it is collapsed
    collapsedTagListStyle () {
      if (this.isTagsExpanded || this.tagRowHeight === 0) {
        return null
      }

      return { maxHeight: `${this.tagRowHeight}px` }
    },

    isSegmentAvailable () {
      return this.previewSegmentId && this.segments[this.previewSegmentId]
    },
  },

  methods: {
    ...mapActions('Boilerplates', ['getBoilerPlates', 'getTagBoilerplateIds']),

    addBoilerplateText (textFromTextArea, boilerplateId) {
      this.textToBeAdded = textFromTextArea
      this.boilerplateIdToBeAdded = boilerplateId || ''
    },

    /**
     * One flat option list: boilerplates without a group and group rows (not selectable)
     * followed by their boilerplates, all sorted alphabetically. Excluded ids are skipped.
     */
    getMoreOptions (excludedIds) {
      const options = []
      let previousWasGroup = false

      this.getBoilerplateEntries.forEach(entry => {
        if (!entry.isGroup) {
          if (this.matchesBoilerplateType(entry) && !excludedIds.has(entry.id)) {
            options.push({ ...entry, separatorBefore: previousWasGroup })
            previousWasGroup = false
          }

          return
        }

        const children = entry.boilerplates
          .filter(bp => this.matchesBoilerplateType(bp) && !excludedIds.has(bp.id))

        if (children.length === 0) {
          return
        }

        /*
         * The search text of a group row contains its children and vice versa,
         * so the group row stays visible as soon as one of its children matches.
         */
        options.push({
          id: `group_${entry.id}`,
          groupId: entry.id,
          title: entry.title,
          isGroupRow: true,
          separatorBefore: options.length > 0,
          searchText: [entry.title, ...children.map(child => child.title)].join(' '),
          $isDisabled: true,
        })
        children.forEach(child => options.push({
          ...child,
          groupId: entry.id,
          isGroupChild: true,
          searchText: `${child.title} ${entry.title}`,
        }))
        previousWasGroup = true
      })

      return options
    },

    matchesBoilerplateType (boilerplate) {
      if (this.boilerPlateType === '') {
        return true
      }

      if (typeof this.boilerPlateType === 'string') {
        return boilerplate.category.includes(this.boilerPlateType)
      }

      if (Array.isArray(this.boilerPlateType)) {
        return this.boilerPlateType.some(type => boilerplate.category.includes(type))
      }

      return true
    },

    insertBoilerPlate () {
      this.$emit('insert', this.textToBeAdded, this.boilerplateIdToBeAdded)
      this.resetAndClose()
    },

    /*
     * Counts the tags that wrap into a second row. The browser can only measure them while the modal
     * is visible, so this runs whenever the list is resized or its content changes.
     */
    measureTags () {
      if (!this.tagListElement) {
        return
      }

      const chips = [...this.tagListElement.querySelectorAll('[data-tag-chip], .tag')]

      if (chips.length === 0) {
        this.hiddenTagCount = 0

        return
      }

      /*
       * The collapsed list is clipped, so its own size does not change when the chips finish their layout.
       * Observing the chips themselves makes sure the row height is measured again.
       */
      chips.forEach(chip => this.tagListResizeObserver?.observe(chip))

      /*
       * Layout sizes (offset*) instead of getBoundingClientRect(): the modal opens with a scale animation,
       * which would shrink the measured values.
       */
      const firstRowTop = chips[0].offsetTop

      this.hiddenTagCount = chips.filter(chip => chip.offsetTop > firstRowTop).length

      if (chips[0].offsetHeight > 0) {
        this.tagRowHeight = chips[0].offsetHeight
      }
    },

    /**
     * Emitted only once the modal is really gone. The native <dialog> hands focus back to
     * the element that opened it when it closes, which happens after the 200ms close
     * animation — so anything that wants focus afterwards has to wait for this.
     */
    onModalToggled (isOpen) {
      if (!isOpen) {
        this.isTagsExpanded = false
        this.$emit('closed')
      }
    },

    resetAndClose () {
      this.$refs.boilerplateDropdown.resetBoilerPlateMultiSelect()
      this.textToBeAdded = ''
      this.boilerplateIdToBeAdded = ''
      this.toggleModal()
    },

    // Observes the tag list, so the hidden tags are counted again when its size or content changes
    setTagListElement (element) {
      if (element === this.tagListElement) {
        return
      }

      this.stopObservingTagList()
      this.tagListElement = element

      if (!element) {
        return
      }

      this.tagListResizeObserver = new ResizeObserver(this.measureTags)
      this.tagListResizeObserver.observe(element)
      this.tagListMutationObserver = new MutationObserver(this.measureTags)
      this.tagListMutationObserver.observe(element, { childList: true, subtree: true })
      this.measureTags()
    },

    stopObservingTagList () {
      this.tagListResizeObserver?.disconnect()
      this.tagListMutationObserver?.disconnect()
    },

    toggleModal () {
      if (hasPermission('area_admin_boilerplates')) {
        this.$refs.boilerPlateModal.toggle()
      }
    },

    toggleTags () {
      this.isTagsExpanded = !this.isTagsExpanded
    },
  },

  beforeUnmount () {
    this.stopObservingTagList()
  },

  created () {
    if (this.getBoilerplatesRequestFired === false) {
      this.getBoilerPlates(this.procedureId)
    }

    loadAddonComponents('tag.style.segment.recommendation')
      .then(addons => {
        this.hasStyledTags = addons.length > 0
      })
      // Without the addon the tags are shown unstyled
      .catch(() => {
        this.hasStyledTags = false
      })

    // Only needed if tags are displayed, other usages of the modal have none
    if (this.segmentTags.length > 0) {
      this.getTagBoilerplateIds()
    }
  },
}
</script>
