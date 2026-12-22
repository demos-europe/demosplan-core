<license>
  (c) 2010-present DEMOS plan GmbH.

  This file is part of the package demosplan,
  for more information see the license file.

  All rights reserved
</license>

<template>
  <div
    :id="'tag_' + segment.id"
    class="card space-stack-xs"
    :class="{ 'highlighted': isHighlighted }"
    :style="{ top: offsetTop, left: (position * 5) + 'px', 'margin-top': (position * 5) + 'px' }"
    @focusin="$emit('focusin')"
    @focusout="$emit('focusout')"
    @mouseenter="$emit('mouseenter')"
    @mouseleave="$emit('mouseleave')"
  >
    <div class="flex items-center justify-between pr-1">
      <span class="text-muted mr-2">
        {{ Translator.trans('segment') }}
      </span>
      <dp-badge
        v-if="isAiSuggestion"
        :text="Translator.trans('ai.suggestion')"
        color="ai"
        icon="ai"
        icon-weight="fill"
        size="small"
      />
    </div>

    <div class="u-pr-0_25">
      <i
        :title="Translator.trans('tags')"
        class="fa fa-tag color--grey-light w-3 text-center"
      />
      <ul
        v-if="segment.tags.length > 0"
        class="o-list o-list--csv inline"
      >
        <li
          v-for="(tag, idx) in segment.tags"
          :key="idx"
          class="o-list__item break-words color--grey"
          v-text="tag.tagName"
        />
      </ul>
      <template v-else>
        ---
      </template>
    </div>

    <p
      v-if="segment.place.id"
      class="u-mb-0 u-pr-0_25"
    >
      <i
        :title="Translator.trans('workflow.place')"
        class="fa fa-map-marker w-3 text-center color--grey-light"
      />
      <span class="color--grey">
        {{ placeName }}
      </span>
    </p>

    <p
      v-if="segment.assigneeId"
      class="u-mb-0 u-pr-0_25"
    >
      <i
        :title="Translator.trans('assigned.to')"
        class="fa fa-user w-3 text-center color--grey-light"
      />
      <span class="color--grey">
        {{ assigneeName }}
      </span>
    </p>

    <dp-button
      :class="{ 'mr-1': isFocused }"
      hide-text
      icon="edit"
      :text="Translator.trans('segment.edit')"
      variant="subtle"
      @blur="isFocused = false"
      @click="$emit('segment:edit', segment.id)"
      @focus="isFocused = !isMouseEvent"
      @mousedown="isMouseEvent = true"
    />
    <addon-wrapper
      :addon-props="{
        class: 'mt-1',
        segmentStatus: segment.status ? segment.status : 'not confirmed'
      }"
      class="inline-block"
      hook-name="split.statement.buttons"
      @segment:confirm="$emit('segment:confirm', segment.id)"
    />
    <dp-button
      :class="{ 'ml-1': isFocused }"
      hide-text
      icon="delete"
      :text="Translator.trans('selection.tags.discard')"
      variant="subtle"
      @blur="isFocused = false"
      @click="$emit('segment:delete', segment.id)"
      @focus="isFocused = !isMouseEvent"
      @mousedown="isMouseEvent = true"
    />
  </div>
</template>

<script>
import { DpBadge, DpButton } from '@demos-europe/demosplan-ui'
import AddonWrapper from '@DpJs/components/addon/AddonWrapper.vue'
import { mapGetters } from 'vuex'

export default {
  name: 'CardPaneCard',

  components: {
    AddonWrapper,
    DpBadge,
    DpButton,
  },

  props: {
    /**
     * To calculate the max-height of the sideBar, the offset from top is needed - which may differ
     * depending on how much space is occupied by the header.
     */
    offset: {
      type: Number,
      required: true,
    },

    segment: {
      type: Object,
      required: false,
      default: () => ({}),
    },
  },

  emits: [
    'card:checkOverlap',
    'focusin',
    'focusout',
    'mouseenter',
    'mouseleave',
    'segment:confirm',
    'segment:delete',
    'segment:edit',
  ],

  data () {
    return {
      isFocused: false,
      isMouseEvent: false,
      offsetTop: 0,
      position: 0,
    }
  },

  computed: {
    ...mapGetters('SplitStatement', [
      'assignableUsers',
      'availablePlaces',
      'currentlyHighlightedSegmentId',
      'editingSegmentId',
      'editModeActive',
    ]),

    assigneeName () {
      const assignee = this.assignableUsers.find(user => user.id === this.segment.assigneeId)

      return assignee ? assignee.name : ''
    },

    isAiSuggestion () {
      return hasPermission('feature_ai_generated_draft_segments') && this.segment.status !== 'confirmed'
    },

    isHighlighted () {
      return this.editModeActive ? this.editingSegmentId === this.segment.id : this.currentlyHighlightedSegmentId === this.segment.id
    },

    placeName () {
      const place = this.availablePlaces.find(place => place.id === this.segment.place.id)

      return place ? place.name : ''
    },
  },

  methods: {
    calculateCardPosition () {
      const segmentEl = document.querySelector(`#editor [data-segment-id="${this.segment.id}"]`)

      if (segmentEl) {
        const mainOffset = document.querySelector('div.ProseMirror').getBoundingClientRect().top
        const segmentOffset = segmentEl.getBoundingClientRect().top

        this.offsetTop = segmentOffset - mainOffset + 'px'
      }

      this.$emit('card:checkOverlap')
    },
  },

  mounted () {
    this.calculateCardPosition()
    window.addEventListener('resize', () => {
      this.$nextTick(() => this.calculateCardPosition())
    })

    window.addEventListener('scroll', () => {
      const segmentSpans = Array.from(document.querySelectorAll(`#editor [data-segment-id="${this.segment.id}"]`))

      if (segmentSpans.length === 0) {
        return
      }

      const firstSpan = segmentSpans[0]
      const lastSpan = segmentSpans[segmentSpans.length - 1]

      const top = firstSpan.getBoundingClientRect().top
      const bottom = lastSpan.getBoundingClientRect().bottom
      const threshold = this.offset + 5

      if (top < threshold && bottom > threshold) {
        const mainOffset = document.querySelector('div.ProseMirror').getBoundingClientRect().top

        /*
         * Pin the card right below the sticky header. Like in calculateCardPosition(),
         * the position is relative to the editor, so it also works while the editor
         * has not yet been scrolled past the top of the viewport.
         */
        this.offsetTop = this.offset - mainOffset + 'px'
        this.$emit('card:checkOverlap')
      } else {
        this.calculateCardPosition()
      }
    })
  },
}

</script>
