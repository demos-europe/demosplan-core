<license>
  (c) 2010-present DEMOS plan GmbH.

  This file is part of the package demosplan,
  for more information see the license file.

  All rights reserved
</license>

<template>
  <action-stepper
    class="u-mv"
    :busy="busy || isLoadingSegmentsWithoutRecommendation"
    :valid="hasActions && hasSegments"
    :return-link="returnLink"
    :step="step"
    :selected-elements="segments.length"
    @apply="apply"
    @confirm="handleConfirm"
    @edit="step = 1"
  >
    <!-- Step 1 - Chose action -->
    <template v-slot:step-1>
      <div class="border-between-vertical">
        <dp-inline-notification
          v-if="hasLockedSelection"
          :dismissible-key="lockedHintDismissibleKey"
          :message="Translator.trans('segments.bulk.edit.locked.hint', { lockedCount, totalCount: segments.length })"
          class="border-between-none mt-3 mb-2"
          type="info"
          dismissible
        />
        <!-- Assign user -->
        <action-stepper-action
          v-if="hasPermission('feature_statement_assignment')"
          id="selectAssignAction"
          v-model="actions.assignSegment.checked"
          :label="Translator.trans('assign.for.editing')"
        >
          <dp-multiselect
            id="assignSegment"
            v-model="actions.assignSegment.selected"
            class="w-12"
            :disabled="!hasSegments"
            :options="assignableUsers"
            label="name"
            track-by="id"
          />
        </action-stepper-action>

        <!-- Assign place/status -->
        <action-stepper-action
          id="selectAssignPlaceAction"
          v-model="actions.assignPlace.checked"
          :label="Translator.trans('segments.bulk.edit.place.add')"
        >
          <dp-multiselect
            id="assignPlace"
            v-model="actions.assignPlace.selected"
            class="w-12"
            :disabled="!hasPlaces"
            :options="places"
            :sub-slots="['option', 'singleLabel']"
            label="name"
            track-by="id"
          >
            <template v-slot:option="{ props }">
              <div v-tooltip="props.option.description">
                {{ props.option.name }}
                <dp-contextual-help
                  v-if="props.option.solved"
                  class="float-right text-muted"
                  icon="check"
                  size="small"
                  :text="Translator.trans('statement.solved.description')"
                />
              </div>
            </template>
            <template v-slot:singleLabel="{ props }">
              <div v-tooltip="props.option.description">
                {{ props.option.name }}
                <dp-contextual-help
                  v-if="props.option.solved"
                  class="float-right text-muted mt-0.5"
                  icon="check"
                  size="small"
                  :text="Translator.trans('statement.solved.description')"
                />
              </div>
            </template>
          </dp-multiselect>
        </action-stepper-action>

        <!-- Add deadline -->
        <action-stepper-action
          v-if="!hasLockedSelection && hasPermission('field_statement_deadline')"
          id="addDeadlineAction"
          v-model="actions.addDeadline.checked"
          :label="Translator.trans('segments.bulk.edit.deadline.description')"
        >
          <dp-datepicker
            id="deadline"
            v-model="actions.addDeadline.value"
            class="w-9"
            data-cy="deadline"
          />
        </action-stepper-action>

        <!-- Add tags -->
        <action-stepper-action
          v-if="!hasLockedSelection"
          id="selectAddTagsAction"
          v-model="actions.addTags.checked"
          :label="Translator.trans('segments.bulk.edit.tags.add')"
        >
          <dp-multiselect
            id="addTags"
            v-model="actions.addTags.selected"
            multiple
            :disabled="!hasSegments"
            :options="filteredTagsByTopic"
            label="title"
            track-by="id"
            group-values="tags"
            group-label="title"
            :group-select="false"
          />
        </action-stepper-action>

        <!-- Remove tags -->
        <action-stepper-action
          v-if="!hasLockedSelection"
          id="selectDeleteTagsAction"
          v-model="actions.deleteTags.checked"
          :label="Translator.trans('segments.bulk.edit.tags.delete')"
        >
          <dp-multiselect
            id="deleteTags"
            v-model="actions.deleteTags.selected"
            multiple
            :disabled="!hasSegments"
            :options="filteredTagsByTopic"
            label="title"
            track-by="id"
            group-values="tags"
            group-label="title"
            :group-select="false"
          />
        </action-stepper-action>

        <!-- Append text to recommendation -->
        <action-stepper-action
          v-if="!hasLockedSelection"
          id="selectAddRecommendationAction"
          v-model="actions.addRecommendations.checked"
          :label="Translator.trans('segments.bulk.edit.recommendations.add')"
        >
          <div class="u-mb-0_5">
            <dp-radio
              id="attachTextRadioId"
              v-model="actions.addRecommendations.isTextAttached"
              :checked="actions.addRecommendations.isTextAttached"
              :label="{
                bold: false,
                text: Translator.trans('segments.bulk.edit.recommendations.radio.text.attach')
              }"
              @change="actions.addRecommendations.isTextReplaced = false"
            />
            <dp-radio
              id="replaceTextRadioId"
              v-model="actions.addRecommendations.isTextReplaced"
              :checked="actions.addRecommendations.isTextReplaced"
              :label="{
                bold: false,
                text: Translator.trans('segments.bulk.edit.recommendations.radio.text.replace')
              }"
              @change="actions.addRecommendations.isTextAttached = false"
            />
          </div>
          <dp-editor
            id="addRecommendationTipTap"
            v-model="actions.addRecommendations.text"
            editor-id="recommendationText"
            :toolbar-items="{
              fullscreenButton: true,
              linkButton: true
            }"
          >
            <template v-slot:modal="modalProps">
              <dp-boiler-plate-modal
                v-if="hasPermission('area_admin_boilerplates')"
                ref="boilerPlateModal"
                boiler-plate-type="consideration"
                :procedure-id="procedureId"
                @insert="(text, boilerplateId) => insertBoilerplateText(text, boilerplateId, modalProps.handleInsertText)"
              />
              <recommendation-modal
                ref="recommendationModal"
                :segment-id="segments[0]"
                :procedure-id="procedureId"
                :segment-data-loaded="segmentDataLoaded"
                @addons:loaded="hasRecommendationTabs = true"
                @recommendation:insert="closeRecommendationModalAfterInsert"
              />
            </template>
            <template v-slot:button>
              <button
                v-if="hasPermission('area_admin_boilerplates')"
                v-tooltip="Translator.trans('boilerplate.insert')"
                :class="prefixClass('menubar__button')"
                :disabled="!hasSegments"
                type="button"
                @click.stop="openBoilerPlate"
              >
                <i :class="prefixClass('fa fa-puzzle-piece')" />
              </button>
              <dp-tooltip
                v-if="hasRecommendationTabs"
                :text="isSingleSegmentSelected
                  ? Translator.trans('segment.recommendation.insert.similar')
                  : Translator.trans('segment.recommendation.bulk.single.only')"
              >
                <button
                  :class="[prefixClass('menubar__button'), !isSingleSegmentSelected ? 'opacity-50 pointer-events-none' : '']"
                  :disabled="!isSingleSegmentSelected"
                  data-cy="segmentEditor:similarRecommendation"
                  type="button"
                  @click.stop="toggleRecommendationModal"
                >
                  <i :class="prefixClass('fa fa-lightbulb-o')" />
                </button>
              </dp-tooltip>
            </template>
          </dp-editor>
        </action-stepper-action>
        <!--Custom Fields-->
        <template v-if="!hasLockedSelection">
          <action-stepper-action
            v-for="customField in actions.customFields"
            :id="customField.id"
            :key="`customField:${customField.id}`"
            v-model="customField.checked"
            :label="customField.label"
          >
            <dp-multiselect
              :id="`customFieldSelect:${customField.id}`"
              v-model="customField.selected"
              class="w-12"
              :disabled="!hasSegments"
              :multiple="customField.isMultiple"
              :options="customField.optionLabels"
            />
          </action-stepper-action>
        </template>
      </div>
    </template>

    <!-- Step 2 - Confirm -->
    <template v-slot:step-2>
      <div class="border-between-vertical">
        <dp-inline-notification
          type="info"
          :message="Translator.trans('bulk.edit.info.assigned', { count: segments.length })"
          class="border-between-none mt-3 mb-2"
        />

        <div
          v-if="hasPermission('feature_statement_assignment') && assignSegmentCheckedAndSelected"
          class="mt-4 pb-1"
        >
          <p class="mb-1 weight--normal">
            {{ Translator.trans('segments.assign.other.confirmation') }}
          </p>
          <p class="font-semibold">
            {{ actions.assignSegment.selected.name }}
          </p>
        </div>

        <div
          v-if="assignPlaceCheckedAndSelected"
          class="py-4"
        >
          <p v-cleanhtml="Translator.trans('segments.bulk.edit.place.assigned.description')" />
          <p
            v-cleanhtml="actions.assignPlace.selected.name"
            class="font-semibold"
          />

          <!-- Segments without recommendation that get locked by the chosen place -->
          <div
            v-if="isLockingPlaceSelected"
            class="mt-4"
            data-cy="segmentsBulkEdit:lockWithoutRecommendation"
          >
            <dp-loading v-if="isLoadingSegmentsWithoutRecommendation" />
            <!-- The hint is also shown if loading the segments failed, because they may be affected anyway -->
            <template v-else-if="segmentsWithoutRecommendation.length > 0 || hasSegmentsWithoutRecommendationError">
              <dp-inline-notification
                type="warning"
                :message="Translator.trans('segments.bulk.edit.place.locked.no.recommendation.hint')"
                class="border-between-none mt-3 mb-2"
              />
              <template v-if="segmentsWithoutRecommendation.length > 0">
                <p class="mb-2">
                  {{ Translator.trans('segments.bulk.edit.place.locked.no.recommendation.headline', { count: segmentsWithoutRecommendation.length }) }}
                </p>
                <dp-data-table
                  :header-fields="headerFields"
                  :items="segmentsWithoutRecommendationOnPage"
                  data-cy="segmentsBulkEdit:segmentsWithoutRecommendation"
                  track-by="id"
                  is-truncatable
                >
                  <template v-slot:externId="rowData">
                    <a
                      :href="rowData.href"
                      data-cy="segmentsBulkEdit:segmentsWithoutRecommendationLink"
                      rel="noopener"
                      target="_blank"
                    >
                      {{ rowData.externId }}
                    </a>
                  </template>
                  <template v-slot:text="rowData">
                    <div v-cleanhtml="rowData.text" />
                  </template>
                </dp-data-table>
                <dp-pager
                  v-if="segmentsWithoutRecommendation.length > pagination.limits[0]"
                  :key="`segmentsWithoutRecommendationPager_${segmentsWithoutRecommendation.length}_${pagination.perPage}`"
                  :current-page="pagination.currentPage"
                  :limits="pagination.limits"
                  :per-page="pagination.perPage"
                  :total-items="segmentsWithoutRecommendation.length"
                  :total-pages="totalPages"
                  class="mt-2 flex justify-end"
                  @page-change="handlePageChange"
                  @size-change="handleSizeChange"
                />
                <dp-inline-notification
                  v-if="actions.addRecommendations.text === '' && addRecommendationsChecked"
                  type="warning"
                  :message="emptyRecommendationWarning"
                  class="border-between-none mt-3 mb-2"
                />
              </template>
            </template>
          </div>
        </div>

        <div
          v-if="hasPermission('field_statement_deadline') && addDeadlineCheckedAndSelected"
          class="py-4"
        >
          <p v-cleanhtml="Translator.trans('segments.bulk.edit.deadline.assigned.description', { count: segments.length })"
          />
          <p
            v-cleanhtml="actions.addDeadline.value"
            class="font-semibold"
          />
        </div>

        <div
          v-if="addTagsCheckedAndSelected"
          class="py-4"
        >
          <p v-cleanhtml="Translator.trans('segments.bulk.edit.tags.add.description', { count: segments.length })" />
          <selected-tags-list :selected-tags="actions.addTags.selected" />
        </div>

        <div
          v-if="deleteTagsCheckedAndSelected"
          class="py-4"
        >
          <p v-cleanhtml="Translator.trans('segments.bulk.edit.tags.delete.description', { count: segments.length })" />
          <selected-tags-list :selected-tags="actions.deleteTags.selected" />
        </div>

        <div
          v-if="addRecommendationsChecked && actions.addRecommendations.text !== ''"
          class="py-4"
        >
          <p v-cleanhtml="addOrReplaceRecommendationMessage" />
          <p
            v-cleanhtml="actions.addRecommendations.text"
            class="font-semibold"
          />
        </div>

        <div
          v-for="customField in customFieldsCheckedAndSelected"
          :key="`customField:${customField.id}`"
          class="py-4"
        >
          <p v-cleanhtml="Translator.trans('segments.bulk.edit.customFields.description', { label: customField.label })" />
          <selected-tags-list :selected-tags="selectedTags(customField)" />
        </div>
      </div>
    </template>

    <!-- Step 3 - System feedback -->
    <template v-slot:step-3>
      <action-stepper-response
        v-if="hasPermission('feature_statement_assignment') && assignSegmentCheckedAndSelected"
        :success="actions.assignSegment.success"
        :description-error="Translator.trans('segments.bulk.edit.segments.assigned.error')"
        :description-success="Translator.trans('segments.bulk.edit.segments.assigned.success')"
      />

      <action-stepper-response
        v-if="assignPlaceCheckedAndSelected"
        :success="actions.assignPlace.success"
        :description-error="Translator.trans('segments.bulk.edit.place.assigned.error', { count: segments.length })"
        :description-success="Translator.trans('segments.bulk.edit.place.assigned.success', { count: segments.length })"
      >
        <p
          v-cleanhtml="actions.assignPlace.selected.name"
          class="mt-2"
        />
      </action-stepper-response>

      <action-stepper-response
        v-if="hasPermission('field_statement_deadline') && addDeadlineCheckedAndSelected"
        :success="actions.addDeadline.success"
        :description-error="Translator.trans('segments.bulk.edit.deadline.assigned.error', { count: segments.length })"
        :description-success="Translator.trans('segments.bulk.edit.deadline.assigned.success', { count: segments.length })"
      >
        <p
          v-cleanhtml="actions.addDeadline.value"
          class="mt-2"
        />
      </action-stepper-response>

      <action-stepper-response
        v-if="addTagsCheckedAndSelected"
        :success="actions.addTags.success"
        :description-error="Translator.trans('segments.bulk.edit.tags.added.error', { count: segments.length })"
        :description-success="Translator.trans('segments.bulk.edit.tags.added.success', { count: segments.length })"
      >
        <selected-tags-list :selected-tags="actions.addTags.selected" />
      </action-stepper-response>

      <action-stepper-response
        v-if="deleteTagsCheckedAndSelected"
        :success="actions.deleteTags.success"
        :description-error="Translator.trans('segments.bulk.edit.tags.deleted.error', { count: segments.length })"
        :description-success="Translator.trans('segments.bulk.edit.tags.deleted.success', { count: segments.length })"
      >
        <selected-tags-list :selected-tags="actions.deleteTags.selected" />
      </action-stepper-response>

      <action-stepper-response
        v-if="addRecommendationsChecked"
        :success="actions.addRecommendations.success"
        :description-error="Translator.trans('segments.bulk.edit.recommendations.added.error', { count: segments.length })"
        :description-success="addRecommendationsSuccess"
      >
        <p
          v-cleanhtml="actions.addRecommendations.text"
          class="mt-2"
        />
      </action-stepper-response>

      <action-stepper-response
        v-for="customField in customFieldsCheckedAndSelected"
        :key="`customField:${customField.id}`"
        :success="customField.success"
        :description-error="Translator.trans('segments.bulk.edit.generic.error', { count: segments.length, label: customField.label })"
        :description-success="Translator.trans('segments.bulk.edit.generic.success', { count: segments.length, label: customField.label })"
      >
        <selected-tags-list :selected-tags="selectedTags(customField)" />
      </action-stepper-response>
    </template>
  </action-stepper>
