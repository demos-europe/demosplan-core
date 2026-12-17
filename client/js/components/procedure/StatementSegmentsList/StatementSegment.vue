<license>
  (c) 2010-present DEMOS plan GmbH.

  This file is part of the package demosplan,
  for more information see the license file.

  All rights reserved
</license>

<template>
  <div
    :id="`segment_${segment.id}`"
    ref="statementSegment"
    class="segment-list-row bg-surface"
    :class="{
      'segment-list-row--assigned border border-neutral border-l-4 border-l-interactive': isAssignedToMe && !isLocked,
      'fullscreen': isFullscreen,
      'rounded-lg': !isFullscreen
    }"
    @mouseenter="isHover = true"
    @mouseleave="isHover = false"
  >
    <div class="flex flex-col justify-start pt-2 pl-2">
      <!-- Negative margins align the id with the segment text and the claim/lock icons; no bottom offset, so the buttons are not clicked by mistake -->
      <dp-popover
        :aria-label="`#${segment.attributes.externId} ${Translator.trans('details.show')}`"
        :panel-label="`${Translator.trans('segment')} ${segment.attributes.externId}`"
        class="-mt-[4px] -ml-[6px] self-start whitespace-nowrap text-base!"
        variant="subtle"
        @focus="prefetchCustomFields"
        @pointerenter="prefetchCustomFields"
      >
        <template v-slot:trigger>
          #{{ segment.attributes.externId }}
        </template>
        <div class="w-[400px] max-w-full">
          <div class="p-3">
            <p class="mb-1 font-semibold">
              {{ Translator.trans('segment') }} {{ segment.attributes.externId }}
            </p>
            <dl class="mb-0 grid grid-cols-[2fr_3fr] gap-x-3 gap-y-0.5">
              <template v-if="segment.relationships.place">
                <dt class="text-muted">
                  {{ Translator.trans('workflow.place') }}
                </dt>
                <dd class="ml-0">
                  {{ segmentPlace.name }}
                </dd>
              </template>
              <template v-if="assignee.name !== ''">
                <dt class="text-muted">
                  {{ Translator.trans('assignee') }}
                </dt>
                <dd class="ml-0">
                  {{ assignee.name }}
                </dd>
              </template>
            </dl>
          </div>

          <div class="border-t border-neutral-light-3 p-3">
            <dl class="mb-0 grid grid-cols-[2fr_3fr] gap-x-3">
              <dt class="text-muted">
                {{ Translator.trans('tags') }}
              </dt>
              <!-- Receives the focus once the "show more" button is gone -->
              <dd
                ref="tagList"
                class="ml-0 flex flex-wrap items-center gap-1 outline-none"
                tabindex="-1"
              >
                <template v-if="segmentTags.length">
                  <dp-badge
                    v-for="tag in visibleTags"
                    :key="tag.id"
                    :text="tag.attributes.title"
                    color="default"
                    size="small"
                  />
                  <button
                    v-if="hiddenTagsCount > 0"
                    class="rounded-sm text-sm text-interactive hover:text-interactive-hover hover:underline"
                    type="button"
                    @click="showAllTags"
                  >
                    {{ Translator.trans('tags.show.more', { count: hiddenTagsCount }) }}
                  </button>
                </template>
                <template v-else>
                  –
                </template>
              </dd>
            </dl>

            <custom-fields-list
              v-if="hasPermission('field_segments_custom_fields')"
              v-slot:default="{ fieldsWithDefinitions }"
              :definition-source-id="procedureId"
              :resource-id="segment.id"
              :show-loading="false"
              :show-title="false"
              mode="readonly"
              resource-type="StatementSegment"
              source-entity="PROCEDURE"
              target-entity="SEGMENT"
              title-class=""
            >
              <div
                v-if="fieldsWithDefinitions.some(({ definition }) => definition)"
                class="mt-3 border-t border-neutral-light-3 pt-3"
              >
                <p class="mb-1 font-semibold text-muted">
                  {{ Translator.trans('custom.fields.collection') }}
                </p>
                <dl class="mb-0 grid grid-cols-[2fr_3fr] gap-x-3 gap-y-0.5">
                  <template
                    v-for="{ field, definition } in fieldsWithDefinitions"
                    :key="field.id"
                  >
                    <template v-if="definition">
                      <dt class="text-muted">
                        {{ definition.attributes.name }}
                      </dt>
                      <dd class="ml-0">
                        {{ resolveCustomFieldLabels(definition, field.value).join(', ') }}
                      </dd>
                    </template>
                  </template>
                </dl>
              </div>
            </custom-fields-list>
          </div>
        </div>
      </dp-popover>

      <div
        v-if="isLocked"
        class="flex items-center space-x-1 mt-1.5 mr-2"
      >
        <dp-button
          v-if="hasPermission('feature_administrate_segment_lock')"
          :text="lockTooltipText"
          icon="prohibit"
          icon-weight="fill"
          variant="subtle"
          hide-text
          @click="$emit('unlock', segment)"
        />
        <dp-tooltip
          v-else
          :text="lockTooltipText"
        >
          <dp-icon
            class="text-interactive ml-0.5"
            icon="prohibit"
            size="small"
            weight="fill"
          />
        </dp-tooltip>
        <dp-badge
          class="inline-flex items-center leading-none py-1"
          color="info"
          size="small"
          :text="Translator.trans('segment.locked')"
        />
      </div>
      <dp-claim
        v-else
        class="ml-[5px] mt-1.5 self-start"
        entity-type="segment"
        :assigned-id="assignee.id || ''"
        :assigned-name="assignee.name || ''"
        :assigned-organisation="assignee.orgaName || ''"
        :current-user-id="currentUserId"
        :current-user-name="currentUserName"
        :is-loading="claimLoading"
        @click="toggleClaimSegment"
      />
    </div>
    <text-content-renderer
      class="py-2 overflow-word-break c-styled-html"
      :text="visibleSegmentText"
    />
    <div class="py-2 flex items-center justify-center">
      <button
        v-if="!isFullscreen"
        class="segment-list-toggle-button btn--blank"
        :class="{'reverse': !isCollapsed}"
        :aria-label="Translator.trans('aria.expand')"
        @click="isCollapsed = !isCollapsed"
      >
        <i
          class="fa fa-arrow-up"
          aria-hidden="true"
        />
        <i
          class="fa fa-arrow-down"
          aria-hidden="true"
        />
      </button>
    </div>
    <div class="py-2 overflow-word-break">
      <image-modal
        ref="imageModal"
        data-cy="recommendation:imgModal"
      />
      <div
        v-if="isAssignedToMe === false"
        ref="recommendationContainer"
        v-cleanhtml="visibleRecommendation || Translator.trans('segment.recommendation.none')"
        :class="{ 'color--grey': visibleRecommendation === '' }"
        :title="visibleRecommendation ? Translator.trans('explanation.segment.claim.to.edit.recommendation') : Translator.trans('explanation.segment.claim.to.add.recommendation')"
      />
      <div v-else-if="isAssignedToMe && isEditing === false">
        <div
          v-if="visibleRecommendation !== ''"
          ref="recommendationContainer"
          v-cleanhtml="visibleRecommendation"
          class="mb-2"
        />
      </div>
      <div v-else>
        <dp-loading
          v-if="recommendationEmbeddedLoading"
          class="mb-2"
          data-cy="segmentEditor:loading"
        />
        <dp-editor
          v-else
          ref="editor"
          class="mb-2"
          editor-id="recommendationText"
          :get-boilerplate-title="getBoilerplateTitle"
          :on-unlink-request="handleUnlinkRequest"
          :routes="{
            getFileByHash: (hash) => Routing.generate('core_file_procedure', { procedureId: procedureId, hash: hash })
          }"
          :toolbar-items="{
            boilerplate: canLinkBoilerplate,
            fullscreenButton: false,
            imageButton: true,
            linkButton: true
          }"
          :tus-endpoint="dplan.paths.tusEndpoint"
          :value="recommendationForEditor"
          @input="updateRecommendation"
        >
          <template v-slot:modal="modalProps">
            <dp-boiler-plate-modal
              v-if="hasPermission('area_admin_boilerplates')"
              ref="boilerPlateModal"
              boiler-plate-type="consideration"
              editor-id="recommendationText"
              :procedure-id="procedureId"
              :preview-segment-id="segment.id"
              @closed="modalProps.focusEditor"
              @insert="(text, boilerplateId) => insertBoilerplateText(text, boilerplateId, modalProps.insertBoilerplate, modalProps.handleInsertText)"
            />
            <recommendation-modal
              ref="recommendationModal"
              :procedure-id="procedureId"
              :segment-data-loaded="true"
              :segment-id="segment.id"
              @addons:loaded="hasRecommendationTabs = true"
              @recommendation:insert="closeRecommendationModalAfterInsert"
            />
          </template>
          <template v-slot:button>
            <button
              v-if="hasPermission('area_admin_boilerplates')"
              v-tooltip="Translator.trans('boilerplate.insert')"
              :class="prefixClass('menubar__button')"
              data-cy="segmentEditor:boilerplate"
              type="button"
              @click.stop="openBoilerPlate"
            >
              <i :class="prefixClass('fa fa-puzzle-piece')" />
            </button>
            <button
              v-if="hasRecommendationTabs"
              v-tooltip="Translator.trans('segment.recommendation.insert.similar')"
              :class="prefixClass('menubar__button')"
              data-cy="segmentEditor:similarRecommendation"
              type="button"
              @click.stop="toggleRecommendationModal"
            >
              <i :class="prefixClass('fa fa-lightbulb-o')" />
            </button>
          </template>
        </dp-editor>
        <dp-confirm-dialog
          ref="unlinkBoilerplateDialog"
          data-cy="unlinkBoilerplate"
          :confirm-button-text="Translator.trans('boilerplate.link.dissolve')"
          :header="Translator.trans('boilerplate.link.dissolve')"
          :message="unlinkBoilerplateConfirmMessage"
        />
      </div>
      <div
        v-if="hasPermission('feature_enable_recommendation_versions') && recommendationVersionNumber"
        class="mb-2"
      >
        <span class="text-neutral-dark-1">
          {{ `${Translator.trans('version')}: ${recommendationVersionNumber}` }}
        </span>
      </div>
      <div
        v-if="isAssignedToMe && !isLocked"
        class="bg-surface flex flex-col gap-3 p-3 rounded-sm shadow-sm"
      >
        <segment-tags
          :segment-id="segment.id"
          :tags="segmentTags"
          @update="updateSegmentTags"
        />
        <dp-checkbox
          :id="'showWorkflowFields_' + segment.id"
          v-model="showWorkflowFields"
          :label="{
            bold: true,
            text: Translator.trans('workflow.change.assignee.place')
          }"
        />
        <div v-if="showWorkflowFields">
          <dp-label
            class="mb-0.5 mt-2"
            :text="Translator.trans('assignee')"
            :bold="false"
            for="assignableUsersSegment"
          />
          <dp-multiselect
            id="assignableUsersSegment"
            v-model="selectedAssignee"
            :options="assignableUsers"
            class="w-full"
            label="name"
            track-by="id"
          />
          <dp-label
            :text="Translator.trans('workflow.place')"
            :bold="false"
            class="mb-0.5 mt-2"
            for="segmentPlace"
          />
          <dp-multiselect
            id="segmentPlace"
            v-model="selectedPlace"
            :allow-empty="false"
            class="w-full"
            label="name"
            :options="places"
            :sub-slots="['option', 'singleLabel', 'tag']"
            track-by="id"
          >
            <template v-slot:option="{ props }">
              <div
                v-for="prop in props"
                :key="prop.id"
                v-tooltip="prop.description"
              >
                {{ prop.name }}
                <dp-contextual-help
                  v-if="prop.solved"
                  class="float-right color--grey"
                  icon="check"
                  size="small"
                  :text="Translator.trans('statement.solved.description')"
                />
              </div>
            </template>
            <template v-slot:singleLabel="{ props }">
              <div
                v-for="prop in props"
                :key="prop.id"
                v-tooltip="prop.description"
              >
                {{ prop.name }}
                <dp-contextual-help
                  v-if="prop.solved"
                  class="float-right color--grey mt-0.5"
                  icon="check"
                  size="small"
                  :text="Translator.trans('statement.solved.description')"
                />
              </div>
            </template>
          </dp-multiselect>
          <dp-inline-notification
            v-if="showLockWithoutRecommendationHint"
            :message="Translator.trans('segment.recommendation.none.lock.hint')"
            class="mt-2"
            data-cy="statementSegment:lockWithoutRecommendationHint"
            type="info"
          />
        </div>

        <dp-checkbox
          v-if="hasPermission('field_segments_custom_fields') || hasPermission('field_statement_deadline')"
          :id="`showAdditionalFields_${segment.id}`"
          v-model="showAdditionalFields"
          :label="{
            bold: true,
            text: Translator.trans('fields.more.edit')
          }"
        />
        <div v-if="showAdditionalFields">
          <dp-datepicker
            v-if="hasPermission('field_statement_deadline')"
            :id="`deadline_${segment.id}`"
            class="mt-2"
            data-cy="statementSegment:deadline"
            :label="{
              text: Translator.trans('deadline.processing.until')
            }"
            :model-value="formattedDeadline"
            @update:model-value="value => handleDeadlineUpdate(value)"
          />

          <custom-fields-list
            v-if="hasPermission('field_segments_custom_fields')"
            v-slot:default="{ fieldsWithDefinitions }"
            :definition-source-id="procedureId"
            :resource-id="segment.id"
            :show-empty="true"
            :show-title="false"
            mode="editable"
            resource-type="StatementSegment"
            source-entity="PROCEDURE"
            target-entity="SEGMENT"
            class="mt-2"
            @loaded="onCustomFieldsLoaded"
          >
            <div
              v-for="{ field, definition } in fieldsWithDefinitions"
              :key="field.id"
              class="mt-2 first:mt-0"
            >
              <dp-label
                :bold="false"
                :for="`custom-field-${field.id}`"
                :text="definition?.attributes?.name || ''"
                class="mb-0.5"
              />
              <custom-field
                :definition="definition"
                :field-data="{ id: field.id, value: customFieldValueForId(field.id) }"
                :resource-id="segment.id"
                :show-label="false"
                mode="editable"
                resource-type="StatementSegment"
                @update:value="newValue => onCustomFieldValueUpdate({ fieldId: field.id, value: newValue })"
              />
            </div>
          </custom-fields-list>
        </div>
      </div>
      <dp-button-row
        v-if="shouldShowButtonRow"
        :busy="isSaving"
        class="mt-3"
        :disabled="!hasUnsavedChanges || isSaving"
        primary
        secondary
        @primary-action="save"
        @secondary-action="abort"
      />
    </div>
    <div class="py-2 text-right px-2">
      <div
        class="segment-list-toolbar bg-surface-medium"
      >
        <button
          v-tooltip="{
            container: `#segment_${segment.id}`,
            content: Translator.trans('editor.fullscreen')
          }"
          class="segment-list-toolbar__button btn--blank"
          data-cy="editorFullscreen"
          :aria-label="Translator.trans('editor.fullscreen')"
          @click="isFullscreen = !isFullscreen"
        >
          <dp-icon
            class="inline-block"
            :icon="isFullscreen ? 'compress' : 'expand'"
            aria-hidden="true"
          />
        </button>

        <button
          v-if="isAssignedToMe && !isLocked"
          v-tooltip="{
            container: `#segment_${segment.id}`,
            content: Translator.trans('edit')
          }"
          class="segment-list-toolbar__button btn--blank"
          :class="{ 'is-active' : isEditing}"
          data-cy="segmentEdit"
          :aria-label="Translator.trans('edit')"
          @click="startEditing"
        >
          <i
            class="fa fa-pencil"
            aria-hidden="true"
          />
        </button>

        <button
          v-tooltip="{
            container: `#segment_${segment.id}`,
            content: Translator.trans('history')
          }"
          class="segment-list-toolbar__button btn--blank"
          :class="{ 'is-active' : slidebar.showTab === 'history' && slidebar.segmentId === segment.id }"
          type="button"
          :aria-label="Translator.trans('history')"
          data-cy="segmentVersionHistory"
          @click.prevent="showSegmentVersionHistory"
        >
          <dp-icon
            class="inline-block"
            icon="history"
          />
        </button>

        <button
          v-if="hasPermission('feature_segment_send_via_mail')"
          v-tooltip="{
            container: `#segment_${segment.id}`,
            content: Translator.trans('segment.send.via.email')
          }"
          class="segment-list-toolbar__button btn--blank"
          :class="{ 'is-active' : slidebar.showTab === 'sendViaMail' && slidebar.segmentId === segment.id }"
          type="button"
          :aria-label="Translator.trans('segment.send.via.email')"
          data-cy="segmentSendViaMail"
          @click.prevent="showSendViaMail"
        >
          <dp-icon
            class="inline-block"
            icon="mail"
          />
        </button>

        <button
          v-if="hasPermission('feature_segment_comment_list_on_segment')"
          v-tooltip="{
            container: `#segment_${segment.id}`,
            content: Translator.trans('comments')
          }"
          class="segment-list-toolbar__button btn--blank"
          :class="{ 'is-active' : slidebar.showTab === 'comments' && slidebar.segmentId === segment.id }"
          type="button"
          :aria-label="Translator.trans('comments')"
          data-cy="segmentComments"
          @click.prevent="showComments"
        >
          <i
            class="fa fa-comment-o"
            aria-hidden="true"
          />
          <span
            v-if="commentCount > 0"
            class="segment-list-toolbar__badge o-badge--darker block absolute ml-4 -mt-4"
          >
            {{ commentCount }}
          </span>
        </button>
        <button
          v-if="hasPermission('feature_segment_polygon_read')"
          v-tooltip="{
            container: `#segment_${segment.id}`,
            content: Translator.trans('public.participation.relation')
          }"
          class="segment-list-toolbar__button btn--blank"
          :class="{ 'is-active' : slidebar.showTab === 'map' && slidebar.segmentId === segment.id }"
          type="button"
          :aria-label="Translator.trans('public.participation.relation')"
          data-cy="segmentMap"
          @click.prevent="showMap"
        >
          <dp-icon
            class="mx-auto"
            icon="map-pin"
            :weight="hasPolygonFeatures() ? 'fill' : 'regular'"
          />
        </button>
      </div>
    </div>
  </div>
