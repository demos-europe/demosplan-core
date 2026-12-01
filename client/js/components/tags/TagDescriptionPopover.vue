<license>
  (c) 2010-present DEMOS plan GmbH.

  This file is part of the package demosplan,
  for more information see the license file.

  All rights reserved
</license>

<template>
  <span class="inline-flex">
    <button
      ref="trigger"
      :aria-controls="isOpen ? panelId : null"
      :aria-expanded="isOpen.toString()"
      :aria-label="title"
      class="btn--blank o-link--default"
      data-cy="tagDescriptionPopover:trigger"
      aria-haspopup="dialog"
      type="button"
      @click="toggle"
    >
      <dp-icon
        aria-hidden="true"
        :icon="icon"
      />
    </button>

    <!-- Teleported to the body, so that the panel is not clipped by scroll containers of the tree list -->
    <teleport to="body">
      <dialog
        v-if="isOpen"
        :id="panelId"
        ref="panel"
        :aria-labelledby="`${panelId}:title`"
        :style="panelPosition"
        class="absolute z-flyout flex flex-col w-13 bg-surface rounded-md shadow-md text-left"
        data-cy="tagDescriptionPopover:panel"
        tabindex="-1"
        @keydown.esc.stop.prevent="closeAndFocusTrigger"
      >
        <div class="pl-4 pr-5 pt-4 pb-3">
          <h3
            :id="`${panelId}:title`"
            class="m-0 text-base font-semibold"
            v-text="title"
          />
          <button
            :aria-label="Translator.trans('close')"
            class="btn--blank o-link--default absolute right-2 top-2"
            data-cy="tagDescriptionPopover:close"
            type="button"
            @click="closeAndFocusTrigger"
          >
            <dp-icon
              aria-hidden="true"
              icon="xmark"
              size="large"
              weight="bold"
            />
          </button>
        </div>

        <div class="overflow-y-auto max-h-12 break-words whitespace-pre-line">
          <span class="block px-4 pb-4">
            {{ text }}
          </span>
        </div>
      </dialog>
    </teleport>
  </span>
</template>

<script>
import { DpIcon } from '@demos-europe/demosplan-ui'
import { v4 as uuid } from 'uuid'

// Distance between trigger and panel (in px)
const OFFSET = 4

export default {
  name: 'TagDescriptionPopover',

  components: {
    DpIcon,
  },

  props: {
    icon: {
      type: String,
      required: false,
      default: 'file-text',
    },

    text: {
      type: String,
      required: true,
    },

    title: {
      type: String,
      required: true,
    },
  },

  data () {
    return {
      isOpen: false,
      panelId: `tagDescriptionPopover-${uuid()}`,
      panelPosition: {},
    }
  },

  watch: {
    async isOpen (open) {
      if (!open) {
        this.removeListeners()

        return
      }

      await this.$nextTick()
      this.updatePosition()
      this.addListeners()
      // Wait until the position is rendered, otherwise the panel is still at the end of the body
      await this.$nextTick()
      /*
       * The panel is teleported away from the trigger, so keyboard and screen reader users are moved into it.
       * `preventScroll` keeps the page where it is, the panel opens next to the trigger anyway.
       */
      this.$refs.panel?.focus({ preventScroll: true })
    },
  },

  methods: {
    addListeners () {
      document.addEventListener('mousedown', this.handleClickOutside)
      // Scrolling needs no listener, the panel is positioned in page coordinates and moves with the page
      window.addEventListener('resize', this.updatePosition)
    },

    close () {
      this.isOpen = false
    },

    closeAndFocusTrigger () {
      this.close()
      this.$refs.trigger?.focus()
    },

    handleClickOutside (event) {
      const { panel, trigger } = this.$refs

      if (panel?.contains(event.target) || trigger?.contains(event.target)) {
        return
      }

      this.close()
    },

    removeListeners () {
      document.removeEventListener('mousedown', this.handleClickOutside)
      window.removeEventListener('resize', this.updatePosition)
    },

    toggle () {
      this.isOpen = !this.isOpen
    },

    /*
     * Always below the trigger and left-aligned to it, so the panel opens towards the bottom right.
     * Page coordinates (viewport position plus scroll offset) keep it attached to the trigger while scrolling.
     */
    updatePosition () {
      const { trigger } = this.$refs

      if (!trigger) {
        return
      }

      const triggerRect = trigger.getBoundingClientRect()
      const left = triggerRect.left + window.scrollX
      const top = triggerRect.bottom + OFFSET + window.scrollY

      this.panelPosition = {
        left: `${left}px`,
        top: `${top}px`,
      }
    },
  },

  beforeUnmount () {
    this.removeListeners()
  },
}
</script>