</template>

<script>
import {
  CleanHtml,
  dpApi,
  DpContextualHelp,
  DpDataTable,
  DpDatepicker,
  DpLoading,
  DpMultiselect,
  DpPager,
  DpRadio,
  dpRpc,
  DpTooltip,
  hasOwnProp,
  prefixClassMixin,
  reformatDateString,
  Tooltip,
} from '@demos-europe/demosplan-ui'
import { mapActions, mapState } from 'vuex'
import ActionStepper from '@DpJs/components/procedure/SegmentsBulkEdit/ActionStepper/ActionStepper.vue'
import ActionStepperAction from '@DpJs/components/procedure/SegmentsBulkEdit/ActionStepper/ActionStepperAction.vue'
import ActionStepperResponse from '@DpJs/components/procedure/SegmentsBulkEdit/ActionStepper/ActionStepperResponse.vue'
import { apiUrl } from '@DpJs/store/core/VuexApiRoutes'
import { defineAsyncComponent } from 'vue'
import DpBoilerPlateModal from '@DpJs/components/statement/DpBoilerPlateModal.vue'
import { isEmptyHtml } from '@DpJs/lib/shared/isEmptyHtml'
import lscache from 'lscache'
import RecommendationModal from '../Shared/RecommendationModal.vue'
import SelectedTagsList from '@DpJs/components/procedure/SegmentsBulkEdit/SelectedTagsList.vue'
import { useCustomFields } from '@DpJs/composables/useCustomFields'

