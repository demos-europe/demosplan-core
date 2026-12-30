<license>
  (c) 2010-present DEMOS plan GmbH.

  This file is part of the package demosplan,
  for more information see the license file.

  All rights reserved
</license>

<template>
  <div class="split-statement">
    <div>
      <dp-sticky-element border>
        <header
          id="header"
          ref="header"
          class="u-pv-0_25 flow-root"
        >
          <dp-inline-notification
            v-if="!isLoading && availablePlaces.length < 1"
            class="mt-3 mb-2"
            :message="Translator.trans('error.split_statement.no_place.link', { href: Routing.generate('DemosPlan_procedure_places_list', { procedureId: procedureId }) })"
            type="warning"
          />
          <dp-inline-notification
            v-if="!isLoading && isSegmentDraftUpdated"
            class="mt-3 mb-2"
            :message="Translator.trans('last.saved', { date: lastSavedTime })"
            type="info"
          />
          <dp-inline-notification
            v-if="!isLoading && segmentationStatus === 'inUserSegmentation' && hasPermission('feature_ai_generated_draft_segments')"
            :message="Translator.trans('split_statement.ai_suggestions_hint')"
            class="mt-1 mb-4"
            type="ai"
          />
          <h1 class="font-size-h1 align-bottom inline-block u-m-0">
            {{ Translator.trans('statement.do.segment', { id: statementExternId }) }}
          </h1>

          <ul
            v-if="segmentationStatus === 'inUserSegmentation'"
            class="float-right u-pt-0_25 u-m-0"
          >
            <li class="inline-block">
              <dp-flyout>
                <template v-slot:trigger>
                  <span>
                    {{ Translator.trans('statement.information', { id: statementExternId }) }}
                    <i
                      class="fa fa-angle-down"
                      aria-hidden="true"
                    />
                  </span>
                </template>
                <statement-meta-tooltip
                  v-if="statement"
                  :statement="statement"
                />
              </dp-flyout>
            </li>
          </ul>
        </header>
      </dp-sticky-element>

      <addon-wrapper
        :addon-props="{
          class: 'u-mb',
          processingTime: processingTime,
          statementId: statementId,
          status: segmentationStatus
        }"
        hook-name="split.statement.preprocessor"
        @addons:loaded="fetchSegments"
        @segmentation-status:change="setSegmentationStatus"
      />

      <transition
        name="slide-fade"
        mode="out-in"
      >
        <div v-if="segmentationStatus === 'inUserSegmentation'">
          <transition
            name="slide-fade"
            mode="out-in"
          >
            <button
              v-show="displayScrollButton"
              :aria-label="Translator.trans('scroll.back.to.segment')"
              class="scroll-button text-center"
              :style="scrollButtonStyles"
              @click="scrollToSegment"
            >
              <i
                :class="scrollButtonPosition.direction === 'top' ? 'fa fa-angle-double-up' : scrollButtonPosition.direction === 'bottom' ? 'fa fa-angle-double-down' : ''"
                aria-hidden="true"
              />
            </button>
          </transition>

          <div v-if="isLoading">
            <dp-loading class="u-mt u-ml" />
          </div>
          <main
            v-else-if="initialData"
            ref="main"
            class="container pt-2"
          >
            <segmentation-editor
              :init-statement-text="initText ?? ''"
              :segments="segments"
              :range-change-callback="handleSegmentChanges"
              :class="{ 'is-fullwidth': !showTags }"
              @prosemirror:initialized="runPostInitTasks"
              @prosemirror:max-range="setMaxRange"
              @focus="event => handleMouseOver(event)"
              @focusout="handleMouseLeave"
              @mouseover="event => handleMouseOver(event)"
              @mouseleave="handleMouseLeave"
            />

            <transition
              name="slide-fade"
              mode="out-in"
            >
              <card-pane
                v-if="showTags && editModeActive === false && maxRange"
                id="cardPane"
                :key="tagsCounter"
                class="ml-4"
                :max-range="maxRange"
                :offset="headerOffset"
                @segment:confirm="handleSegmentConfirmation"
                @segment:edit="enableEditMode"
                @segment:delete="immediatelyDeleteSegment"
              />
            </transition>

            <transition
              name="slide-fade"
              mode="out-in"
            >
              <dp-sticky-element
                v-if="editModeActive"
                :apply-z-index="false"
                :context="$refs.main"
                :offset="headerOffset"
              >
                <side-bar
                  id="sideBar"
                  ref="sideBar"
                  class="u-mb-0_25"
                  :offset="headerOffset"
                  @abort="abortEdit"
                  @keydown.esc="toggleSideBar"
                  @save="save(editingSegment)"
                />
              </dp-sticky-element>
            </transition>
          </main>

          <div
            v-if="editModeActive === false"
            class="button-container"
          >
            <dp-button
              :busy="isBusy"
              :text="Translator.trans('statement.split.complete')"
              data-cy="statementSplitComplete"
              variant="outline"
              @click="saveAndFinish"
            />
          </div>
        </div>
      </transition>
    </div>
  </div>
