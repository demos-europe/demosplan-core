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
        class="w-1/3 pr-4 overflow-hidden flex flex-col flex-none"
      >
        <h4>{{ Translator.trans('segment') }}</h4>
        <div class="pb-3 mb-3 border-b border-neutral flex-none">
          <dp-label
            bold
            class="mb-2"
            for="boilerplateModalSegmentTags"
            :text="Translator.trans('segment.tags')"
            :tooltip="hasStyledTags ? Translator.trans('tag.styling.hint') : ''"
          />
          <div
            id="boilerplateModalSegmentTags"
            class="flex flex-wrap gap-1 items-center max-h-8 overflow-y-auto overflow-x-hidden"
          >
            <span
              v-if="segmentTags.length === 0"
              class="text-neutral-dark-1 text-sm"
            >
              {{ Translator.trans('segment.tags.none.assigned') }}
            </span>
            <addon-wrapper
              v-else-if="hasStyledTags"
              hook-name="tag.style.segment.recommendation"
              :addon-props="{ tags: segmentTags, isLocked: true }"
              wrapper-classes="flex flex-wrap gap-1 items-center min-w-0"
            />
            <template v-else>
              <span
                v-for="tag in segmentTags"
                :key="`tag_${tag.id}`"
                class="inline-block max-w-full text-sm py-0.5 px-2 rounded-md bg-surface border border-neutral text-status-neutral overflow-hidden text-ellipsis whitespace-nowrap"
              >
                {{ tag.attributes.title }}
              </span>
            </template>
          </div>
        </div>
        <h4>{{ Translator.trans('segment.text') }}</h4>
        <div class="max-h-full overflow-y-auto overflow-x-hidden flex-1">
          <text-content-renderer
            class="c-styled-html"
            :text="segments[previewSegmentId].attributes.text"
          />
        </div>
      </div>
      <div :class="isSegmentAvailable ? 'max-h-full overflow-y-auto overflow-x-hidden flex-auto' : 'w-full'">
        <dp-boiler-plate
          ref="boilerplateDropdown"
          :title="Translator.trans('boilerplates.category', { category: Translator.trans(boilerPlateType) })"
          :boiler-plates="displayedBoilerplates"
          group-values="boilerplates"
          group-label="groupName"
          :group-select="false"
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
import { dpApi, DpButtonRow, DpLabel, DpModal } from '@demos-europe/demosplan-ui'
import { mapActions, mapGetters, mapState } from 'vuex'
import AddonWrapper from '@DpJs/components/addon/AddonWrapper.vue'
import { apiUrl } from '@DpJs/store/core/VuexApiRoutes'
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
      // The boilerplate text emitted from dp-boiler-plate, then emitted to TipTapTextEditor.vue on click of 'insert' button
      textToBeAdded: '',
    }
  },

  computed: {
    ...mapState('Boilerplates', ['getBoilerplatesRequestFired', 'moduleRegistered']),

    ...mapGetters('Boilerplates', ['getGroupedBoilerplates']),

    ...mapState('StatementSegment', {
      segments: 'items',
    }),

    displayedBoilerplates () {
      const displayed = JSON.parse(JSON.stringify(this.getGroupedBoilerplates))

      displayed.forEach(group => {
        if (this.boilerPlateType !== '') {
          if (typeof this.boilerPlateType === 'string') {
            group.boilerplates = group.boilerplates.filter(bp => bp.category.includes(this.boilerPlateType))
          } else if (Array.isArray(this.boilerPlateType)) {
            group.boilerplates = group.boilerplates.filter(bp => this.boilerPlateType.some(el => bp.category.includes(el)))
          }
        }
      })

      return displayed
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

    isSegmentAvailable () {
      return this.previewSegmentId && this.segments[this.previewSegmentId]
    },
  },

  methods: {
    ...mapActions('Boilerplates', ['getBoilerPlates']),

    addBoilerplateText (textFromTextArea, boilerplateId) {
      this.textToBeAdded = textFromTextArea
      this.boilerplateIdToBeAdded = boilerplateId || ''
    },

    insertBoilerPlate () {
      this.$emit('insert', this.textToBeAdded, this.boilerplateIdToBeAdded)
      this.resetAndClose()
    },

    /**
     * Emitted only once the modal is really gone. The native <dialog> hands focus back to
     * the element that opened it when it closes, which happens after the 200ms close
     * animation — so anything that wants focus afterwards has to wait for this.
     */
    onModalToggled (isOpen) {
      if (!isOpen) {
        this.$emit('closed')
      }
    },

    resetAndClose () {
      this.$refs.boilerplateDropdown.resetBoilerPlateMultiSelect()
      this.textToBeAdded = ''
      this.boilerplateIdToBeAdded = ''
      this.toggleModal()
    },

    toggleModal () {
      if (hasPermission('area_admin_boilerplates')) {
        this.$refs.boilerPlateModal.toggle()
      }
    },
  },

  created () {
    if (this.getBoilerplatesRequestFired === false) {
      this.getBoilerPlates(this.procedureId)
    }

    loadAddonComponents('tag.style.segment.recommendation')
      .then(addons => {
        this.hasStyledTags = addons.length > 0
      })

    // Temporary: check which tags carry a boilerplate id
    dpApi.get(apiUrl('Tag'), { fields: { Tag: 'title,boilerplateId' } })
      .then(response => {
        console.log('Tags with boilerplateId', response.data.data.map(tag => ({
          id: tag.id,
          title: tag.attributes.title,
          boilerplateId: tag.attributes.boilerplateId,
        })))
      })
  },
}
</script>