const SEGMENTS_FETCH_CHUNK_SIZE = 200

export default {
  name: 'SegmentsBulkEdit',

  components: {
    ActionStepper,
    ActionStepperAction,
    ActionStepperResponse,
    DpBoilerPlateModal,
    DpContextualHelp,
    DpDataTable,
    DpDatepicker,
    DpEditor: defineAsyncComponent(async () => {
      const { DpEditor } = await import('@demos-europe/demosplan-ui')

      return DpEditor
    }),
    DpInlineNotification: defineAsyncComponent(async () => {
      const { DpInlineNotification } = await import('@demos-europe/demosplan-ui')

      return DpInlineNotification
    }),
    DpLoading,
    DpMultiselect,
    DpPager,
    DpRadio,
    DpTooltip,
    RecommendationModal,
    SelectedTagsList,
  },

  directives: {
    cleanhtml: CleanHtml,
    tooltip: Tooltip,
  },

  mixins: [prefixClassMixin],

  provide () {
    return {
      recommendationProcedureIds: [this.procedureId],
    }
  },

  props: {
    procedureId: {
      type: String,
      required: true,
    },
  },

  data () {
    return {
      actions: {
        addDeadline: {
          value: '',
          checked: false,
          success: false,
        },
        addRecommendations: {
          text: '',
          checked: false,
          success: false,
          // To toggle radio button checked and the isTextAttached value will be send to BE
          isTextAttached: true,
          isTextReplaced: false,
        },
        addTags: {
          selected: [],
          checked: false,
          success: false,
        },
        assignPlace: {
          selected: [],
          checked: false,
          success: false,
        },
        assignSegment: {
          selected: [],
          checked: false,
          success: false,
        },
        deleteTags: {
          selected: [],
          checked: false,
          success: false,
        },
        customFields: [],
      },
      assignableUsers: [],
      busy: false,
      customFieldDefinitions: [],
      hasLockedSelection: false,
      hasRecommendationTabs: false,
      headerFields: [
        { colWidth: '100px', field: 'externId', label: Translator.trans('id') },
        { colWidth: '200px', field: 'assigneeName', label: Translator.trans('assignee') },
        { colWidth: '600px', field: 'text', label: Translator.trans('segment') },
      ],
      hasSegmentsWithoutRecommendationError: false,
      isLoading: true,
      isLoadingSegmentsWithoutRecommendation: false,
      lockedCount: 0,
      pagination: {
        currentPage: 1,
        limits: [10, 25, 50],
        perPage: 10,
      },
      places: [],
      requestId: 0,
      returnLink: Routing.generate('dplan_segments_list', { procedureId: this.procedureId }),
      segmentDataLoaded: false,
      segments: [],
      segmentsWithoutRecommendation: [],
      step: 1,
    }
  },

  computed: {
    ...mapState('Tag', {
      tagsItems: 'items',
    }),

    ...mapState('TagTopic', {
      tagTopicsItems: 'items',
    }),

    addDeadlineCheckedAndSelected () {
      return this.actions.addDeadline.checked && this.actions.addDeadline.value
    },

    addOrReplaceRecommendationMessage () {
      if (this.actions.addRecommendations.isTextAttached) {
        return Translator.trans('segments.bulk.edit.recommendations.add.description', { count: this.segments.length })
      }

      if (this.actions.addRecommendations.isTextReplaced) {
        return Translator.trans('segments.bulk.edit.recommendations.replace.description', { count: this.segments.length })
      }

      return ''
    },

    addRecommendationsChecked () {
      return this.actions.addRecommendations.checked
    },

    addRecommendationsSuccess () {
      if (this.actions.addRecommendations.isTextAttached) {
        return Translator.trans('segments.bulk.edit.recommendations.added.success', { count: this.segments.length })
      }

      if (this.actions.addRecommendations.isTextReplaced) {
        return Translator.trans('segments.bulk.edit.recommendations.replaced.success', { count: this.segments.length })
      }

      return ''
    },

    addTagsCheckedAndSelected () {
      return this.actions.addTags.checked && this.actions.addTags.selected.length > 0
    },

    assignSegmentCheckedAndSelected () {
      return this.actions.assignSegment.checked && Object.values(this.actions.assignSegment.selected).length > 0
    },

    segmentsWithoutRecommendationOnPage () {
      const { currentPage, perPage } = this.pagination

      return this.segmentsWithoutRecommendation.slice((currentPage - 1) * perPage, currentPage * perPage)
    },

    totalPages () {
      return this.segmentsWithoutRecommendation.length > 0 ? Math.ceil(this.segmentsWithoutRecommendation.length / this.pagination.perPage) : 1
    },

    assignPlaceCheckedAndSelected () {
      return this.actions.assignPlace.checked && Object.values(this.actions.assignPlace.selected).length > 0
    },

    isLockingPlaceSelected () {
      return this.assignPlaceCheckedAndSelected && !!this.actions.assignPlace.selected.locked
    },

    customFieldsCheckedAndSelected () {
      return hasPermission('field_segments_custom_fields') ?
        this.actions.customFields.filter(customField => {
          return customField.checked && customField.selected?.length > 0
        }) :
        []
    },

    deleteTagsCheckedAndSelected () {
      return this.actions.deleteTags.checked && this.actions.deleteTags.selected.length > 0
    },

    emptyRecommendationWarning () {
      const isEmptyTextAttached = this.addRecommendationsChecked && this.actions.addRecommendations.isTextAttached === true && this.actions.addRecommendations.text === ''
      const isEmptyTextReplaced = this.addRecommendationsChecked && this.actions.addRecommendations.isTextReplaced === true && this.actions.addRecommendations.text === ''

      if (isEmptyTextAttached) {
        return Translator.trans('segments.bulk.edit.recommendations.warning.empty.text.attach', { count: this.segments.length })
      }

      if (isEmptyTextReplaced) {
        return Translator.trans('segments.bulk.edit.recommendations.warning.empty.text.replace', { count: this.segments.length })
      }

      return ''
    },

    filteredTagsByTopic () {
      return this.topics.map(topic => {
        return {
          title: topic.attributes.title,
          id: topic.id,
          tags: this.tags
            .filter(tag => tag?.relationships?.topic?.data?.id === topic.id)
            .map(tag => {
              return {
                title: tag.attributes.title,
                id: tag.id,
              }
            }),
        }
      })
    },

    hasActions () {
      const addDeadline = this.actions.addDeadline.checked && this.actions.addDeadline.value !== ''
      const addRecommendationAction = this.actions.addRecommendations.checked && this.actions.addRecommendations.text
      const addTagsAction = this.actions.addTags.checked && this.actions.addTags.selected.length > 0
      const assignPlaceAction = this.actions.assignPlace.checked && Object.values(this.actions.assignPlace.selected).length > 0
      const assignSegmentAction = this.actions.assignSegment.checked && Object.values(this.actions.assignSegment.selected).length > 0
      const deleteTagsAction = this.actions.deleteTags.checked && this.actions.deleteTags.selected.length > 0
      const customFieldsAction = this.customFieldsCheckedAndSelected.length > 0

      return addDeadline || addRecommendationAction || addTagsAction || assignPlaceAction || assignSegmentAction || deleteTagsAction || customFieldsAction
    },

    hasPlaces () {
      return this.places.length > 0
    },

    hasSegments () {
      return this.segments.length > 0
    },

    isSingleSegmentSelected () {
      return this.segments.length === 1
    },

    lockedHintDismissibleKey () {
      return `${this.procedureId}:segmentsBulkEditLockedHint`
    },

    tags () {
      return Object.values(this.tagsItems).sort((a, b) => a.attributes.title.localeCompare(b.attributes.title, 'de', { sensitivity: 'base' }))
    },

    topics () {
      return Object.values(this.tagTopicsItems)
    },
  },

  methods: {
    ...mapActions('StatementSegment', {
      getSegment: 'get',
    }),

    ...mapActions('Tag', {
      listTags: 'list',
    }),

    ...mapActions('TagTopic', {
      listTagTopics: 'list',
    }),

    addCustomFieldsToActions () {
      this.customFieldDefinitions.forEach(customField => {
        const isMultiple = customField.attributes.fieldType === 'multiSelect'

        this.actions.customFields.push({
          checked: false,
          id: customField.id,
          isMultiple,
          label: customField.attributes.name,
          optionLabels: customField.attributes.options.map((option) => option.label),
          options: customField.attributes.options,
          selected: isMultiple ? [] : null,
          success: false,
        })
      })
    },

    /**
     * Apply selected actions.
     */
    apply () {
      this.busy = true

      const params = {
        addTagIds: this.actions.addTags.selected.map(tag => tag.id),
        removeTagIds: this.actions.deleteTags.selected.map(tag => tag.id),
        segmentIds: this.segments,
        // Text of DpEditor and attach bool to determine if the text is replaced or attached - default: true
        recommendationTextEdit: {
          text: this.actions.addRecommendations.text,
          attach: this.actions.addRecommendations.isTextAttached,
        },
      }

      if (this.customFieldsCheckedAndSelected.length > 0) {
        params.customFields = this.customFieldsCheckedAndSelected.map(({ id, isMultiple, selected, options }) => {
          // The labels of a field are unique, so a label identifies its option
          const optionIdOf = (label) => options.find(option => option.label === label)?.id

          return {
            id,
            value: isMultiple ? selected.map(optionIdOf) : optionIdOf(selected),
          }
        })
      }

      if (this.assignSegmentCheckedAndSelected) {
        params.assigneeId = this.actions.assignSegment.selected.id
      }

      if (this.assignPlaceCheckedAndSelected) {
        params.placeId = this.actions.assignPlace.selected.id
      }

      if (this.actions.addDeadline.checked && this.actions.addDeadline.value) {
        const isoDate = reformatDateString(this.actions.addDeadline.value)

        params.deadline = isoDate
      }

      dpRpc('segment.bulk.edit', params)
        .then((response) => {
          const rpcResult = this.getRpcResult(response.data)

          for (const property in this.actions) {
            if (property === 'customFields') {
              this.actions.customFields.forEach(customField => {
                customField.success = rpcResult
              })
            } else {
              this.actions[property].success = rpcResult
            }
          }
        })
        .catch(() => {
          for (const property in this.actions) {
            this.actions[property].success = false
          }
        })
        .finally(() => {
          // Always delete saved selection to ensure that no action is processed more than one time
          lscache.remove(`${this.procedureId}:toggledSegments`)
          lscache.remove(`${this.procedureId}:allSegments`)
          this.step = 3
          this.busy = false
        })
    },

    handlePageChange (page) {
      this.pagination.currentPage = page
    },

    handleSizeChange (size) {
      this.pagination.perPage = size
      this.pagination.currentPage = 1
    },

    handleConfirm () {
      this.step = 2
      this.loadSegmentsWithoutRecommendation()
    },

    /**
     * Load the selected segments in chunks, because all ids do not fit into one url, and keep
     * those without recommendation. They are locked by the chosen place, so the user is warned.
     */
    async loadSegmentsWithoutRecommendation () {
      const requestId = ++this.requestId
      const recommendationEdit = this.getRecommendationEdit()

      this.segmentsWithoutRecommendation = []
      this.hasSegmentsWithoutRecommendationError = false
      this.pagination.currentPage = 1

      // Recommendations are edited before the place is set, so every segment has one afterwards
      if (!this.isLockingPlaceSelected || recommendationEdit === 'fills') {
        this.isLoadingSegmentsWithoutRecommendation = false

        return
      }

      this.isLoadingSegmentsWithoutRecommendation = true

      try {
        const idChunks = []

        for (let start = 0; start < this.segments.length; start += SEGMENTS_FETCH_CHUNK_SIZE) {
          idChunks.push(this.segments.slice(start, start + SEGMENTS_FETCH_CHUNK_SIZE))
        }

        const responses = await Promise.all(idChunks.map(idChunk => dpApi.get(apiUrl('StatementSegment', 'list'), {
          /*
           * Relationships are only part of the response if they are included.
           * API 2.0: sparse fieldsets of included resources use the type name, not the relationship name.
           */
          fields: {
            AssignableUser: 'firstname,lastname',
            Statement: 'externId',
            StatementSegment: 'assignee,externId,parentStatement,recommendation,text',
          },
          filter: {
            idIsOneOf: {
              condition: {
                operator: 'IN',
                path: 'id',
                value: idChunk,
              },
            },
          },
          include: 'assignee,parentStatement',
        })))
        const loadedSegments = responses.flatMap(response => response.data.data)
        const assigneeNames = this.getAssigneeNames(responses.flatMap(response => response.data.included ?? []))

        // A newer request was started in the meantime, so this result is outdated
        if (requestId !== this.requestId) {
          return
        }

        const affectedSegments = recommendationEdit === 'empties' ?
          loadedSegments :
          loadedSegments.filter(segment => isEmptyHtml(segment.attributes.recommendation))

        this.segmentsWithoutRecommendation = affectedSegments.map(segment => this.toTableRow(segment, assigneeNames))
      } catch (error) {
        console.error(error)
        dplan.notify.notify('error', Translator.trans('error.api.generic'))

        if (requestId === this.requestId) {
          this.hasSegmentsWithoutRecommendationError = true
        }
      } finally {
        if (requestId === this.requestId) {
          this.isLoadingSegmentsWithoutRecommendation = false
        }
      }
    },

    getAssigneeNames (includedResources) {
      return Object.fromEntries(includedResources
        .filter(resource => resource.type === 'AssignableUser')
        .map(resource => [resource.id, `${resource.attributes.firstname} ${resource.attributes.lastname}`]))
    },

    /**
     * What the recommendation text of this bulk edit does to the stored recommendations: the same
     * rules as in the backend, where "attach" with an empty text changes nothing.
     * @return {'fills'|'empties'|'keeps'}
     */
    getRecommendationEdit () {
      const { isTextAttached, text } = this.actions.addRecommendations

      if (!isEmptyHtml(text)) {
        return 'fills'
      }

      return isTextAttached ? 'keeps' : 'empties'
    },

    toTableRow (segment, assigneeNames) {
      const assigneeId = segment.relationships?.assignee?.data?.id

      return {
        assigneeName: assigneeNames[assigneeId] ?? '—',
        externId: segment.attributes.externId,
        href: Routing.generate('dplan_statement_segments_list', {
          procedureId: this.procedureId,
          segment: segment.id,
          statementId: segment.relationships?.parentStatement?.data?.id,
        }),
        id: segment.id,
        text: segment.attributes.text,
      }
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

          // Add option to set unassigned to segments
          this.assignableUsers.push({
            name: Translator.trans('not.assigned'),
            id: null,
          })
        })
    },

    loadSegmentCustomFields () {
      const { fetchCustomFields } = useCustomFields()

      return fetchCustomFields(this.procedureId, {
        sourceEntity: 'PROCEDURE',
        targetEntity: 'SEGMENT',
      })
        .then(definitions => {
          this.customFieldDefinitions = definitions
        })
        .catch(() => { /* Notification already shown by useCustomFieldDefinitions */ })
    },

    fetchPlaces () {
      // `description`, `solved` and `locked` are not default fields, so they have to be requested
      return dpApi.get(apiUrl('Place'), {
        fields: {
          Place: [
            'description',
            ...(hasPermission('feature_segment_lock_by_workflow_place') ? ['locked'] : []),
            'name',
            'solved',
          ].join(),
        },
        sort: 'sortIndex',
      })
        .then(response => {
          this.places = response.data.data.map(place => {
            return {
              id: place.id,
              name: place.attributes.name,
              description: place.attributes.description,
              locked: place.attributes.locked,
              solved: place.attributes.solved,
            }
          })
        })
        .catch(err => console.error(err))
    },

    /**
     * Return result of specific action.
     * @param response {Object} The response that shall be parsed
     */
    getRpcResult (response) {
      return hasOwnProp(response, 0) && response[0]?.result === 'ok'
    },

    closeRecommendationModalAfterInsert (recommendation) {
      this.actions.addRecommendations.text = recommendation
      dplan.notify.notify('confirm', Translator.trans('recommendation.pasted'))
    },

    /**
     * Inserts the boilerplate text into the recommendation editor and records
     * the usage of the boilerplate for every segment selected for bulk edit.
     */
    insertBoilerplateText (text, boilerplateId, handleInsertText) {
      handleInsertText(text)

      if (boilerplateId && this.segments.length > 0 && hasPermission('feature_boilerplate_usage_list')) {
        return dpApi.post(
          Routing.generate('dplan_boilerplate_usage_create_bulk', { procedureId: this.procedureId, boilerplateId }),
          {},
          { segmentIds: this.segments },
        ).catch(() => {
          // Recording the usage is non-critical: the text was inserted regardless.
        })
      }

      return Promise.resolve()
    },

    openBoilerPlate () {
      if (hasPermission('area_admin_boilerplates')) {
        this.$refs.boilerPlateModal.toggleModal()
      }
    },

    toggleRecommendationModal () {
      this.$refs.recommendationModal.toggle()
    },

    selectedTags (customField) {
      // A singleSelect holds one label, a multiSelect a list of labels
      return [customField.selected].flat().map(label => ({ id: `${customField.id}:${label}`, title: label }))
    },

    /**
     * To load the SegmentsList with the same filters that were selected before
     * starting the BulkEdit flow, the current query hash is loaded from localStorage here
     * and applied to the return url.
     */
    setReturnLink () {
      const currentQueryHash = lscache.get(`${this.procedureId}:segments:currentQueryHash`)

      if (currentQueryHash) {
        this.returnLink = Routing.generate('dplan_segments_list_by_query_hash', {
          procedureId: this.procedureId,
          queryHash: currentQueryHash,
        })
      }
    },

    /**
     * Set selected segments from localStorage. In the (edge-)case there are no segments selected,
     * the stepTitle will reflect that fact; furthermore no controls will be enabled but the "Back to selection" button.
     */
    setSegments () {
      const segments = lscache.get(`${this.procedureId}:toggledSegments`)
      const allSegments = lscache.get(`${this.procedureId}:allSegments`)

      if (segments && allSegments) {
        this.hasLockedSelection = !!segments.hasLocked
        this.lockedCount = segments.lockedCount ?? 0
        const toggledIds = segments.toggledSegments.map(item => item.id)

        if (segments.trackDeselected === false) {
          this.segments = toggledIds
        } else if (segments.trackDeselected === true) {
          this.segments = segments.toggledSegments.length === 0 ? allSegments : allSegments.filter(segment => !toggledIds.includes(segment))
        }
      }
    },
  },

  created () {
    this.setReturnLink()
    this.setSegments()
  },

  mounted () {
    const promises = [
      this.listTagTopics(),
      this.listTags({ include: 'topic' }),
      this.fetchPlaces(),
    ]

    if (hasPermission('feature_statement_assignment')) {
      promises.push(this.fetchAssignableUsers())
    }

    if (hasPermission('field_segments_custom_fields')) {
      promises.push(this.loadSegmentCustomFields())
    }

    Promise.all(promises)
      .then(() => {
        if (hasPermission('field_segments_custom_fields')) {
          this.addCustomFieldsToActions()
        }
      })
      .then(() => {
        this.isLoading = false
      })
    if (this.segments.length === 1) {
      this.getSegment({ id: this.segments[0], include: 'tags,tags.topic' })
        .then(() => {
          this.segmentDataLoaded = true
        })
    }
  },
}
</script>