</template>

<script>
import {
  activateRangeEdit,
  applySelectionChange,
  removeRange,
  setRange,
  setRangeEditingState,
} from '@DpJs/lib/prosemirror/commands'
import { DOMParser, DOMSerializer } from 'prosemirror-model'
import {
  dpApi,
  DpButton,
  DpFlyout,
  DpInlineNotification,
  DpLoading,
  DpStickyElement,
  hasOwnProp,
} from '@demos-europe/demosplan-ui'
import { mapActions, mapGetters, mapMutations } from 'vuex'
import AddonWrapper from '@DpJs/components/addon/AddonWrapper.vue'
import { apiUrl } from '@DpJs/store/core/VuexApiRoutes'
import CardPane from './CardPane.vue'
import dayjs from 'dayjs'
import { EditorState } from 'prosemirror-state'
import { generateRangeChangeMap } from '@DpJs/lib/prosemirror/utilities'
import SegmentationEditor from './SegmentationEditor.vue'
import SideBar from './SideBar.vue'
import StatementMetaTooltip from '../StatementMetaTooltip.vue'
import { v4 as uuid } from 'uuid'

/**
 * Merges ProseMirror segmentMark data with segment metadata from the store.
 *
 * SegmentMarks are ProseMirror marks that track segment positions and confirmation status in the editor.
 * This function synchronizes that state with the segment metadata (tags, place, assignee) stored in Vuex.
 *
 * @param {Array} segmentMarks - Array of segmentMark objects from ProseMirror with {segmentId, isConfirmed}
 * @param {Array} segments - Array of segment metadata objects from Vuex store
 * @return {Array} Array of merged segment objects with updated status
 */
const mergeSegmentMarksAndSegments = (segmentMarks, segments) => {
  const mergedSegments = []

  segmentMarks.forEach(mark => {
    const segment = segments.find(seg => seg.id === mark.segmentId)

    if (!segment) {
      console.warn('A segment was updated in Prosemirror but no corresponding segment found in store.')

      return
    }

    const mergedSegment = { ...segment }

    mergedSegment.status = mark.isConfirmed ? 'confirmed' : false
    mergedSegments.push(mergedSegment)
  })

  return mergedSegments
}