</template>

<script>
import {
  CleanHtml,
  dpApi,
  DpBadge,
  DpButton,
  DpButtonRow,
  DpCheckbox,
  DpConfirmDialog,
  DpContextualHelp,
  DpDatepicker,
  DpIcon,
  DpInlineNotification,
  DpLabel,
  DpLoading,
  DpMultiselect,
  DpPopover,
  DpTooltip,
  formatDate,
  prefixClassMixin,
  reformatDateString,
  sortAlphabetically,
  Tooltip,
} from '@demos-europe/demosplan-ui'
import { embedBoilerplateContent, stripBoilerplateContent } from './utils/boilerplateTagContent'
import { mapActions, mapMutations, mapState } from 'vuex'
import CustomField from '@DpJs/components/customFields/CustomField.vue'
import CustomFieldsList from '@DpJs/components/customFields/CustomFieldsList.vue'
import { defineAsyncComponent } from 'vue'
import DpBoilerPlateModal from '@DpJs/components/statement/DpBoilerPlateModal.vue'
import DpClaim from '@DpJs/components/statement/DpClaim.vue'
import ImageModal from '@DpJs/components/shared/ImageModal.vue'
import { isEmptyHtml } from '@DpJs/lib/shared/isEmptyHtml'
import RecommendationModal from '../Shared/RecommendationModal.vue'
import { resolveCustomFieldLabels } from '@DpJs/lib/shared/resolveCustomFieldLabels'
import SegmentTags from './SegmentTags.vue'
import TextContentRenderer from '@DpJs/components/shared/TextContentRenderer.vue'
import { useCustomFields } from '@DpJs/composables/useCustomFields'
import { useUnsavedChangesGuard } from '@DpJs/composables/useUnsavedChangesGuard'