export default {
  name: 'SplitStatementView',

  components: {
    AddonWrapper,
    CardPane,
    DpButton,
    DpFlyout,
    DpInlineNotification,
    DpLoading,
    DpStickyElement,
    SegmentationEditor,
    SideBar,
    StatementMetaTooltip,
  },

  provide () {
    return {
      procedureId: this.procedureId,
    }
  },

  props: {
    editable: {
      required: false,
      type: Boolean,
      default: false,
    },

    procedureId: {
      type: String,
      required: true,
    },

    showTags: {
      type: Boolean,
      required: false,
      default: true,
    },

    statementExternId: {
      type: String,
      required: true,
    },

    statementId: {
      type: String,
      required: true,
    },
  },

  data () {
    return {
      assignableUsers: [],
      bubblePosition: { x: 0, y: 0 },
      bubbleVisible: false,
      createdSegmentProsemirrorId: null,
      displayScrollButton: false,
      headerHeight: 0,
      headerResizeObserver: null,
      ignoreProsemirrorUpdates: true,
      isLoading: !this.initialData,
      isSegmentDraftUpdated: false,
      lastSavedTime: '',
      marksCounter: 0,
      maxRange: 0,
      oldState: {},
      processingTime: 0,
      scrollButtonPosition: {
        direction: '',
        offset: '',
      },
      prosemirror: null,
      segmentationStatus: 'processing',
      tagsCounter: 0,
    }
  },

  computed: {
    ...mapGetters('SplitStatement', [
      'availablePlaces',
      'currentlyHighlightedSegmentId',
      'editingSegment',
      'editingSegmentId',
      'editModeActive',
      'initialData',
      'initText',
      'isBusy',
      'needsEditorRefresh',
      'segmentById',
      'segments',
      'statement',
      'statementSegmentDraftList',
    ]),

    /**
     * The height of the sticky header plus a little margin between both elements when fixed.
     * The header height varies with the notifications shown inside it (missing places,
     * "last saved", AI suggestions hint), so it is measured from the rendered element
     * and kept up to date by a ResizeObserver. Until measured, a default height is used.
     * @return {number}
     */
    headerOffset () {
      const headerMargin = 12
      const defaultOffset = 58

      return this.headerHeight > 0 ? Math.ceil(this.headerHeight) + headerMargin : defaultOffset
    },

    isHighlightedSegmentConfirmed () {
      return this.segmentById(this.currentlyHighlightedSegmentId) && this.segmentById(this.currentlyHighlightedSegmentId).status === 'confirmed'
    },

    isHighlightedSegment () {
      return !!this.currentlyHighlightedSegmentId
    },

    scrollButtonStyles () {
      return {
        top: this.scrollButtonPosition.offset,
      }
    },
  },

  watch: {
    editModeActive: {
      handler (newVal) {
        if (newVal) {
          window.addEventListener('scroll', this.handleScroll, false)
        } else {
          window.removeEventListener('scroll', this.handleScroll, false)
          this.displayScrollButton = false
        }
      },
      deep: false, // Set default for migrating purpose. To know this occurrence is checked
    },

    initialData: {
      handler (newVal) {
        this.calculateProcessingTime()
        if (newVal) {
          this.isLoading = false
        }
      },
      deep: false, // Set default for migrating purpose. To know this occurrence is checked
    },

    needsEditorRefresh (shouldRerender) {
      if (shouldRerender && this.prosemirror) {
        this.refreshEditorContent()
        this.setProperty({ prop: 'needsEditorRefresh', val: false })
      }
    },
  },

  methods: {
    ...mapMutations('SplitStatement', [
      'locallyDeleteSegments',
      'locallyUpdateSegments',
      'resetSegments',
      'setProperty',
    ]),

    ...mapActions('SplitStatement', [
      'acceptSegmentProposal',
      'deleteSegmentAction',
      'setInitialData',
      'fetchInitialData',
      'fetchStatementSegmentDraftList',
      'fetchTags',
      'saveSegmentsDrafts',
      'saveSegmentsFinal',
    ]),

    setCurrentTime () {
      this.lastSavedTime = dayjs().format('HH:mm')
    },

    abortEdit () {
      this.resetSegments()
      this.disableEditMode(false)
      this.resetProsemirrorState()
    },

    /**
     * Calculates total processing time for the statement, which is displayed for the user
     * 2000 characters take about 1s to be processed, we add some extra seconds so it feels faster than expected
     * if the processing time is 2s or shorter, we do not need to display the time for the user, as they won't be able
     * to read it
     * @return {number|number}
     */
    calculateProcessingTime () {
      const statementLength = this.initialData.attributes.textualReference.length

      this.processingTime = statementLength > 4000 ? Math.round(statementLength / 2000) + 3 : 0
    },

    determineDisplayScrollButton () {
      const segmentSpans = document.querySelectorAll('span[data-range-active="true"]')

      /**
       * Normally every segment is marked in the document, but broken drafts can contain a segment
       * without a mark. While such a segment is being edited there is no active span to scroll to,
       * so no scroll button is shown.
       */
      if (!segmentSpans.length) {
        return false
      }

      const lastSegmentSpan = segmentSpans[segmentSpans.length - 1]
      const segmentBottom = lastSegmentSpan.getBoundingClientRect().bottom
      const headerHeight = document.getElementById('header').getBoundingClientRect().height
      const firstSegmentSpan = segmentSpans[0]
      const segmentTop = firstSegmentSpan.getBoundingClientRect().top
      const segmentIsAtTop = segmentBottom < headerHeight
      const segmentIsAtBottom = segmentTop > (window.innerHeight || document.documentElement.clientHeight)

      if (segmentIsAtTop) {
        this.scrollButtonPosition = {
          direction: 'top',
          offset: '65px',
        }
      } else if (segmentIsAtBottom) {
        const vh = document.documentElement.clientHeight

        this.scrollButtonPosition = {
          direction: 'bottom',
          offset: `${vh - 70}px`,
        }
      }

      return segmentIsAtTop || segmentIsAtBottom
    },

    determineIfStatementReady (counter = 0) {
      if (this.segmentationStatus === 'aiSegmented' || this.segmentationStatus === 'inUserSegmentation') {
        return
      }

      const time = counter < 3 ? 5000 : 2000

      setTimeout(() => {
        this.fetchStatementSegmentDraftList(this.statementId)
          .then(({ data }) => {
            /**
             * Here, we only want to check if the segmentDraftList was filled by the pipeline.
             * We don't check for the existence of segments because the pipeline might just not find any segments,
             * which would leave the user in an endless loop.
             */
            if (data.data.attributes.segmentDraftList !== null) {
              this.fetchInitialData().then(() => {
                this.segmentationStatus = 'aiSegmented'
              })

              return
            }

            counter++
            this.determineIfStatementReady(counter)
          })
      }, time)
    },

    disableEditMode (resetState = true) {
      if (resetState) {
        this.stateBeforeEditing = null
      }

      const { rangeTrackerKey, editingDecorationsKey } = this.prosemirror.keyAccess

      /**
       * Normally every segment has a range in the document, but a broken draft can contain a segment
       * without a mark. Only reset the range editing state for segments that actually have a range;
       * mark-less segments (metadata-only edits) have nothing to reset.
       */
      if (this.editingSegment && rangeTrackerKey.getState(this.prosemirror.view.state)[this.editingSegment.id]) {
        this.ignoreProsemirrorUpdates = true
        setRangeEditingState(this.prosemirror.view, rangeTrackerKey, editingDecorationsKey)(this.editingSegment.id, false)
        this.ignoreProsemirrorUpdates = false
      }

      this.setProperty({ prop: 'editingSegment', val: null })
      this.setProperty({ prop: 'editModeActive', val: false })
    },

    enableEditMode (segmentId) {
      if (this.editModeActive) {
        console.warn('Tried to enable edit mode although it was already active')

        return
      }

      const id = segmentId
      const { state } = this.prosemirror.view
      const { rangeTrackerKey, editingDecorationsKey, editStateTrackerKey } = this.prosemirror.keyAccess

      this.stateBeforeEditing = rangeTrackerKey.getState(state)
      this.setProperty({ prop: 'editingSegment', val: this.segmentById(id) })
      this.setProperty({ prop: 'editModeActive', val: true })

      /**
       * Normally every segment is marked in the document. When a broken draft contains a segment
       * whose mark is missing, it has no range to edit: allow editing its metadata (tags, place,
       * assignee) but skip range activation, which requires an existing range.
       */
      if (!rangeTrackerKey.getState(state)[id]) {
        return
      }

      this.ignoreProsemirrorUpdates = true
      setRangeEditingState(this.prosemirror.view, rangeTrackerKey, editingDecorationsKey)(id, true)
      activateRangeEdit(
        this.prosemirror.view,
        rangeTrackerKey,
        editStateTrackerKey,
        id,
      )
      this.ignoreProsemirrorUpdates = false
    },

    /**
     * Serialize the entire ProseMirror document to HTML, converting any `<span data-segment-id="...">…</span>` into a custom `<segment-mark>`
     * element so that segment identifiers are preserved in the output.
     *
     * @param {EditorState} state
     *  The current ProseMirror editor state.
     * @returns {string}
     *  Serialized HTML including `<segment-mark data-segment-id="...">…</segment-mark>`
     */
    extractHtmlWithSegmentMarks () {
      const state = this.prosemirror.view.state
      const { schema } = state
      const serializer = DOMSerializer.fromSchema(schema)
      const fragment = serializer.serializeFragment(state.tr.doc.content)

      const wrapper = document.createElement('div')

      wrapper.appendChild(fragment)

      wrapper.querySelectorAll('span[data-segment-id]').forEach(span => {
        const mark = document.createElement('segment-mark')
        const attributes = [...span.attributes]

        attributes.forEach(({ name, value }) => {
          /* Copy just the essential metadata (e.g. data-segment-id) for the textual reference */
          if (name === 'data-segment-id') {
            mark.setAttribute(name, value)
          }
        })

        mark.innerHTML = span.innerHTML
        span.replaceWith(mark)
      })

      return wrapper.innerHTML.trim()
    },

    fetchAssignableUsers () {
      return dpApi.get(apiUrl('AssignableUser'), { sort: 'lastname' })
        .then(response => {
          this.assignableUsers = response.data.data.map(assignableUser => {
            return {
              name: assignableUser.attributes.firstname + ' ' + assignableUser.attributes.lastname,
              id: assignableUser.id,
            }
          })
          this.assignableUsers.unshift({ name: Translator.trans('not.assigned'), id: 'noAssigneeId' })
          this.setProperty({ prop: 'assignableUsers', val: this.assignableUsers })
        })
    },

    fetchAvailablePlaces () {
      return dpApi.get(apiUrl('Place'), {
        fields: {
          Place: [
            'name',
            'description',
            'solved',
          ].join(),
        },
        sort: 'sortIndex',
      }).then((response) => {
        const availablePlaces = response.data.data.map(place => {
          return {
            name: place.attributes.name,
            id: place.id,
            description: place.attributes.description,
          }
        })

        this.setProperty({ prop: 'availablePlaces', val: availablePlaces })
      })
        .catch((err) => console.error(err))
    },

    fetchSegments (addonsLoaded) {
      // We only want to fetch segments here when the addon is not installed, otherwise it happens in the addon
      if (!addonsLoaded.includes('SplitStatementPreprocessor')) {
        this.fetchStatementSegmentDraftList(this.statementId)
          .then(({ data }) => {
            if (data.data.attributes.segmentDraftList) {
              this.fetchInitialData()
            } else {
              this.setInitialData()
              this.fetchTags()
            }

            this.segmentationStatus = 'inUserSegmentation'
          })
      }
    },

    /**
     * Find all occurrences of a `segmentMark` with the given ID in the document.
     * This handles multiple occurrences across different paragraphs or blocks.
     */
    getSegmentMarkRangesById (segmentId) {
      const { doc } = this.prosemirror.view.state
      const ranges = []

      doc.nodesBetween(0, doc.content.size, (node, pos) => {
        if (node.marks.some(mark => mark.type.name === 'segmentMark' && mark.attrs.segmentId === segmentId)) {
          ranges.push({ from: pos, to: pos + node.nodeSize })
        }

        return true
      })

      return ranges
    },

    handleCardHighlighting (segmentId, highlight) {
      const card = document.querySelector(`div[data-segment-id="${segmentId}"]`)

      if (card) {
        if (highlight) {
          card.classList.add('highlighted')
        } else if (card.classList.contains('highlighted')) {
          card.classList.remove('highlighted')
        }
      }
    },

    /**
     * Removes highlighting background color from segment and border color from corresponding card
     * Updates currentlyHighlightedSegmentId in the store
     */
    handleMouseLeave () {
      if (!this.editModeActive) {
        this.handleSegmentHighlighting(this.currentlyHighlightedSegmentId, false)
        this.handleCardHighlighting(this.currentlyHighlightedSegmentId, false)
        this.setProperty({ prop: 'currentlyHighlightedSegmentId', val: null })
      }
    },

    /**
     * Adds highlighting background color to segment and border color to corresponding card
     * Updates currentlyHighlightedSegmentId in the store
     */
    handleMouseOver (event) {
      if (!this.editModeActive) {
        let segmentId = event.target.dataset.segmentId ||
          event.target.closest('span[data-segment-id]')?.dataset.segmentId

        /**
         * If the target element doesn't have the attribute 'data-segment-id', it may be an html element inside the segment span,
         * and we don't know how deeply nested
         * In this case, we look for the next parent with the attribute 'data-segment-id' to retrieve the segmentId; if none
         * exists, the hovered element is not inside a segment and highlighting is removed
         */
        if (!segmentId) {
          const closestParent = event.target.closest('span[data-segment-id]')

          segmentId = closestParent ? closestParent.dataset.segmentId : null
        }

        if (segmentId) {
          if (segmentId !== this.currentlyHighlightedSegmentId) {
            this.handleSegmentHighlighting(this.currentlyHighlightedSegmentId, false)
          }

          this.handleCardHighlighting(segmentId, true)
          this.handleSegmentHighlighting(segmentId, true)
        } else {
          this.handleSegmentHighlighting(this.currentlyHighlightedSegmentId, false)
        }
      }
    },

    handleScroll () {
      this.displayScrollButton = this.determineDisplayScrollButton()
    },

    handleSegmentChanges (oldSegments, newSegments, { deletedRanges, createdRanges, updatedRanges }) {
      if (this.ignoreProsemirrorUpdates) {
        return
      }

      if (this.editModeActive === false) {
        this.stateBeforeEditing = oldSegments
      }

      if (createdRanges.length > 1) {
        console.warn('More than one segment was created since the last update event. There might be issues with the segment creation process.')
      }

      if (createdRanges.length) {
        this.handleSegmentCreation(createdRanges[0])
      }

      if (updatedRanges.length) {
        this.updateSegments(updatedRanges)
      }

      if (deletedRanges.length) {
        this.handleSegmentDeletions(deletedRanges)
      }
    },

    handleSegmentConfirmation (segmentId) {
      this.ignoreProsemirrorUpdates = true
      const { state } = this.prosemirror.view
      const { rangeTrackerKey } = this.prosemirror.keyAccess
      const range = rangeTrackerKey.getState(state)[segmentId]
      const { id } = this.segmentById(segmentId)

      setRange(this.prosemirror.view)(range.from, range.to, { segmentId: id, isConfirmed: true })
      this.acceptSegmentProposal()
      this.ignoreProsemirrorUpdates = false
    },

    /**
     * Confirms every segment that is still an unconfirmed proposal.
     *
     * Clicking the 'save and finish' button implicitly accepts all remaining proposals. For each one the
     * segmentMark is set to confirmed, which assigns the pmId that the drafts-list ProseMirror logic
     * later relies on, and its store status is updated to 'confirmed'. Confirming a mark does not
     * change document positions, so the ranges read once up front stay valid across the loop
     */
    confirmAllUnconfirmedSegments () {
      const ranges = this.prosemirror.keyAccess.rangeTrackerKey.getState(this.prosemirror.view.state)
      const confirmedSegments = []

      this.ignoreProsemirrorUpdates = true

      try {
        this.segments.forEach(segment => {
          if (segment.status === 'confirmed') {
            return
          }

          const range = ranges[segment.id]

          /**
           * A proposal without a mark in the document (e.g. a broken draft) cannot be confirmed in
           * ProseMirror, so it is skipped rather than throwing on the missing range
           */
          if (!range) {
            return
          }

          setRange(this.prosemirror.view)(range.from, range.to, { segmentId: segment.id, isConfirmed: true })
          confirmedSegments.push({ ...segment, status: 'confirmed' })
        })
      } finally {
        this.ignoreProsemirrorUpdates = false
      }

      if (confirmedSegments.length) {
        this.locallyUpdateSegments(confirmedSegments)
      }
    },

    handleSegmentCreation (segmentToCreate) {
      const segment = {
        id: uuid(),
        tags: [],
        status: 'confirmed',
      }

      this.setProperty({ prop: 'editingSegment', val: segment })
      this.setProperty({ prop: 'editModeActive', val: true })
      this.locallyUpdateSegments([segment])
      this.ignoreProsemirrorUpdates = true

      // We still need from/to values to create a segment marks in the prosemirror
      setRange(this.prosemirror.view)(segmentToCreate.from, segmentToCreate.to, { segmentId: segment.id, isConfirmed: true, isActive: false })

      const { rangeTrackerKey, editingDecorationsKey, editStateTrackerKey } = this.prosemirror.keyAccess

      setRangeEditingState(this.prosemirror.view, rangeTrackerKey, editingDecorationsKey)(segment.id, true)
      activateRangeEdit(this.prosemirror.view, rangeTrackerKey, editStateTrackerKey, segment.id)
      this.ignoreProsemirrorUpdates = false
    },

    handleSegmentDeletions (segments) {
      const idsToDelete = segments.map(segment => segment.segmentId)

      this.locallyDeleteSegments(idsToDelete)
    },

    handleSegmentHighlighting (segmentId, highlight) {
      const id = segmentId || this.currentlyHighlightedSegmentId
      const highlightedSegmentId = highlight ? segmentId : null
      const segmentParts = Array.from(document.querySelectorAll(`span[data-segment-id="${id}"]`))

      segmentParts.forEach(part => {
        if (highlight && !part.classList.contains('highlighted')) {
          part.classList.add('highlighted')
        }

        if (!highlight && part.classList.contains('highlighted')) {
          part.classList.remove('highlighted')
        }
      })

      this.setProperty({ prop: 'currentlyHighlightedSegmentId', val: highlightedSegmentId })
    },

    immediatelyDeleteSegment (segmentId) {
      const segmentMarkRanges = this.getSegmentMarkRangesById(segmentId)
      const { state } = this.prosemirror.view
      let tr = null

      segmentMarkRanges.forEach(({ from, to }) => {
        tr = removeRange(state, from, to, tr)
      })

      this.ignoreProsemirrorUpdates = true
      this.prosemirror.view.dispatch(tr)
      this.ignoreProsemirrorUpdates = false
      this.updateTextualReference()
      this.deleteSegmentAction(segmentId)
      this.isSegmentDraftUpdated = true
      this.setCurrentTime()
    },

    initializeSegmentStatus (segment, mark) {
      if (hasOwnProp(segment, 'status')) {
        return segment
      }

      return {
        ...segment,
        status: mark.isConfirmed ? 'confirmed' : false,
      }
    },

    resetProsemirrorState () {
      this.ignoreProsemirrorUpdates = true
      const { state } = this.prosemirror.view

      const newSegments = this.prosemirror.keyAccess.rangeTrackerKey.getState(state)
      const oldSegments = this.stateBeforeEditing

      const changes = generateRangeChangeMap(newSegments, oldSegments)

      changes.createdRanges.forEach(range => {
        setRange(this.prosemirror.view)(range.from, range.to, { segmentId: range.segmentId, isConfirmed: range.isConfirmed })
      })

      changes.updatedRanges.forEach(range => {
        setRange(this.prosemirror.view)(range.from, range.to, { segmentId: range.segmentId, isConfirmed: range.isConfirmed })
      })

      changes.deletedRanges.forEach(range => {
        const tr = removeRange(state, range.from, range.to)

        this.prosemirror.view.dispatch(tr)
      })
      this.ignoreProsemirrorUpdates = false
      this.stateBeforeEditing = null
    },

    /**
     * Performs post-initialization setup once the ProseMirror editor is ready.
     *
     * Stores the ProseMirror instance and synchronizes the confirmation state
     * between segments and ProseMirror marks.
     */
    runPostInitTasks (prosemirrorState) {
      this.prosemirror = prosemirrorState
      const { state } = this.prosemirror.view
      const segmentMarks = Object.values(this.prosemirror.keyAccess.rangeTrackerKey.getState(state))

      this.ignoreProsemirrorUpdates = true
      this.syncSegmentMarkStatuses(segmentMarks)
      this.ignoreProsemirrorUpdates = false
    },

    // Matomo Tracking Event Tagging & Slicing
    clickTrackerSaveButton () {
      if (window._paq) {
        window._paq.push(['trackEvent', 'ST Slicing Tagging', 'Click', Translator.trans('statement.split.complete')])
      }
    },

    async saveAndFinish () {
      this.clickTrackerSaveButton()

      if (this.segments.length > 0) {
        if (window.dpconfirm(Translator.trans('statement.split.complete.confirm'))) {
          this.setProperty({ prop: 'isBusy', val: true })
          try {
            // Confirming completes any remaining proposals so they are saved in a valid, confirmed state
            this.confirmAllUnconfirmedSegments()
            const currentStatementText = this.prosemirror.getContent(this.prosemirror.view.state)

            this.setProperty({ prop: 'statementText', val: currentStatementText })
            this.saveSegmentsFinal()
              .then(() => this.setProperty({ prop: 'isBusy', val: false }))
          } catch (err) {
            console.error('An error occurred:', err)
            dplan.notify.error(Translator.trans('error.api.generic'))
            this.setProperty({ prop: 'isBusy', val: false })
          }
        }
      } else {
        dplan.notify.error(Translator.trans('error.statement.missing.segment.drafts'))
        this.setProperty({ prop: 'isBusy', val: false })
      }
    },

    /**
     *  Parse restored initText into ProseMirror document
     */
    refreshEditorContent () {
      const wrapper = document.createElement('div')

      wrapper.innerHTML = this.initText
      const parser = DOMParser.fromSchema(this.prosemirror.view.state.schema)
      const newDoc = parser.parse(wrapper, { preserveWhitespace: true })

      const newState = EditorState.create({
        doc: newDoc,
        plugins: this.prosemirror.view.state.plugins,
      })

      this.ignoreProsemirrorUpdates = true
      this.prosemirror.view.updateState(newState)
      const segmentMarks = Object.values(this.prosemirror.keyAccess.rangeTrackerKey.getState(this.prosemirror.view.state))

      this.syncSegmentMarkStatuses(segmentMarks)
      this.ignoreProsemirrorUpdates = false
    },

    /**
     * Applies changes from the current selection to create or modify a segmentMark.
     * Updates are handled by handleSegmentChanges callback, which persists changes locally.
     * Finally, saveSegmentsDrafts saves the updated segments and textualReference to the API.
     */
    save () {
      const validSegment = applySelectionChange(this.prosemirror.view, this.prosemirror.keyAccess.editStateTrackerKey, this.prosemirror.keyAccess.rangeTrackerKey)

      if (!validSegment) {
        return
      }

      this.disableEditMode()
      this.updateTextualReference()
      this.saveSegmentsDrafts(true)
      this.isSegmentDraftUpdated = true
      this.setCurrentTime()
    },

    scrollToSegment () {
      const segment = document.querySelector(`span[data-segment-id="${this.editingSegment.id}"`)
      const bodyRect = document.body.getBoundingClientRect().top
      const elementRect = segment.getBoundingClientRect().top
      const elementPosition = elementRect - bodyRect
      const offsetPosition = elementPosition - 100

      window.scrollTo({
        top: offsetPosition,
        behavior: 'smooth',
      })
    },

    setMaxRange (range) {
      this.maxRange = range
    },

    setSegmentMarkConfirmStatus (mark, segment) {
      const isConfirmed = segment.status === 'confirmed'

      if (mark.isConfirmed === isConfirmed) {
        return
      }

      setRange(this.prosemirror.view)(mark.from, mark.to, {
        segmentId: mark.segmentId,
        isConfirmed,
      })
    },

    setSegmentationStatus (status) {
      this.segmentationStatus = status
    },

    /**
     * Synchronizes segment confirmation state between the store and ProseMirror.
     *
     * If a segment has no `status` property (e.g. AI-generated segments), it is initialized from the corresponding ProseMirror mark.
     * Afterwards, the store becomes the source of truth and ProseMirror marks are
     * updated to match it.
     */
    syncSegmentMarkStatuses (segmentMarks) {
      const segmentsToUpdate = []
      const segmentsById = Object.fromEntries(
        this.segments.map(segment => [segment.id, segment]),
      )

      segmentMarks.forEach(mark => {
        const segment = segmentsById[mark.segmentId]

        if (!segment) {
          return
        }

        const updatedSegment = this.initializeSegmentStatus(segment, mark)

        if (updatedSegment !== segment) {
          segmentsToUpdate.push(updatedSegment)
          segmentsById[segment.id] = updatedSegment
        }

        this.setSegmentMarkConfirmStatus(mark, updatedSegment)
      })

      if (segmentsToUpdate.length) {
        this.locallyUpdateSegments(segmentsToUpdate)
      }
    },

    toggleSideBar (e) {
      if (this.editModeActive && e.keyCode === 27) {
        this.$refs.sideBar.reset()
      }
    },

    updateTextualReference () {
      const textualReference = this.extractHtmlWithSegmentMarks()

      /* Store the serialized HTML (with custom <segment-mark> annotations) in draftSegmentsList for future rehydration */
      this.setProperty({
        prop: 'initText',
        val: textualReference,
      })
    },

    updateSegments (updatedSegments) {
      const newSegments = mergeSegmentMarksAndSegments(updatedSegments, this.segments)

      this.locallyUpdateSegments(newSegments)
    },
  },

  created () {
    this.setProperty({ prop: 'statementId', val: this.statementId })
    this.setProperty({ prop: 'procedureId', val: this.procedureId })
  },

  mounted () {
    this.fetchAssignableUsers()
    this.fetchAvailablePlaces()

    // Add event listener to close sidebar on esc
    document.addEventListener('keydown', (e) => this.toggleSideBar(e))

    // Keep headerOffset in sync with the rendered header height (it changes when notifications toggle)
    this.headerHeight = this.$refs.header.getBoundingClientRect().height
    this.headerResizeObserver = new ResizeObserver(([entry]) => {
      this.headerHeight = entry.target.getBoundingClientRect().height
    })
    this.headerResizeObserver.observe(this.$refs.header)
  },

  beforeUnmount () {
    this.headerResizeObserver?.disconnect()
    this.headerResizeObserver = null
  },

  unmounted () {
    /**
     * Remove event listener when component is destroyed
     * This is necessary to prevent memory leaks
     */
    document.removeEventListener('keydown', (e) => this.toggleSideBar(e))
  },
}
</script>