// More tags make the popover too tall, the rest is shown on demand
const MAX_VISIBLE_TAGS = 3

export default {
  name: 'StatementSegment',

  inject: ['procedureId'],

  components: {
    CustomField,
    CustomFieldsList,
    DpBoilerPlateModal,
    DpBadge,
    DpButton,
    DpButtonRow,
    DpCheckbox,
    DpConfirmDialog,
    DpContextualHelp,
    DpClaim,
    DpDatepicker,
    DpEditor: defineAsyncComponent(async () => {
      const { DpEditor } = await import('@demos-europe/demosplan-ui')

      return DpEditor
    }),
    DpIcon,
    DpInlineNotification,
    DpLabel,
    DpLoading,
    DpMultiselect,
    DpPopover,
    DpTooltip,
    ImageModal,
    RecommendationModal,
    SegmentTags,
    TextContentRenderer,
  },

  directives: {
    cleanhtml: CleanHtml,
    tooltip: Tooltip,
  },

  mixins: [prefixClassMixin],

  setup () {
    const { init, cleanup } = useUnsavedChangesGuard()

    return {
      initUnsavedChangesGuard: init,
      cleanupUnsavedChangesGuard: cleanup,
      resolveCustomFieldLabels,
    }
  },

  props: {
    currentUserFirstName: {
      required: false,
      type: String,
      default: '',
    },

    currentUserId: {
      required: true,
      type: String,
    },

    currentUserLastName: {
      required: false,
      type: String,
      default: '',
    },

    currentUserOrga: {
      type: String,
      required: false,
      default: '',
    },

    segment: {
      required: true,
      type: Object,
    },

    statementId: {
      required: true,
      type: String,
    },
  },

  emits: ['unlock'],

  data () {
    return {
      areAllTagsShown: false,
      claimLoading: false,
      customFieldValues: [],
      currentUserName: this.currentUserFirstName + ' ' + this.currentUserLastName,
      hasRecommendationTabs: false,
      initialCustomFieldValues: [],
      isCollapsed: !(this.segment.relationships?.assignee?.data && this.segment.relationships.assignee.data.id === this.currentUserId),
      isEditing: false,
      isFullscreen: false,
      isSaving: false,
      lockedBeforeSave: false,
      pendingUnlink: null,
      /*
       * The active unlink-undo toast's stored message, so a subsequent editor change can
       * dismiss it before its timer runs out — see updateRecommendation.
       */
      pendingUnlinkToast: null,
      /*
       * Tag-form recommendation text (see boilerplateTagContent.js), fetched lazily once
       * editing starts — null until then, so recommendationForEditor knows not to render yet.
       */
      recommendationEmbedded: null,
      recommendationEmbeddedLoading: false,
      selectedAssignee: {},
      selectedPlace: { id: '', type: 'Place' },
      showAdditionalFields: false,
      showWorkflowFields: true,
    }
  },

  computed: {
    ...mapState('AssignableUser', {
      assignableUserItems: 'items',
    }),

    ...mapState('Boilerplates', ['boilerplates', 'getBoilerplatesRequestFired']),

    ...mapState('Place', {
      placeItems: 'items',
    }),

    ...mapState('RecommendationVersion', {
      recommendationVersions: 'items',
    }),

    ...mapState('SegmentSlidebar', [
      'slidebar',
    ]),

    ...mapState('StatementSegment', {
      initialSegments: 'initial',
      segmentItems: 'items',
    }),

    ...mapState('Tag', {
      tagsItems: 'items',
    }),

    assignableUsers () {
      const assigneeOptions = Object.values({ ...this.assignableUserItems })
        .map(assignableUser => {
          return {
            name: assignableUser.attributes.firstname + ' ' + assignableUser.attributes.lastname,
            id: assignableUser.id,
          }
        })

      assigneeOptions.unshift(this.getUnassignedAssignee())

      return assigneeOptions
    },

    assignee () {
      if (this.segment?.relationships?.assignee?.data?.id && this.segment.relationships.assignee.data.id !== '') {
        const assignee = this.assignableUserItems[this.segment.relationships.assignee.data.id]
        const name = `${assignee.attributes.firstname} ${assignee.attributes.lastname}`
        const orga = assignee?.rel ? assignee.rel('orga') : ''

        return { id: this.segment.relationships.assignee.data.id, name, orgaName: orga ? orga.attributes.name : '' }
      } else {
        return { id: '', name: '', orgaName: '' }
      }
    },

    /**
     * Gates the whole boilerplate-linking feature. Used both to register the editor extension
     * and to decide whether inserted text gets wrapped in a linked node — those two must
     * always agree: writing the wrapper while the extension is absent means ProseMirror drops
     * the unknown markup on load and the next save discards the link for good.
     */
    canLinkBoilerplate () {
      return hasPermission('feature_boilerplate_usage_list')
    },

    commentCount () {
      return this.segment.relationships.comments?.data?.length || 0
    },

    formattedDeadline () {
      const deadline = this.segment?.attributes?.deadline

      return deadline ? formatDate(deadline) : ''
    },

    hasCustomFieldChanges () {
      if (this.customFieldValues.length !== this.initialCustomFieldValues.length) {
        return true
      }

      const initialFieldsById = Object.fromEntries(
        this.initialCustomFieldValues.map(field => [field.id, field]),
      )

      return this.customFieldValues.some((currentField) => {
        const initialField = initialFieldsById[currentField.id]

        if (!initialField) {
          return true
        }

        // For multiSelect fields, the value is an array - compare by content, not reference
        if (Array.isArray(currentField.value) && Array.isArray(initialField.value)) {
          if (currentField.value.length !== initialField.value.length) {
            return true
          }

          const sortedCurrent = [...currentField.value].sort((a, b) => String(a).localeCompare(String(b)))
          const sortedInitial = [...initialField.value].sort((a, b) => String(a).localeCompare(String(b)))

          return sortedCurrent.some((val, idx) => val !== sortedInitial[idx])
        }

        // For singleSelect and text fields, compare primitives directly
        return currentField.value !== initialField.value
      })
    },

    /**
     * Required by useUnsavedChangesGuard composable
     */
    hasUnsavedChanges () {
      if (!this.segment?.id) {
        return false
      }

      const initialSegment = this.initialSegments?.[this.segment.id]

      if (!initialSegment) {
        return false
      }

      const hasRecommendationChanges = initialSegment.attributes.recommendation !== this.segment.attributes.recommendation
      const hasDeadlineChanges = initialSegment.attributes.deadline !== this.segment.attributes.deadline
      const hasPlaceChanges = initialSegment.relationships?.place?.data?.id !== this.selectedPlace.id

      const initialAssigneeId = initialSegment.relationships?.assignee?.data?.id || null
      const currentAssigneeId = (this.selectedAssignee?.id && this.selectedAssignee.id !== 'noAssigneeId') ? this.selectedAssignee.id : null
      const hasAssigneeChanges = initialAssigneeId !== currentAssigneeId

      const initialTagIds = (initialSegment.relationships?.tags?.data || []).map(tag => tag.id).sort()
      const currentTagIds = (this.segment.relationships?.tags?.data || []).map(tag => tag.id).sort()
      const hasTagChanges = JSON.stringify(initialTagIds) !== JSON.stringify(currentTagIds)

      return (
        hasRecommendationChanges ||
        hasDeadlineChanges ||
        hasPlaceChanges ||
        hasAssigneeChanges ||
        hasTagChanges ||
        this.hasCustomFieldChanges
      )
    },

    isAssignedToMe () {
      return this.assignee.id === this.currentUserId
    },

    isLocked () {
      if (this.isSaving) {
        return this.lockedBeforeSave
      }

      const placeId = this.segment.relationships?.place?.data?.id

      return !!this.placeItems[placeId]?.attributes?.locked
    },

    showLockWithoutRecommendationHint () {
      // With linked boilerplates, the stored text has empty tags; the editor content has them filled in
      const isEditorContentReady = this.canLinkBoilerplate && this.recommendationEmbedded !== null && !this.recommendationEmbeddedLoading
      const recommendation = isEditorContentReady ? this.recommendationForEditor : this.segment.attributes.recommendation

      return !!this.selectedPlace.locked && isEmptyHtml(recommendation)
    },

    lockTooltipText () {
      return hasPermission('feature_administrate_segment_lock') ?
        Translator.trans('segment.unlock.click.hint') :
        Translator.trans('segment.lock.hint')
    },

    places () {
      return Object.values(this.placeItems)
        .map(place => {
          return {
            ...place.attributes,
            id: place.id,
            type: place.type,
          }
        })
    },

    recommendationVersionNumber () {
      const currentVersionId = this.segment.relationships.recommendationVersions?.data?.[0]?.id

      if (!currentVersionId) {
        return ''
      }

      const versionNumber = this.recommendationVersions[currentVersionId]?.attributes?.versionNumber

      return versionNumber ?
        String(versionNumber).padStart(3, '0') :
        ''
    },

    hiddenTagsCount () {
      return this.areAllTagsShown ? 0 : Math.max(this.segmentTags.length - MAX_VISIBLE_TAGS, 0)
    },

    segmentPlace () {
      return this.segment.relationships.place ?
        this.places.find(place => place.id === this.segment.relationships.place.data.id) :
        {}
    },

    segmentTags () {
      const ids = this.segment.relationships?.tags?.data?.map(ref => ref.id) || []
      const included = this.segment.hasRelationship('tags') ? Object.values(this.segment.rel('tags')).filter(Boolean) : []

      return sortAlphabetically(
        ids
          .map(id => included.find(tag => tag.id === id) || this.tagsItems[id])
          .filter(Boolean),
        'attributes.title',
      )
    },

    shouldShowButtonRow () {
      return this.isAssignedToMe && !this.isLocked
    },

    visibleTags () {
      return this.areAllTagsShown ? this.segmentTags : this.segmentTags.slice(0, MAX_VISIBLE_TAGS)
    },

    /**
     * Falls back to the generic word for "boilerplate" when the title can't be resolved
     * (getBoilerplateTitle returns '' — the boilerplate may have been deleted since linking).
     */
    unlinkBoilerplateConfirmMessage () {
      const title = this.pendingUnlink?.title || Translator.trans('boilerplate')

      return Translator.trans('boilerplate.link.dissolve.confirm', { title })
    },

    /**
     * The recommendation text for the editor's `:value`. Without the permission, this is
     * unchanged from before — the plain substituted text. With it, boilerplate tags in the
     * fetched recommendationEmbedded get their current content filled in (see
     * boilerplateTagContent.js), so linked boilerplates render as their own node in the
     * editor instead of as plain, unrecognized text.
     *
     * `visibleRecommendation` below stays on `segment.attributes.recommendation` — the
     * read-only view must keep showing the plain substituted text regardless of this.
     */
    recommendationForEditor () {
      if (!this.canLinkBoilerplate) {
        return this.segment.attributes.recommendation
      }

      if (this.recommendationEmbedded === null) {
        return ''
      }

      return embedBoilerplateContent(this.recommendationEmbedded, this.boilerplates)
    },

    visibleRecommendation () {
      const shortText = this.segment.attributes.recommendation.length > 40 ? this.segment.attributes.recommendation.slice(0, 40) + '...' : this.segment.attributes.recommendation

      return this.isCollapsed ? shortText : this.segment.attributes.recommendation
    },

    visibleSegmentText () {
      const shortText = this.segment.attributes.text.length > 40 ? this.segment.attributes.text.slice(0, 40) + '...' : this.segment.attributes.text

      return this.isCollapsed ? shortText : this.segment.attributes.text
    },
  },

  watch: {
    isCollapsed: {
      handler (newVal) {
        if (!newVal) {
          this.$nextTick(() => {
            if (this.$refs.recommendationContainer) {
              this.$refs.imageModal.addClickListener(this.$refs.recommendationContainer.querySelectorAll('img'))
            }
          })
        }
      },
      deep: false, // Set default for migrating purpose. To know this occurrence is checked
      immediate: true, // This ensures the handler is executed immediately after the component is created
    },

    showAdditionalFields (newVal) {
      // Check if fields are hidden and if this is a "hide fields after save", in which case the deadline value should not be reverted
      if (!newVal && !this.isSaving) {
        this.revertAdditionalFields()
      }
    },

    showWorkflowFields (newVal) {
      if (!newVal) {
        this.revertWorkflowFields()
      }
    },
  },

  methods: {
    ...mapActions('Boilerplates', [
      'getBoilerPlates',
    ]),

    ...mapActions('SegmentSlidebar', [
      'toggleSlidebarContent',
    ]),

    ...mapActions('StatementSegment', {
      getStatementSegmentAction: 'get',
      restoreSegmentAction: 'restoreFromInitial',
      saveSegmentAction: 'save',
    }),

    ...mapMutations('StatementSegment', {
      setSegment: 'setItem',
    }),

    abort () {
      this.restoreSegmentAction(this.segment.id)
      this.restoreInitialSelections()
      this.restoreInitialCustomFields()
      this.exitEditMode()
      this.hideAdditionalFields()
    },

    addRecommendationImageListeners () {
      this.$nextTick(() => {
        const container = this.$refs.recommendationContainer

        if (!container) {
          return
        }

        this.$refs.imageModal.addClickListener(
          container.querySelectorAll('img'),
        )
      })
    },

    cancelEditingState () {
      this.isSaving = false
      this.isEditing = false
    },

    checkIfToolIsActive (tool) {
      return (this.segment.id === this.slidebar.segmentId && this.slidebar.showTab === tool)
    },

    claimSegment () {
      const dataToUpdate = {
        ...this.segment,
        ...{
          relationships: {
            ...this.segment.relationships,
            ...{
              assignee: {
                data: {
                  type: 'AssignableUser',
                  id: this.currentUserId,
                },
              },
            },
          },
        },
      }

      this.setSegment({ ...dataToUpdate, id: this.segment.id })

      const payload = {
        data: {
          id: this.segment.id,
          type: 'StatementSegment',
          relationships: {
            assignee: {
              data: {
                type: 'AssignableUser',
                id: this.currentUserId,
              },
            },
          },
        },
      }

      return dpApi.patch(Routing.generate('api_resource_update', { resourceType: 'StatementSegment', resourceId: this.segment.id }), {}, payload)
        .then(() => {
          /*
           * Fetch the updated segment from API to update vuex-json-api's 'initial' baseline.
           * Without this, subsequent saves that change the assignee would fail because the diff
           * is calculated against the stale baseline (before claim).
           */
          return this.fetchUpdatedSegment()
        })
        .then(() => {
          this.claimLoading = false
          this.isCollapsed = false
          this.selectedAssignee = {
            id: this.currentUserId,
            name: this.currentUserName,
          }
        })
        .catch((err) => {
          console.error(err)
          // Restore segment in store if it didn't work
          this.restoreSegmentAction(this.segment.id)
          this.claimLoading = false
        })
    },

    closeRecommendationModalAfterInsert (recommendation) {
      // Also sets recommendationEmbedded, which the editor shows with boilerplate linking
      if (typeof recommendation === 'string') {
        this.updateRecommendation(recommendation)
      }

      this.toggleRecommendationModal()
      dplan.notify.notify('confirm', Translator.trans('recommendation.pasted'))
    },

    customFieldsSaveError (definitions) {
      const fieldNames = this.customFieldValues
        .map(({ id }) => definitions.find(def => def.id === id)?.attributes?.name)
        .filter(Boolean)
        .join(', ')

      return Translator.trans('error.custom_fields.save', { fields: fieldNames })
    },

    customFieldValueForId (fieldId) {
      const entry = this.customFieldValues.find(valueEntry => valueEntry.id === fieldId)

      return entry?.value ?? null
    },

    fetchUpdatedSegment () {
      const hasRecommendationVersions = hasPermission('feature_enable_recommendation_versions')
      const hasDeadline = hasPermission('field_statement_deadline')

      const include = [
        'assignee',
        'comments',
        'comments.place',
        'comments.submitter',
        'place',
        'tags',
        ...(hasRecommendationVersions ? ['recommendationVersions'] : []),
      ]

      const statementSegmentFields = [
        'assignee',
        'comments',
        'externId',
        'internId',
        'orderInProcedure',
        'place',
        'polygon',
        'recommendation',
        'tags',
        'text',
        ...(hasRecommendationVersions ? ['recommendationVersions'] : []),
        ...(hasDeadline ? ['deadline'] : []),
      ]

      const fields = {
        SegmentComment: [
          'creationDate',
          'place',
          'submitter',
          'text',
        ].join(','),
        Place: [
          'description',
          ...(hasPermission('feature_segment_lock_by_workflow_place') ? ['locked'] : []),
          'name',
          'solved',
          'sortIndex',
        ].join(','),
        StatementSegment: statementSegmentFields.join(','),
        ...(hasRecommendationVersions && {
          RecommendationVersion: [
            'versionNumber',
            'recommendationText',
            'createdAt',
          ].join(','),
        }),
      }

      return this.getStatementSegmentAction({
        id: this.segment.id,
        include: include.join(','),
        fields,
      })
    },

    completeSave (readOnlyRelationships) {
      return Promise.all([
        this.fetchUpdatedSegment().catch(() => null),
        this.saveCustomFields(),
      ])
        .then(() => {
          dplan.notify.notify('confirm', Translator.trans('confirm.saved'))
          this.isFullscreen = false
          this.hideAdditionalFields()
          this.addRecommendationImageListeners()
        })
        .catch(() => {
          this.rollbackFailedSave(readOnlyRelationships)
        })
        .finally(() => {
          this.restoreReadOnlyRelationships(readOnlyRelationships)
          this.cancelEditingState()
        })
    },

    exitEditMode () {
      this.isFullscreen = false
      this.isEditing = false
    },

    /**
     * Resolves a boilerplate id to its current title for display in the editor node. Passed
     * into the editor extension, which has no access to the store.
     *
     * Returns an empty string when the lookup fails — the boilerplate may have been deleted,
     * or the store may not be loaded yet (it is currently only fetched when the boilerplate
     * modal is created). The node renders a generic label in that case.
     *
     * @param {String} boilerplateId
     * @return {String}
     */
    getBoilerplateTitle (boilerplateId) {
      return this.boilerplates[boilerplateId]?.attributes?.title ?? ''
    },

    getUnassignedAssignee () {
      return {
        id: 'noAssigneeId',
        name: Translator.trans('not.assigned'),
      }
    },

    handleDeadlineUpdate (value) {
      if (!value) {
        this.updateSegment('deadline', '')

        return
      }

      const isoDate = reformatDateString(value)

      this.updateSegment('deadline', isoDate)
    },

    /**
     * Called when the user clicks the pencil on a linked boilerplate in the editor. Confirms,
     * dissolves the node so its text stays as plain paragraphs, then offers an undo toast for
     * 15 seconds. `editor.commands.undo()` only undoes whatever transaction happened last, so
     * updateRecommendation dismisses the toast on any further edit before it can undo the
     * wrong thing.
     *
     * @param {Object} payload
     * @param {String} payload.boilerplateId
     * @param {Number} payload.pos Document position of the node, needed to dissolve it
     */
    async handleUnlinkRequest ({ boilerplateId, pos }) {
      this.pendingUnlink = { boilerplateId, pos, title: this.getBoilerplateTitle(boilerplateId) }

      const isConfirmed = await this.$refs.unlinkBoilerplateDialog.open()

      if (!isConfirmed) {
        return
      }

      this.$refs.editor.unlinkBoilerplate(pos)

      const title = this.pendingUnlink.title || Translator.trans('boilerplate')

      this.pendingUnlinkToast = await dplan.notify.confirm({
        message: Translator.trans('boilerplate.link.dissolved', { title }),
        actionText: Translator.trans('undo'),
        hideTimer: 15000,
        onAction: () => {
          this.pendingUnlinkToast = null
          this.$refs.editor?.undo()
        },
      })
    },

    hasPolygonFeatures () {
      const raw = this.segment.attributes.polygon

      if (!raw || typeof raw !== 'string') {
        return false
      }

      const parsedPolygon = JSON.parse(raw)
      const features = parsedPolygon?.features

      return Array.isArray(features) && features.length > 0
    },

    initAssignableUsers () {
      const assignableUsersLoaded = Object.keys(this.assignableUserItems).length

      if (assignableUsersLoaded) {
        this.setSelectedAssignee()

        return
      }

      this.fetchAssignableUsers({ sort: 'lastname' })
        .then(() => {
          this.setSelectedAssignee()
        })
    },

    initBoilerplates () {
      if (this.getBoilerplatesRequestFired === false) {
        return this.getBoilerPlates(this.procedureId)
      }
    },

    initPlaces () {
      const placeItemsLoaded = Object.keys(this.placeItems).length

      if (placeItemsLoaded) {
        this.setSelectedPlace()

        return
      }

      this.fetchPlaces({
        fields: {
          Place: [
            'description',
            'name',
            'solved',
            ...(hasPermission('feature_segment_lock_by_workflow_place') ? ['locked'] : []),
            'sortIndex',
          ].join(),
        },
        sort: 'sortIndex',
      })
        .then(() => {
          this.setSelectedPlace()
        })
    },

    onCustomFieldsLoaded (values) {
      this.initialCustomFieldValues = values
      this.customFieldValues = values
    },

    onCustomFieldValueUpdate ({ fieldId, value }) {
      const fieldIndex = this.customFieldValues.findIndex(field => field.id === fieldId)

      if (fieldIndex === -1) {
        this.customFieldValues = [...this.customFieldValues, { id: fieldId, value }]
      } else {
        this.customFieldValues = this.customFieldValues.map((field, index) =>
          index === fieldIndex ?
            { ...field, value } :
            field,
        )
      }
    },

    /**
     * Required by useUnsavedChangesGuard composable
     */
    onDiscardChanges () {
      this.abort()
    },

    /**
     * Inserts the boilerplate text into the recommendation editor.
     *
     * With a known id and the permission in place, the text goes in as a boilerplate node
     * carrying that id, so it stays recognizable and linked across saving and reloading;
     * the backend derives the usage relation from that node on save. Without either, it
     * falls back to plain text — the behavior every other editor in the application has.
     *
     * Both insertion functions come from DpEditor's `modal` slot; which one applies has to
     * match `canLinkBoilerplate`, see the comment there.
     *
     * `insertBoilerplate` refuses (returns false) if this boilerplate is already linked
     * elsewhere in the recommendation, or if the cursor is inside an existing one — shown to
     * the user as a notice, since the modal closes either way and nothing else would tell them.
     *
     * @param {String} text Boilerplate text as HTML
     * @param {String} boilerplateId Empty when the source didn't provide one
     * @param {Function} insertBoilerplate Inserts as a linked node
     * @param {Function} handleInsertText Inserts as plain text
     */
    insertBoilerplateText (text, boilerplateId, insertBoilerplate, handleInsertText) {
      if (!boilerplateId || !this.canLinkBoilerplate) {
        handleInsertText(text)

        return
      }

      if (!insertBoilerplate(boilerplateId, text)) {
        dplan.notify.error(Translator.trans('boilerplate.link.exists'))
      }
    },

    openBoilerPlate () {
      if (hasPermission('area_admin_boilerplates')) {
        this.$refs.boilerPlateModal.toggleModal()
      }
    },

    showAllTags () {
      this.areAllTagsShown = true
      this.$nextTick(() => this.$refs.tagList?.focus())
    },

    // Loads the popover data before the click, so the open panel does not change its size and jump
    prefetchCustomFields () {
      if (!hasPermission('field_segments_custom_fields')) {
        return
      }

      const { fetchCustomFields, fetchCustomFieldValues } = useCustomFields()

      // Failed requests are not cached, so the list in the panel requests again and shows the error
      Promise.all([
        fetchCustomFields(this.procedureId, { sourceEntity: 'PROCEDURE', targetEntity: 'SEGMENT' }),
        fetchCustomFieldValues('StatementSegment', this.segment.id),
      ]).catch(() => {})
    },

    restoreInitialCustomFields () {
      this.customFieldValues = structuredClone(this.initialCustomFieldValues)
    },

    restoreInitialSelections () {
      this.setSelectedPlace()
      this.setSelectedAssignee()
    },

    /**
     * Re-add read-only relationships stripped by updateRelationships() to the store
     * Comments and recommendationVersions are only added as relationship if they don't exist already
     *
     * @param comments {Object|null}
     * @param recommendationVersions {Object|null}
     */
    restoreReadOnlyRelationships ({ comments, recommendationVersions }) {
      const storedSegment = this.segmentItems[this.segment.id]

      if (!storedSegment) {
        return
      }

      const restoreComments = comments && !storedSegment.relationships.comments
      const restoreRecommendationVersions = recommendationVersions && !storedSegment.relationships.recommendationVersions

      if (!restoreComments && !restoreRecommendationVersions) {
        return
      }

      const relationships = { ...storedSegment.relationships }

      if (restoreComments) {
        relationships.comments = comments
      }

      if (restoreRecommendationVersions) {
        relationships.recommendationVersions = recommendationVersions
      }

      this.setSegment({ ...storedSegment, relationships, id: storedSegment.id })
    },

    revertAdditionalFields () {
      const initialSegment = this.initialSegments?.[this.segment.id]

      if (initialSegment) {
        this.updateSegment('deadline', initialSegment.attributes.deadline)
      }

      this.restoreInitialCustomFields()
    },

    revertWorkflowFields () {
      this.setSelectedAssignee()
      this.setSelectedPlace()
    },

    rollbackFailedSave (readOnlyRelationships) {
      dplan.notify.notify('error', Translator.trans('error.changes.not.saved'))
      this.restoreSegmentAction(this.segment.id)
      this.restoreReadOnlyRelationships(readOnlyRelationships)
      this.isSaving = false
    },

    saveCustomFields () {
      /*
       * Custom fields are saved via a separate PATCH using the composable's updateCustomFields,
       * which bypasses the vuex-json-api diff mechanism (unreliable for array attributes)
       * and properly invalidates the composable's value cache.
       */
      if (!this.hasCustomFieldChanges || !hasPermission('field_segments_custom_fields')) {
        return Promise.resolve()
      }

      return useCustomFields()
        .updateCustomFields('StatementSegment', this.segment.id, this.customFieldValues)
        .then(() => {
          this.initialCustomFieldValues = structuredClone(this.customFieldValues)
        })
        .catch(() => {
          const { getCustomFieldsDefinitions } = useCustomFields()
          const definitions = getCustomFieldsDefinitions(this.procedureId, {
            targetEntity: 'SEGMENT',
            sourceEntity: 'PROCEDURE',
          }) || []

          const errorMessage = this.customFieldsSaveError(definitions)

          dplan.notify.error(errorMessage)
          throw new Error(errorMessage)
        })
    },

    save () {
      const readOnlyRelationships = {
        comments: this.segment.relationships.comments ?
          { ...this.segment.relationships.comments } :
          null,
        recommendationVersions: this.segment.relationships.recommendationVersions ?
          { ...this.segment.relationships.recommendationVersions } :
          null,
      }

      /*
       * Update relationships (assignee/place). Read-only relationships (comments,
       * recommendationVersions) are stripped inside updateRelationships so they never
       * reach the PATCH payload.
       */
      this.updateRelationships()

      this.lockedBeforeSave = this.isLocked
      this.isSaving = true

      const savePromise = this.saveSegmentAction({ id: this.segment.id })

      this.restoreReadOnlyRelationships(readOnlyRelationships)

      return savePromise
        .then((response) => {
          /*
           * The saveAction overwrites segment data in the store without the read-only relationships,
           * so they have to be restored again to keep comments visible while saving
           */
          this.restoreReadOnlyRelationships(readOnlyRelationships)

          if (response && (response.status >= 400 || response.ok === false)) {
            this.rollbackFailedSave(readOnlyRelationships)

            return
          }

          return this.completeSave(readOnlyRelationships)
        })
        .catch(() => {
          this.rollbackFailedSave(readOnlyRelationships)
        })
    },

    /**
     * Required by useUnsavedChangesGuard composable
     */
    saveUnsavedChanges () {
      return this.save()
    },

    setActiveTabId (id) {
      this.activeId = id
    },

    setSelectedAssignee () {
      const assigneeId = this.segment.relationships?.assignee?.data?.id
      const assignedUser = this.assignableUsers.find(user => user.id === assigneeId)

      if (!assigneeId || !assignedUser) {
        this.selectedAssignee = this.getUnassignedAssignee()

        return
      }

      this.selectedAssignee = assignedUser
    },

    setSelectedPlace () {
      // Places may still be loading; initPlaces re-runs this once they arrive
      if (!this.segment.relationships.place || this.places.length === 0) {
        return
      }

      this.selectedPlace = this.places.find(place => place.id === this.segment.relationships.place.data.id) || this.places[0]
    },

    showComments () {
      if (this.checkIfToolIsActive('comments')) {
        return
      }

      this.$parent.$parent.resetSlidebar()

      let draft = ''

      try {
        draft = sessionStorage.getItem(`commentDraft:${this.currentUserId}:${this.segment.id}`) ?? ''
      } catch (err) {
        console.error(err)
      }

      const commentsList = {
        ...this.commentsList,
        currentCommentText: '',
        externId: this.segment.attributes.externId,
        segmentId: this.segment.id,
        show: true,
      }

      this.toggleSlidebarContent({ prop: 'commentsList', val: commentsList })
      this.toggleSlidebarContent({ prop: 'slidebar', val: { isOpen: true, segmentId: this.segment.id, showTab: 'comments' } })

      // Set the draft after the reset was rendered, otherwise the editor never sees a value change
      this.$nextTick(() => {
        this.toggleSlidebarContent({ prop: 'commentsList', val: { ...commentsList, currentCommentText: draft } })
      })
    },

    showMap () {
      if (this.checkIfToolIsActive('map')) {
        return
      }

      this.$parent.$parent.resetSlidebar()
      this.toggleSlidebarContent({ prop: 'slidebar', val: { isOpen: true, segmentId: this.segment.id, showTab: 'map' } })
    },

    showSegmentVersionHistory () {
      if (this.checkIfToolIsActive('history')) {
        return
      }

      this.toggleSlidebarContent({ prop: 'slidebar', val: { externId: this.segment.attributes.externId, isOpen: true, segmentId: this.segment.id, showTab: 'history' } })
    },

    showSendViaMail () {
      if (this.checkIfToolIsActive('sendViaMail')) {
        return
      }

      this.toggleSlidebarContent({ prop: 'slidebar', val: { externId: this.segment.attributes.externId, isOpen: true, segmentId: this.segment.id, showTab: 'sendViaMail' } })
    },

    /**
     * Both fetches are only needed once editing starts, not for every segment in a list.
     * Gated on one flag via Promise.all (see SegmentsBulkEdit.vue's mounted()) rather than
     * each fetch flipping it alone, since recommendationForEditor needs both to be done.
     */
    startEditing () {
      this.isEditing = true
      this.isCollapsed = false

      if (!this.canLinkBoilerplate) {
        return
      }

      this.recommendationEmbeddedLoading = true

      const promises = [this.initBoilerplates()]

      if (this.recommendationEmbedded === null) {
        promises.push(this.loadRecommendationEmbedded())
      }

      Promise.all(promises)
        .then(() => {
          this.recommendationEmbeddedLoading = false
        })
        .catch(() => {
          this.recommendationEmbeddedLoading = false
        })
    },

    /**
     * Fetches the tag-form recommendation for the editor. A separate, targeted request
     * rather than part of the segment's normal load: `recommendationEmbedded` is not a
     * default field (readable(false) on the backend), so the segment's own generic load
     * never includes it.
     */
    loadRecommendationEmbedded () {
      const url = Routing.generate('api_resource_get', {
        resourceType: 'StatementSegment',
        resourceId: this.segment.id,
      })

      return dpApi.get(url, { fields: { StatementSegment: 'recommendationEmbedded' } })
        .then(response => {
          this.recommendationEmbedded = response?.data?.data?.attributes?.recommendationEmbedded ?? ''
        })
        .catch(() => {
          /*
           * Falls back to the substituted, already-known text rather than leaving the editor
           * empty. It has no boilerplate tags in it, so embedBoilerplateContent below passes
           * it through unchanged — editable, just without any still-linked boilerplates
           * recognized as such for this session.
           */
          this.recommendationEmbedded = this.segment.attributes.recommendation
        })
    },

    hideAdditionalFields () {
      if (this.showAdditionalFields === true) {
        this.showAdditionalFields = false
      }
    },

    /**
     * Don't use vuex-json-api lib for claiming and un-claiming because there is a problem if data in relationship is
     * null (=un-claiming); using vuex-json-api lib only for claiming but not for un-claiming doesn't work because the
     * initial items in the lib store are not updated when un-claiming outside of lib
     */
    toggleClaimSegment () {
      this.claimLoading = true
      const userIdToSet = this.segment.hasRelationship('assignee') && this.segment.relationships.assignee.data.id === this.currentUserId ? null : this.currentUserId
      const isClaim = userIdToSet !== null

      if (isClaim) {
        this.claimSegment()
      } else {
        this.unclaimSegment()
      }
    },

    toggleRecommendationModal () {
      this.$refs.recommendationModal.toggle()
    },

    unclaimSegment () {
      const payload = {
        data: {
          type: 'StatementSegment',
          id: this.segment.id,
          relationships: {
            assignee: {
              data: null,
            },
          },
        },
      }

      return dpApi.patch(Routing.generate('api_resource_update', { resourceType: 'StatementSegment', resourceId: this.segment.id }), {}, payload)
        .then(() => {
          /*
           * Fetch the updated segment from API to update vuex-json-api's 'initial' baseline.
           * This ensures subsequent saves will work correctly when changing the assignee.
           */
          return this.fetchUpdatedSegment()
        })
        .then(() => {
          this.exitEditMode()
          this.isCollapsed = true
          this.claimLoading = false
          this.selectedAssignee = this.getUnassignedAssignee()
        })
        .catch((err) => {
          console.error(err)
          this.claimLoading = false
        })
    },

    updateRelationships () {
      let relations = { ...this.segment.relationships }

      /*
       * `comments` and `recommendationVersions` are read-only on the StatementSegment resource (they are managed through
       * their own resources/endpoints), so we need to remove them from the payload to prevent them from being written
       * to the store and sent to the BE on save
       */
      delete relations.comments
      delete relations.recommendationVersions

      if (this.showWorkflowFields) {
        let assignee = { assignee: { data: null } }

        if (this.selectedAssignee && this.selectedAssignee.id !== 'noAssigneeId') {
          assignee = {
            assignee: {
              data: {
                id: this.selectedAssignee.id,
                type: 'AssignableUser',
              },
            },
          }
        }

        const place = {
          place: {
            data: {
              id: this.selectedPlace.id,
              type: 'Place',
            },
          },
        }

        relations = {
          ...relations,
          ...place,
          ...assignee,
        }
      }

      const updated = {
        ...this.segment,
        relationships: relations,
      }

      this.setSegment({ ...updated, id: this.segment.id })

      return relations
    },

    /**
     * Handles the editor's `@input`. With the permission, the editor's HTML has boilerplate
     * tags filled with their current content (see recommendationForEditor) — stripping that
     * content back out before storing is what keeps the database holding only the empty,
     * reference-only tag. Without the permission, stored exactly as the editor emits it,
     * same as before this feature existed.
     *
     * Also mirrors the stripped value into `recommendationEmbedded`, which otherwise stays
     * frozen at whatever `loadRecommendationEmbedded` fetched once at the start of the first
     * editing session (see its guard in `startEditing`). Without this, leaving and re-entering
     * edit mode later in the same page session would rebuild `recommendationForEditor` from
     * that stale snapshot and silently discard anything inserted/removed since.
     */
    updateRecommendation (value) {
      if (this.pendingUnlinkToast) {
        dplan.notify.remove(this.pendingUnlinkToast)
        this.pendingUnlinkToast = null
      }

      const valueToStore = this.canLinkBoilerplate ? stripBoilerplateContent(value) : value

      if (this.canLinkBoilerplate) {
        this.recommendationEmbedded = valueToStore
      }

      this.updateSegment('recommendation', valueToStore)
    },

    updateSegment (key, val) {
      const updated = { ...this.segment, ...{ attributes: { ...this.segment.attributes, ...{ [key]: val } } } }

      this.setSegment({ ...updated, id: this.segment.id })
    },

    updateSegmentTags (newTags) {
      const updated = {
        ...this.segment,
        relationships: {
          ...this.segment.relationships,
          tags: {
            data: newTags.map(tag => ({ id: tag.id, type: 'Tag' })),
          },
        },
      }

      this.setSegment({ ...updated, id: this.segment.id })
    },
  },

  mounted () {
    this.initPlaces()
    this.initAssignableUsers()

    // Initialize unsaved changes guard
    this.initUnsavedChangesGuard({
      hasUnsavedChanges: () => this.hasUnsavedChanges,
      saveUnsavedChanges: () => this.saveUnsavedChanges(),
      onDiscardChanges: () => this.onDiscardChanges(),
      componentId: `segment-${this.segment.id}`,
    })
  },

  beforeUnmount () {
    this.cleanupUnsavedChangesGuard()
  },
}
</script>
