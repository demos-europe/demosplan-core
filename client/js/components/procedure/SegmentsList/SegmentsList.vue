<license>
  (c) 2010-present DEMOS plan GmbH.

  This file is part of the package demosplan,
  for more information see the license file.

  All rights reserved
</license>

<template>
  <div
    :class="{
      'top-0 left-0 flex flex-col w-full h-full fixed z-fixed bg-surface':
        isFullscreen,
    }"
  >
    <dp-inline-notification
      v-if="isReadOnly && !isFullscreen"
      :message="Translator.trans('procedure.archived.hint.segments')"
      :title="Translator.trans('procedure.archived.hint.title')"
      class="mt-4 mb-1"
      data-cy="segmentsList:readOnlyHint"
      type="info"
    />
    <dp-sticky-element
      border
      class="pt-2 pb-3"
      :class="{ 'fixed top-0 left-0 w-full px-2': isFullscreen }"
    >
      <div class="flex justify-between items-start py-2">
        <div class="flex items-start gap-2">
          <custom-search
            id="customSearch"
            ref="customSearch"
            :elasticsearch-field-definition="{
              entity: 'statementSegment',
              function: 'search',
              accessGroup: 'planner',
            }"
            :search-term="searchTerm"
            @change-fields="updateSearchFields"
            @search-focus="closeFilterSlidebar"
            @search="(term) => updateSearchQuery(term)"
            @reset="handleResetSearch"
          />
          <dp-button
            data-cy="segmentsList:openFilter"
            icon="sliders-horizontal"
            icon-size="small"
            :text="filterButtonText"
            variant="outline"
            @click="toggleFilterSlidebar"
          />
          <dp-button
            v-tooltip="Translator.trans('search.filter.reset')"
            data-cy="segmentsList:resetFilter"
            :disabled="noQuery"
            :text="Translator.trans('reset')"
            variant="outline"
            @click="resetQuery"
          />
        </div>
        <div class="flex items-center gap-1">
          <dp-button
            v-if="hasPermission('feature_segments_import_excel')"
            :href="
              Routing.generate('DemosPlan_procedure_import', {
                procedureId: procedureId,
              }) + '#ExcelImport'
            "
            :text="Translator.trans('import.options.xls')"
            data-cy="segmentsList:importOptionsXLS"
            icon="upload"
            icon-size="medium"
            variant="subtle"
          />

          <segments-export-modal
            v-if="canExportSegments"
            :applied-filters="appliedFiltersSummary"
            :is-export-disabled="!hasSegments"
            :search-term="searchTerm"
            :segment-count="exportSegmentCount"
            @export="handleExportSegments"
            @open="closeFilterSlidebar"
          />

          <dp-button
            :icon="isFullscreen ? 'compress' : 'expand'"
            :text="
              isFullscreen
                ? Translator.trans('editor.fullscreen.close')
                : Translator.trans('editor.fullscreen')
            "
            data-cy="editorFullscreen"
            icon-size="medium"
            variant="outline"
            hide-text
            @click="handleFullscreenMode"
          />
        </div>
      </div>
      <dp-bulk-edit-header
        v-if="selectedItemsCount > 0"
        :selected-items-text="Translator.trans('items.selected.multi.page', { count: selectedItemsCount })"
        class="mt-2"
        @reset-selection="resetSelection"
      >
        <template
          v-if="hasPermission('feature_segments_copy_to_clipboard')"
          v-slot:buttonRowStart
        >
          <dp-button
            :busy="isCopyingToClipboard"
            :disabled="selectionCopiedToClipboard"
            :text="selectionCopiedToClipboard ? Translator.trans('segments.copy.clipboard.done') : Translator.trans('segments.copy.clipboard')"
            variant="transparent"
            data-cy="segmentsList:copyToClipboard"
            icon="copy"
            @click.prevent="copySelectionToClipboard"
          />
        </template>
        <dp-button
          v-if="hasPermission('feature_segments_bulk_edit')"
          :text="Translator.trans('segments.bulk.edit')"
          variant="solid"
          @click.prevent="handleBulkEdit"
        />
      </dp-bulk-edit-header>
      <div
        v-show="!isLoading"
        class="flex items-end xl:items-center gap-2 my-3"
      >
        <dp-pager
          v-if="items.length && pagination.currentPage"
          :key="`pager1_${pagination.currentPage}_${pagination.count}`"
          :current-page="pagination.currentPage"
          :limits="pagination.limits"
          :per-page="pagination.perPage"
          :total-pages="pagination.totalPages"
          :total-items="pagination.total"
          @page-change="applyQuery"
          @size-change="handleSizeChange"
        />
        <div class="ml-auto flex flex-col xl:flex-row gap-2 items-end xl:items-center">
          <div class="flex items-center space-inline-xs">
            <dp-label
              class="mb-0"
              for="applySortSelection"
              :text="Translator.trans('sorting')"
            />
            <dp-select
              id="applySortSelection"
              data-cy="segmentsList:sort"
              :options="sortOptions"
              :selected="selectedSort"
              @select="applySort"
            />
          </div>
          <dp-column-selector
            v-if="customFieldsReady && (!hasBookmarks || isBookmarkStateInitialized)"
            :key="columnSelectorKey"
            appearance="subtle"
            data-cy="segmentsList:selectableColumns"
            has-reset-option
            has-select-all-option
            :initial-selection="currentSelection"
            :local-storage-key="hasBookmarks ? null : 'segmentList'"
            :selectable-columns="selectableColumns"
            :use-local-storage="!hasBookmarks"
            @reset="resetColumnSelection"
            @selection-changed="setCurrentSelection"
          />
        </div>
      </div>
    </dp-sticky-element>

    <dp-loading
      v-if="isLoading"
      class="u-mt"
    />

    <template v-else>
      <template v-if="items.length > 0">
        <image-modal
          ref="imageModal"
          data-cy="segment:imgModal"
        />
        <div
          id="segmentsListScrollContainer"
          ref="scrollContainer"
          class="overflow-x-auto scrollbar-none isolate"
        >
          <dp-data-table
            ref="dataTable"
            :key="columnSelectorKey"
            :class="{ 'px-2': isFullscreen, 'scrollbar-none': !isFullscreen }"
            :header-fields="availableHeaderFields"
            :is-selectable="hasPermission('feature_segments_bulk_edit') || hasPermission('feature_segments_copy_to_clipboard')"
            :items="items"
            :multi-page-all-selected="allSelectedVisually"
            :multi-page-selection-items-toggled="toggledItems.length"
            :multi-page-selection-items-total="allItemsCount"
            :should-be-selected-items="currentlySelectedItems"
            class="min-h-12"
            column-storage-key="segmentsList"
            column-width-storage-key="segmentsListColumnWidths"
            data-cy="segmentsList"
            density="spacious"
            track-by="id"
            has-borders
            has-flyout
            has-sticky-header
            is-columns-draggable
            is-resizable
            :lock-checkbox-by="canUnlock ? false : 'isPlaceLocked'"
            :lock-checkbox-hint="Translator.trans('segment.lock.hint')"
            @columns-reordered="selectionCopiedToClipboard = false"
            @items-toggled="handleToggleItem"
            @select-all="handleSelectAll"
          >
            <template v-slot:header-tags>
              <span class="inline-flex items-center">
                {{ Translator.trans("segment.tags") }}
                <addon-wrapper
                  v-if="hasStyledTopicalTags"
                  hook-name="tag.extend.form"
                  :addon-props="{ demosplanUi, isIconOnly: true }"
                />
              </span>
            </template>
            <template v-slot:externId="rowData">
              <!-- Negative margins align the id with the column header; the gap keeps the id and unlock buttons from being clicked by mistake -->
              <div class="flex items-center gap-1 whitespace-nowrap">
                <dp-popover
                  v-if="statementsObject[rowData.relationships?.parentStatement?.data?.id]"
                  :aria-label="`#${rowData.attributes.externId} ${Translator.trans('details.show')}`"
                  :panel-label="`${Translator.trans('segment')} ${rowData.attributes.externId}`"
                  :top-boundary="getTableHeader"
                  class="-my-[4px] -ml-[10px] text-base!"
                  variant="subtle"
                >
                  <template v-slot:trigger>
                    #{{ rowData.attributes.externId }}
                  </template>
                  <statement-meta-tooltip
                    :assignable-users="assignableUsers"
                    :statement="statementsObject[rowData.relationships.parentStatement.data.id]"
                    :segment="rowData"
                    :places="places"
                  />
                </dp-popover>
                <span v-else>
                  #{{ rowData.attributes.externId }}
                </span>
                <dp-button
                  v-if="canUnlock && rowData.isPlaceLocked"
                  :text="Translator.trans('segment.unlock.click.hint')"
                  class="-my-1 text-interactive bg-transparent! border-transparent! hover:bg-interactive-subtle-hover!"
                  icon="prohibit"
                  icon-weight="fill"
                  variant="subtle"
                  hide-text
                  @click="openUnlockModal(rowData)"
                />
              </div>
            </template>
            <template v-slot:statementStatus="rowData">
              <status-badge
                class="mt-0.5 max-w-fit !block o-hellip--nowrap"
                :status="
                  statementsObject[
                    rowData.relationships?.parentStatement?.data?.id
                  ]?.attributes?.status
                "
              />
            </template>
            <template v-slot:internId="rowData">
              <div class="o-hellip__wrapper">
                <div
                  v-tooltip="
                    statementsObject[
                      rowData.relationships?.parentStatement?.data?.id
                    ]?.attributes?.internId
                  "
                  class="o-hellip--nowrap text-right"
                  dir="rtl"
                >
                  {{
                    statementsObject[
                      rowData.relationships?.parentStatement?.data?.id
                    ]?.attributes?.internId
                  }}
                </div>
              </div>
            </template>
            <template v-slot:submitter="rowData">
              <ul class="o-list max-w-12">
                <li
                  v-if="
                    statementsObject[
                      rowData.relationships?.parentStatement?.data?.id
                    ]?.attributes?.authorName !== ''
                  "
                  class="o-list__item o-hellip--nowrap"
                >
                  {{
                    statementsObject[
                      rowData.relationships?.parentStatement?.data?.id
                    ]?.attributes?.authorName
                  }}
                </li>
                <li
                  v-else
                  class="o-list__item o-hellip--nowrap"
                >
                  {{
                    statementsObject[
                      rowData.relationships?.parentStatement?.data?.id
                    ]?.attributes?.submitName
                  }}
                </li>
              </ul>
            </template>
            <template v-slot:organisation="rowData">
              {{
                statementsObject[
                  rowData.relationships?.parentStatement?.data?.id
                ]?.attributes?.initialOrganisationName
              }}
            </template>
            <template v-slot:place="rowData">
              {{
                placesObject[rowData.relationships.place.data.id].attributes
                  .name
              }}
            </template>
            <template v-slot:text="rowData">
              <text-content-renderer
                class="overflow-word-break c-styled-html"
                :text="rowData.attributes.text"
              />
            </template>
            <template v-slot:recommendation="rowData">
              <div class="flex flex-col">
                <div v-cleanhtml="rowData.attributes.recommendation || '-'" />
                <span
                  v-if="
                    hasPermission('feature_enable_recommendation_versions') &&
                      rowData.attributes.currentRecommendationVersionNumber
                  "
                  class="text-neutral-base"
                  :class="{
                    'mt-2': !recommendationHasHtmlTags(
                      rowData.attributes.recommendation
                    ),
                  }"
                >
                  {{ Translator.trans("version") }}:
                  {{ formatRecommendationVersionNumber(rowData.attributes.currentRecommendationVersionNumber) }}
                </span>
              </div>
            </template>
            <template v-slot:tags="rowData">
              <addon-wrapper
                v-if="hasStyledTopicalTags"
                hook-name="tag.style.segments.list"
                :addon-props="{
                  demosplanUi,
                  tags: getTagsBySegment(rowData.id),
                }"
              />
              <span
                v-for="tag in getTagsBySegment(rowData.id)"
                v-else
                :key="tag.id"
                class="rounded-md color--grey-dark bg-color--grey-light-2 px-1 py-0.5 mx-0.5 my-1 inline-block"
              >
                {{ tag.attributes.title }}
              </span>
            </template>
            <template
              v-for="customField in selectedCustomFields"
              :key="customField.field"
              v-slot:[customField.field]="rowData"
            >
              <div>
                {{
                  getCustomFieldOptionLabel(
                    rowData.attributes.customFields,
                    customField.fieldId
                  )
                }}
              </div>
            </template>
            <template v-slot:flyout="rowData">
              <!-- The padding sits on the trigger content, so its tooltip covers the whole button but not the open menu -->
              <dp-flyout
                :aria-label="Translator.trans('segment.actions', { id: rowData.attributes.externId })"
                button-classes="p-0"
                data-cy="segmentsList:flyoutEditMenu"
              >
                <template v-slot:trigger>
                  <span
                    v-tooltip="Translator.trans('segment.actions', { id: rowData.attributes.externId })"
                    class="block px-1 py-0.5"
                  >
                    <i
                      class="fa fa-ellipsis-h"
                      aria-hidden="true"
                    />
                  </span>
                </template>
                <a
                  v-if="hasPermission('feature_segment_recommendation_edit')"
                  class="block leading-[2] whitespace-nowrap"
                  :href="
                    Routing.generate('dplan_statement_segments_list', {
                      procedureId: procedureId,
                      segment: rowData.id,
                      statementId:
                        rowData.relationships?.parentStatement?.data?.id,
                    })
                  "
                  data-cy="segmentsList:segmentsRecommendationsCreate"
                  rel="noopener"
                  @click="storeNavigationContextInLocalStorage"
                >
                  {{ Translator.trans("segments.recommendations.create") }}
                </a>
                <a
                  class="block leading-[2] whitespace-nowrap"
                  :href="
                    Routing.generate('dplan_statement_segments_list', {
                      action: 'details',
                      procedureId: procedureId,
                      segment: rowData.id,
                      statementId:
                        rowData.relationships?.parentStatement?.data?.id,
                    })
                  "
                  data-cy="segmentsList:edit"
                  rel="noopener"
                  @click="storeNavigationContextInLocalStorage"
                >
                  {{ Translator.trans("details") }}
                </a>
                <!-- Version history view -->
                <button
                  v-if="hasPermission('feature_segment_content_changes_view')"
                  type="button"
                  class="btn--blank o-link--default block leading-[2] whitespace-nowrap"
                  data-cy="segmentsList:segmentVersionHistory"
                  @click.prevent="
                    showVersionHistory(rowData.id, rowData.attributes.externId)
                  "
                >
                  {{ Translator.trans("history") }}
                </button>
                <button
                  v-if="hasPermission('feature_segment_send_via_mail')"
                  type="button"
                  class="btn--blank o-link--default block leading-[2] whitespace-nowrap"
                  data-cy="segmentsList:segmentSendViaMail"
                  @click.prevent="showSendViaMail(rowData.id, rowData.attributes.externId)"
                >
                  {{ Translator.trans('segment.send.via.email') }}
                </button>
                <a
                  v-if="hasPermission('feature_read_source_statement_via_api')"
                  class="block leading-[2] whitespace-nowrap"
                  :class="{
                    'is-disabled':
                      getOriginalPdfAttachmentHashBySegment(rowData) === null,
                  }"
                  data-cy="segmentsList:originalPDF"
                  target="_blank"
                  :href="
                    Routing.generate('core_file_procedure', {
                      hash: getOriginalPdfAttachmentHashBySegment(rowData),
                      procedureId: procedureId,
                    })
                  "
                  rel="noopener noreferrer"
                >
                  {{ Translator.trans("original.pdf") }}
                </a>
              </dp-flyout>
            </template>
            <template v-slot:deadline="rowData">
              {{
                rowData.attributes.deadline
                  ? formatDate(rowData.attributes.deadline)
                  : ""
              }}
            </template>
          </dp-data-table>
        </div>
        <dp-table-scrollbar
          v-show="scrollbarVisible"
          ref="scrollBar"
          :is-fullscreen="isFullscreen"
          :scroll-percent="scrollPercent"
          :thumb-style="thumbStyle"
          controls="segmentsListScrollContainer"
          @thumb-mousedown="onThumbMousedown"
        />
      </template>

      <dp-inline-notification
        v-else
        :class="{ 'mx-2': isFullscreen }"
        :message="Translator.trans('segments.none')"
        type="info"
      />
    </template>
    <segment-unlock-modal
      v-if="canUnlock"
      ref="unlockModal"
      :assignable-users="unlockAssignableUsers"
      :places="places"
      @unlock="
        (payload) =>
          unlockSegment(payload, () => applyQuery(pagination.currentPage))
      "
    />
  </div>
</template>

<script>
import * as demosplanUi from '@demos-europe/demosplan-ui'
import {
  CleanHtml,
  dpApi,
  DpBulkEditHeader,
  DpButton,
  DpColumnSelector,
  DpDataTable,
  DpFlyout,
  DpInlineNotification,
  DpLabel,
  DpLoading,
  DpPager,
  DpPopover,
  dpRpc,
  DpSelect,
  DpStickyElement,
  DpTableScrollbar,
  formatDate,
  hasOwnProp,
  tableSelectAllItems,
} from '@demos-europe/demosplan-ui'
import { CUSTOM_FIELD_GROUP_PREFIX, useApiPlatformFilters } from '@DpJs/composables/useApiPlatformFilters'
import { mapActions, mapGetters, mapMutations, mapState } from 'vuex'
import AddonWrapper from '@DpJs/components/addon/AddonWrapper.vue'
import { apiUrl } from '@DpJs/store/core/VuexApiRoutes'
import CustomSearch from './CustomSearch.vue'
import fullscreenModeMixin from '@DpJs/components/shared/mixins/fullscreenModeMixin'
import ImageModal from '@DpJs/components/shared/ImageModal.vue'
import loadAddonComponents from '@DpJs/lib/addon/loadAddonComponents'
import lscache from 'lscache'
import paginationMixin from '@DpJs/components/shared/mixins/paginationMixin'
import SegmentsExportModal from './SegmentsExportModal.vue'
import SegmentUnlockModal from '@DpJs/components/procedure/StatementSegmentsList/SegmentUnlockModal.vue'
import StatementMetaTooltip from '@DpJs/components/statement/StatementMetaTooltip.vue'
import StatusBadge from '../Shared/StatusBadge.vue'
import tableScrollbarMixin from '@DpJs/components/shared/mixins/tableScrollbarMixin'
import TextContentRenderer from '@DpJs/components/shared/TextContentRenderer.vue'
import { useCustomFields } from '@DpJs/composables/useCustomFields'
import { useSegmentUnlock } from '@DpJs/composables/useSegmentUnlock'

const SEGMENT_EXPORT_ROUTES = {
  xlsx_normal: 'dplan_segment_xlsx_export',
  csv_normal: 'dplan_segment_csv_export',
}

// Shown for a filter value without a known label, so no raw UUID is shown
const UNRESOLVED_LABEL_PLACEHOLDER = '…'

export default {
  name: 'SegmentsList',

  components: {
    AddonWrapper,
    CustomSearch,
    DpBulkEditHeader,
    DpButton,
    DpColumnSelector,
    DpDataTable,
    DpFlyout,
    DpInlineNotification,
    DpLabel,
    DpLoading,
    DpPager,
    DpPopover,
    DpSelect,
    DpStickyElement,
    DpTableScrollbar,
    ImageModal,
    SegmentsExportModal,
    SegmentUnlockModal,
    StatementMetaTooltip,
    StatusBadge,
    TextContentRenderer,
  },

  directives: {
    cleanhtml: CleanHtml,
  },

  mixins: [
    fullscreenModeMixin,
    paginationMixin,
    tableScrollbarMixin,
    tableSelectAllItems,
  ],

  props: {
    currentUserId: {
      type: String,
      required: true,
    },

    // Filter definitions from segmentsFilterNames.yaml, used in export modal
    filterNames: {
      type: Object,
      required: false,
      default: () => ({}),
    },

    initialFilter: {
      type: [Object, Array],
      default: () => ({}),
    },

    initialSearchTerm: {
      type: String,
      required: false,
      default: '',
    },

    // An empty value arrives as [] from twig
    initialViewSettings: {
      type: [Object, Array],
      required: false,
      default: () => ({}),
    },

    isReadOnly: {
      type: Boolean,
      required: false,
      default: false,
    },

    procedureId: {
      required: true,
      type: String,
    },
  },

  emits: ['resetFilters'],

  setup () {
    const { unlockModal, openUnlockModal, unlockSegment } = useSegmentUnlock()
    const { transformFiltersToApiPlatform } = useApiPlatformFilters()

    return { unlockModal, openUnlockModal, unlockSegment, transformFiltersToApiPlatform }
  },

  data () {
    return {
      appliedFilterQuery: this.initialFilter,
      currentQueryHash: '',
      columnSelectorKey: 0,
      currentSelection: [],
      customFieldDefinitions: [],
      customFieldsReady: !hasPermission('field_segments_custom_fields'),
      defaultPagination: {
        currentPage: 1,
        limits: [10, 25, 50, 100],
        perPage: 10,
      },
      demosplanUi,
      hasStyledTopicalTags: false,
      headerFieldsAvailable: [
        {
          field: 'externId',
          label: Translator.trans('id'),
          colWidth: '120px',
          initialMinWidth: 120,
          fixed: true,
        },
        {
          field: 'statementStatus',
          label: Translator.trans('statement.status'),
          colWidth: '180px',
          initialMinWidth: 180,
        },
        {
          field: 'internId',
          label: Translator.trans('internId.shortened'),
          colWidth: '120px',
          initialMinWidth: 120,
        },
        {
          field: 'deadline',
          label: Translator.trans('deadline'),
          colWidth: '180px',
          initialMinWidth: 180,
        },
        {
          field: 'submitter',
          label: Translator.trans('submitter'),
          colWidth: '180px',
          initialMinWidth: 180,
        },
        {
          field: 'organisation',
          label: Translator.trans('organisation'),
          colWidth: '180px',
          initialMinWidth: 180,
        },
        {
          field: 'text',
          label: Translator.trans('text'),
          colWidth: '270px',
          initialMinWidth: 270,
        },
        {
          field: 'recommendation',
          label: Translator.trans('segment.recommendation'),
          colWidth: '180px',
          initialMinWidth: 180,
        },
        {
          field: 'tags',
          label: Translator.trans('segment.tags'),
          colWidth: '270px',
          initialMinWidth: 270,
        },
        {
          field: 'place',
          label: Translator.trans('workflow.place'),
          colWidth: '180px',
          initialMinWidth: 180,
        },
      ],
      isCopyingToClipboard: false,
      isInitialViewApplied: false,
      isPageResetRequested: false,
      isLoading: true,
      lsKey: {
        // LocalStorage keys
        allSegments: `${this.procedureId}:allSegments`,
        currentQueryHash: `${this.procedureId}:segments:currentQueryHash`,
        selectedSort: `${this.procedureId}:segmentsListSelectedSort`,
        toggledSegments: `${this.procedureId}:toggledSegments`,
      },
      // SessionStorage keys
      tabKey: {
        // Query hash the stored page belongs to
        pageQueryHash: `${this.procedureId}:segmentsListPageQueryHash`,
        selectedColumns: 'segmentList',
        selectedSort: `${this.procedureId}:segmentsListSelectedSort`,
      },
      pagination: {},
      searchTerm: this.initialSearchTerm,
      searchFieldsSelected: [],
      selectedSort: '',
      selectionCopiedToClipboard: false,
    }
  },

  computed: {
    ...mapState('AssignableUser', {
      assignableUsersObject: 'items',
    }),

    ...mapState('CustomField', {
      customFields: 'items',
    }),

    ...mapState('FilterFlyout', {
      groupedFilterOptions: 'groupedOptions',
      ungroupedFilterOptions: 'ungroupedOptions',
    }),

    ...mapGetters('FilterFlyout', [
      'getFilterQuery',
      'getIsExpandedByCategoryId',
      'getLastAppliedFilterQuery',
    ]),

    ...mapState('Orga', {
      orgaObject: 'items',
    }),

    ...mapState('Place', {
      placesObject: 'items',
    }),

    ...mapState('SegmentSlidebar', [
      'slidebar',
    ]),

    ...mapState('Statement', {
      statementsObject: 'items',
    }),

    ...mapState('StatementSegment', {
      segmentsObject: 'items',
    }),

    ...mapState('Tag', {
      tagsObject: 'items',
    }),

    ...mapState('Bookmark', {
      currentBookmarkId: 'currentBookmarkId',
      isBookmarkStateInitialized: 'isBookmarkStateInitialized',
    }),

    assignableUsers () {
      return Object.keys(this.assignableUsersObject).length ?
        Object.values(this.assignableUsersObject).map((user) => ({
          name: user.attributes.firstname + ' ' + user.attributes.lastname,
          id: user.id,
        })) :
        []
    },

    defaultColumnSelection () {
      const columns = ['place', 'text']

      if (this.hasDeadlineColumn) {
        columns.unshift('deadline')
      }

      return columns
    },

    hasDeadlineColumn () {
      return hasPermission('field_statement_deadline')
    },

    canExportSegments () {
      return hasPermission('feature_segments_list_export_xlsx') || hasPermission('feature_segments_list_export_csv')
    },

    hasBookmarks () {
      return hasPermission('feature_procedure_user_filter_sets')
    },

    // Passed as headerFields to DpDataTable
    availableHeaderFields () {
      const externIdField = this.headerFieldsAvailable.find(
        (el) => el.field === 'externId',
      )
      const userHeaderFields = this.headerFields.filter(
        (el) =>
          el.field !== 'externId' &&
          (el.field !== 'deadline' || this.hasDeadlineColumn),
      )

      if (!hasPermission('field_segments_custom_fields')) {
        return [
          externIdField, // Always include externId and make it the first element
          ...userHeaderFields, // Columns selected by the user
        ]
      }

      const selectedCustomFields = this.customFieldDefinitions
        .filter((definition) =>
          this.currentSelection.includes(`customField_${definition.id}`),
        )
        .map((definition) => ({
          field: `customField_${definition.id}`,
          label: definition.attributes.name,
          colWidth: '180px',
          initialMinWidth: 180,
        }))

      return [
        externIdField, // Always include externId and make it the first element
        ...userHeaderFields, // Columns selected by the user
        ...selectedCustomFields, // Custom field columns selected by the user
      ]
    },

    canUnlock () {
      return hasPermission('feature_administrate_segment_lock')
    },

    // Assignable users including the "not assigned" option, used as the unlock modal default
    unlockAssignableUsers () {
      return [
        { name: Translator.trans('not.assigned'), id: 'noAssigneeId' },
        ...this.assignableUsers,
      ]
    },

    // Filter categories for the export modal, shaped [{ label, values: [String] }]
    appliedFiltersSummary () {
      return [...this.filterSummaryStatic, ...this.filterSummaryCustomFields]
    },

    // Overrides tableSelectAllItems mixin to exclude locked segments from selection for users without unlock permission
    currentlySelectedItems () {
      const toggledIds = new Set(this.toggledItems.map((item) => item.id))
      let selected

      if (this.trackDeselected) {
        selected =
          this.toggledItems.length === 0 ?
            this.items.filter((item) => this.canUnlock || !item.isPlaceLocked) :
            this.items.filter(
              (item) =>
                (this.canUnlock || !item.isPlaceLocked) &&
                  !toggledIds.has(item.id),
            )
      } else {
        selected = this.toggledItems
      }

      return selected.reduce((acc, el) => ({ ...acc, [el.id]: true }), {})
    },

    /*
     * Number of segments the export would cover: the manual selection if one is active, otherwise
     * all filtered/searched segments. Uses `pagination.total` rather than `allItemsCount` - the
     * latter gets silently overwritten by fetchSegmentIds()'s background RPC shortly after load,
     * which can resolve to 0 independently of the actual filtered result count (separate bug).
     */
    exportSegmentCount () {
      return this.selectedItemsCount > 0 ? this.selectedItemsCount : (this.pagination.total || 0)
    },

    filterButtonText () {
      return this.queryIds.length > 0 ?
        `${Translator.trans('filter')} (${this.queryIds.length})` :
        Translator.trans('filter')
    },

    // Custom field categories of the applied filter, ordered like the filter panel
    filterSummaryCustomFields () {
      const valuesByFieldId = {}

      Object.values(this.getLastAppliedFilterQuery).forEach((filter) => {
        const { memberOf, value } = filter.condition ?? {}

        if (memberOf?.startsWith(CUSTOM_FIELD_GROUP_PREFIX) !== true) {
          return
        }

        const fieldId = memberOf.slice(CUSTOM_FIELD_GROUP_PREFIX.length)

        valuesByFieldId[fieldId] = [...(valuesByFieldId[fieldId] ?? []), value]
      })

      return this.customFieldDefinitions
        .filter((definition) => valuesByFieldId[definition.id])
        .map((definition) => ({
          label: definition.attributes.name,
          values: valuesByFieldId[definition.id].map((optionId) => this.filterSummaryLabels[optionId] ?? UNRESOLVED_LABEL_PLACEHOLDER),
        }))
    },

    // Option label by filter value id, sourced from the filter flyout's fetched options
    filterSummaryLabels () {
      // Seed the unassigned label so it resolves regardless of which category was fetched
      const labels = { unassigned: Translator.trans('not.assigned') }

      Object.values(this.groupedFilterOptions).forEach((groups) =>
        groups.forEach((group) =>
          group.options.forEach((option) => {
            labels[option.id] = option.label
          })))

      Object.values(this.ungroupedFilterOptions).forEach((options) =>
        options.forEach((option) => {
          labels[option.id] = option.label
        }))

      return labels
    },

    // Static filter categories of the applied filter, ordered as applied
    filterSummaryStatic () {
      const valuesByPath = {}

      Object.values(this.getLastAppliedFilterQuery).forEach((filter) => {
        // Custom fields are summarized in filterSummaryCustomFields
        if (!filter.condition || filter.condition.memberOf?.startsWith(CUSTOM_FIELD_GROUP_PREFIX) === true) {
          return
        }

        const { path, value } = filter.condition

        valuesByPath[path] = [...(valuesByPath[path] ?? []), value ?? 'unassigned']
      })

      return Object.entries(valuesByPath).map(([path, values]) => {
        const labelKey = Object.values(this.filterNames).find(
          (filterName) => filterName.rootPath === path,
        )?.labelTranslationKey

        return {
          label: Translator.trans(labelKey ?? path),
          values: values.map((id) => this.filterSummaryLabels[id] ?? UNRESOLVED_LABEL_PLACEHOLDER),
        }
      })
    },

    hasLockedInSelection () {
      return this.lockedInSelectionCount > 0
    },

    hasSegments () {
      return !this.isLoading && this.items.length > 0
    },

    headerFields () {
      return this.headerFieldsAvailable.filter((headerField) =>
        this.currentSelection.includes(headerField.field),
      )
    },

    items () {
      return Object.values(this.segmentsObject)
        .map((segment) => ({
          ...segment,
          isPlaceLocked: !!this.placesObject[segment.relationships?.place?.data?.id]?.attributes?.locked,
        }))
    },

    /*
     * Count of locked segments in the current selection (loaded items only).
     * Only relevant for users who can unlock — others cannot select locked segments.
     * Used to flag the bulk-edit flow to restrict actions to place/assignee only.
     */
    lockedInSelectionCount () {
      if (!this.canUnlock) {
        return 0
      }

      return this.items.filter(
        (item) => item.isPlaceLocked && this.currentlySelectedItems[item.id],
      ).length
    },

    noQuery () {
      return (
        this.searchTerm === '' &&
        this.searchFieldsSelected.length === 0 &&
        Array.isArray(this.appliedFilterQuery) &&
        this.appliedFilterQuery.length === 0
      )
    },

    places () {
      return Object.keys(this.placesObject).length ?
        Object.values(this.placesObject).map((place) => ({
          name: place.attributes.name,
          id: place.id,
          locked: place.attributes.locked,
        })) :
        []
    },

    queryIds () {
      let ids = []

      if (
        Array.isArray(this.appliedFilterQuery) === false &&
        Object.values(this.appliedFilterQuery).length > 0
      ) {
        ids = Object.values(this.appliedFilterQuery)
          .filter((el) => el.condition) // Remove group objects
          .map((el) => {
            if (!el.condition.value) {
              return 'unassigned'
            }

            return el.condition.value
          })
      }

      return ids
    },

    /**
     * Returns both static and custom headerFields that can be selected in the ColumnSelector
     * @return {[string, string][]}
     */
    selectableColumns () {
      const staticColumns = this.headerFieldsAvailable
        // ExternId should always be displayed, so it shouldn't be selectable
        .filter(
          (el) => el.field !== 'externId' && (el.field !== 'deadline' || this.hasDeadlineColumn),
        )
        .map((headerField) => [headerField.field, headerField.label])

      if (!hasPermission('field_segments_custom_fields')) {
        return staticColumns
      }

      const customFields = this.customFieldDefinitions.map((definition) => [
        `customField_${definition.id}`,
        definition.attributes.name,
      ])

      return [...staticColumns, ...customFields]
    },

    selectedCustomFields () {
      if (!hasPermission('field_segments_custom_fields')) {
        return []
      }

      return this.customFieldDefinitions
        .filter((definition) =>
          this.currentSelection.includes(`customField_${definition.id}`),
        )
        .map((definition) => ({
          field: `customField_${definition.id}`,
          fieldId: definition.id,
        }))
    },

    sortOptions () {
      const sortOptions = [
        { value: 'externId-desc', label: Translator.trans('sort.externId.descending') },
        { value: 'externId-asc', label: Translator.trans('sort.externId.ascending') },
        { value: 'internId-desc', label: Translator.trans('sort.internId.descending') },
        { value: 'internId-asc', label: Translator.trans('sort.internId.ascending') },
        { value: 'submitName-desc', label: Translator.trans('sort.submitName.descending') },
        { value: 'submitName-asc', label: Translator.trans('sort.submitName.ascending') },
        { value: 'place-desc', label: Translator.trans('sort.place.descending') },
        { value: 'place-asc', label: Translator.trans('sort.place.ascending') },

      ]

      if (this.hasDeadlineColumn) {
        sortOptions.push(
          { value: 'deadline-desc', label: Translator.trans('sort.deadline.descending') },
          { value: 'deadline-asc', label: Translator.trans('sort.deadline.ascending') },
        )
      }

      return sortOptions
    },

    storageKeyPagination () {
      return `${this.currentUserId}:${this.procedureId}:paginationSegmentsList`
    },
  },

  watch: {
    currentSelection () {
      this.selectionCopiedToClipboard = false
    },

    toggledItems () {
      this.selectionCopiedToClipboard = false
    },
  },

  methods: {
    formatDate,
    ...mapActions('AssignableUser', {
      fetchAssignableUsers: 'list',
    }),

    ...mapActions('FilterFlyout', ['commitFilterQuery', 'updateFilterQuery']),

    ...mapActions('Place', {
      fetchPlaces: 'list',
    }),

    ...mapActions('StatementSegment', {
      fetchSegments: 'list',
    }),

    ...mapMutations('FilterFlyout', {
      setInitialFlyoutFilterIds: 'setInitialFlyoutFilterIds',
      setIsLoadingFilterFlyout: 'setIsLoading',
      setGroupedFilterOptions: 'setGroupedOptions',
      setUngroupedFilterOptions: 'setUngroupedOptions',
    }),

    ...mapMutations('SegmentSlidebar', {
      setSlidebarState: 'setContent',
      setCurrentQueryHash: 'setCurrentQueryHash',
    }),

    ...mapMutations('Bookmark', {
      setStoreSearchPhrase: 'setCurrentSearchPhrase',
      setStoreSorting: 'setCurrentSorting',
      setStoreSelectedColumns: 'setCurrentSelectedColumns',
      setStoreDefaultSelectedColumns: 'setDefaultSelectedColumns',
    }),

    ...mapActions('Bookmark', {
      resetToDefaultView: 'resetToDefaultView',
    }),

    /*
     * Initial load when no bookmark matches the URL. Unlike applyBookmarkSettings(null), this keeps the state
     * of the URL hash; without view settings in it, columns and sorting come from this browser tab.
     */
    applyInitialView () {
      this.initializeFilters()

      this.isInitialViewApplied = true

      // The backend drops empty columns and default sorting from view settings, so missing keys mean empty
      const hasUrlViewSettings = !Array.isArray(this.initialViewSettings) && Object.keys(this.initialViewSettings).length > 0

      if (hasUrlViewSettings) {
        const { selectedColumns, sorting } = this.initialViewSettings

        this.currentSelection = Array.isArray(selectedColumns) ? [...selectedColumns] : []
        this.selectedSort = sorting ?? ''
      } else {
        const tabColumns = this.getTabColumnSelection()
        const tabSort = this.getTabValue(this.tabKey.selectedSort)

        this.currentSelection = tabColumns ?? [...this.defaultColumnSelection]
        this.selectedSort = tabSort ?? ''

        // Bookmark saves and outgoing links use the query hash, so it has to hold the view shown
        if (tabColumns !== null || tabSort !== null) {
          this.updateQueryHash({ replace: true })
        }
      }

      this.setStoreSelectedColumns(this.currentSelection)
      this.setStoreSearchPhrase(this.searchTerm)
      this.setStoreSorting(this.selectedSort)

      this.columnSelectorKey++

      // The stored page may not exist for another filter, e.g. from the dashboard or a shared link
      const isSameList = !this.isPageResetRequested && this.getTabValue(this.tabKey.pageQueryHash) === this.currentQueryHash

      this.applyQuery(isSameList ? this.pagination.currentPage : 1)
    },

    async applyBookmarkSettings (bookmark) {
      // Only the first call restores a bookmark on page load; later ones are explicit selections
      const isRestore = !this.isInitialViewApplied

      this.isInitialViewApplied = true

      if (!bookmark) {
        await this.resetQuery()
        this.setDefaultView()

        return
      }

      const { searchPhrase, viewSettings, filter, queryHash } = bookmark.attributes
      const { selectedColumns, sorting } = viewSettings ?? {}

      // Apply search
      this.searchTerm = searchPhrase ?? ''
      this.setStoreSearchPhrase(this.searchTerm)

      // Apply columns
      this.currentSelection = Array.isArray(selectedColumns) ? selectedColumns : []
      this.setStoreSelectedColumns(this.currentSelection)
      localStorage.setItem('segmentList', JSON.stringify(this.currentSelection))
      this.columnSelectorKey++

      // Apply sorting
      this.selectedSort = sorting || ''
      this.setStoreSorting(this.selectedSort)

      const hasTabChanges = isRestore && this.applyTabChangesOnBookmark(bookmark.id)

      // Selecting a bookmark replaces unsaved changes; links without view settings reuse what was last shown
      this.setTabValue(this.tabKey.selectedColumns, this.currentSelection)
      this.setTabValue(this.tabKey.selectedSort, this.selectedSort)

      // Apply filters
      this.appliedFilterQuery = filter

      // Update query hash
      if (queryHash && this.currentQueryHash && queryHash !== this.currentQueryHash) {
        this.updateQueryHashInURL(this.currentQueryHash, queryHash)
        this.currentQueryHash = queryHash
        this.setCurrentQueryHash(queryHash)
      }

      // The bookmark's hash lacks the restored changes, but saving the bookmark uses the hash
      if (hasTabChanges) {
        this.updateQueryHash({ replace: true })
      }

      this.resetSelection()
      this.applyQuery(1)
    },

    // Unsaved column and sorting changes made on this bookmark in this tab; true if they differ from the bookmark
    applyTabChangesOnBookmark (bookmarkId) {
      const tabColumns = this.getTabColumnSelection(bookmarkId)
      const tabSort = this.getTabValue(this.tabKey.selectedSort, bookmarkId)
      // Order does not count, the backend sorts selected columns as well
      const hasColumnChanges = tabColumns !== null && (
        tabColumns.length !== this.currentSelection.length ||
        tabColumns.some(column => !this.currentSelection.includes(column))
      )
      const hasSortChange = tabSort !== null && tabSort !== this.selectedSort

      if (hasColumnChanges) {
        this.currentSelection = tabColumns
        this.setStoreSelectedColumns(tabColumns)
      }

      if (hasSortChange) {
        this.selectedSort = tabSort
        this.setStoreSorting(tabSort)
      }

      return hasColumnChanges || hasSortChange
    },

    applySort (sortValue) {
      this.selectedSort = sortValue

      if (this.hasBookmarks) {
        // Unsaved sorting only lasts for this browser tab
        this.setTabValue(this.tabKey.selectedSort, sortValue)
        this.setStoreSorting(sortValue)
        this.updateQueryHash()
      } else {
        lscache.set(this.lsKey.selectedSort, sortValue)
      }

      this.applyQuery(1)
    },

    applyQuery (page) {
      // Drop unapplied filter selections before reading getFilterQuery, then close the panel
      lscache.remove(this.lsKey.allSegments)
      lscache.remove(this.lsKey.toggledSegments)

      this.allItemsCount = null
      const { include, fields } = this.buildSegmentFetchOptions()

      const defaultFilter = {
        'parentStatementOfSegment.procedure.id': this.procedureId,
      }
      const filter = {
        ...this.transformFiltersToApiPlatform(this.getLastAppliedFilterQuery),
        ...defaultFilter,
      }

      const payload = {
        include,
        fields,
        pagination: true,
        order: this.getSortParams(),
        page,
        itemsPerPage: this.pagination.perPage,
        ...filter,
      }

      if (this.searchTerm !== '') {
        payload.search = {
          value: this.searchTerm,
          ...(this.searchFieldsSelected.length !== 0 ?
            { fieldsToSearch: this.searchFieldsSelected } :
            {}),
        }
      }

      this.isLoading = true
      this.fetchSegments(payload)
        .then((data) => {
          /**
           * We need to set the localStorage to be able to persist the last viewed page selected in the vue-sliding-pagination.
           */
          this.setLocalStorage(data.meta)
          this.setTabValue(this.tabKey.pageQueryHash, this.currentQueryHash)

          // Fake the count from meta info of paged request, until `fetchSegmentIds()` resolves
          this.allItemsCount = data.meta.totalItems
          this.updatePagination(data.meta)

          this.fetchBulkEditSegmentIds(payload.search)
        })
        .catch(() => {
          if (
            Object.keys(this.getLastAppliedFilterQuery).length > 0 ||
            this.searchTerm !== ''
          ) {
            this.resetQuery()
            dplan.notify.notify(
              'warning',
              Translator.trans('filter.reset.failed'),
            )
          } else {
            dplan.notify.notify('error', Translator.trans('error.generic'))
          }
        })
        .finally(() => {
          this.isLoading = false
          if (this.items.length > 0) {
            this.$nextTick(() => {
              this.$refs.imageModal.addClickListener(
                this.$refs.dataTable.$el.querySelectorAll('img'),
              )
            })
          }
        })
    },

    /*
     * Sends the list's filter, search, and sort parameters to the export.
     * The procedure comes from the route, so no sameProcedure filter is needed.
     */
    handleExportSegments ({ type }) {
      const selectedSegmentIds = this.resolveSelectedSegmentIds()

      const filter = {
        ...this.transformFiltersToApiPlatform(this.getLastAppliedFilterQuery),
        // The id filter also marks the export as a manual selection
        ...(selectedSegmentIds.length > 0 ? { id: selectedSegmentIds } : {}),
      }

      const orderedFields = this.$refs.dataTable?.orderedHeaderFields || this.availableHeaderFields

      const params = {
        procedureId: this.procedureId,
        ...filter,
        order: this.getSortParams(),
        columns: orderedFields.map(headerField => headerField.field).join(','),
      }

      if (this.searchTerm !== '') {
        params.search = {
          value: this.searchTerm,
          ...(this.searchFieldsSelected.length !== 0 ? { fieldsToSearch: this.searchFieldsSelected } : {}),
        }
      }

      globalThis.location.href = Routing.generate(SEGMENT_EXPORT_ROUTES[type], params)
    },

    /*
     * Builds the `include`/`fields` portion of a StatementSegment JSON:API request. Shared by
     * applyQuery() (the main list fetch) and fetchMissingSegments() (the supplemental fetch for
     * selected segments outside the currently loaded batch), so both requests always resolve the
     * same relationships/attributes and copying-to-clipboard never sees a different data shape
     * depending on where a segment's data came from.
     */
    buildSegmentFetchOptions () {
      const statementSegmentFields = [
        'assignee',
        'externId',
        'orderInProcedure',
        'parentStatement',
        'place',
        'recommendation',
        'tags',
        'text',
      ]

      if (this.hasDeadlineColumn) {
        statementSegmentFields.push('deadline')
      }

      const statementSegmentInclude = [
        'assignee',
        'parentStatement',
        'place',
        'tags',
      ]

      if (hasPermission('field_segments_custom_fields')) {
        statementSegmentFields.push('customFields')
      }

      if (hasPermission('feature_enable_recommendation_versions')) {
        statementSegmentFields.push('currentRecommendationVersionNumber')
      }

      /**
       * API Platform (3.0)
       *
       * Key naming convention:
       * - Main resource type: PascalCase - matches ResourceType::getName()
       * - Related resources: camelCase - matches relationship property names
       */
      const fields = {
        place: [
          'name',
          ...(hasPermission('feature_segment_lock_by_workflow_place') ? ['locked'] : []),
        ].join(),
        parentStatement: [
          'authoredDate',
          'authorName',
          'isSubmittedByCitizen',
          'initialOrganisationDepartmentName',
          'initialOrganisationName',
          'initialOrganisationStreet',
          'initialOrganisationHouseNumber',
          'initialOrganisationPostalCode',
          'initialOrganisationCity',
          'internId',
          'memo',
          'status',
          'submitDate',
          'submitName',
          'submitType',
        ].join(),
        StatementSegment: statementSegmentFields.join(),
        tags: [
          'title',
        ].join(),
      }

      return {
        include: statementSegmentInclude.join(),
        fields,
      }
    },

    copySelectionToClipboard () {
      const selectedIds = this.resolveSelectedSegmentIds()

      if (selectedIds.length === 0) {
        dplan.notify.notify('warning', Translator.trans('warning.entries.no.selected'))

        return
      }

      const missingIds = selectedIds.filter(id => !this.segmentsObject[id])
      const fetchMissing = missingIds.length > 0 ?
        this.fetchMissingSegments(missingIds) :
        Promise.resolve({ segmentsById: {}, statementsById: {}, placesById: {}, tagsById: {}, recommendationVersionsById: {} })

      this.isCopyingToClipboard = true

      fetchMissing
        .then(supplemental => this.copyTextToClipboard(this.buildClipboardText(selectedIds, supplemental)))
        .then(() => {
          dplan.notify.notify('confirm', Translator.trans('segments.copy.clipboard.success', { count: selectedIds.length }))
          this.selectionCopiedToClipboard = true
        })
        .catch(error => {
          console.error(error)
          this.selectionCopiedToClipboard = false
          dplan.notify.notify('error', Translator.trans('segments.copy.clipboard.error', { count: selectedIds.length }))
        })
        .finally(() => {
          this.isCopyingToClipboard = false
        })
    },

    /*
     * Builds the tab/newline-separated plain-text representation (Excel-paste target) of the
     * selected segments, matching the currently visible columns and their drag&drop order.
     * `supplemental` provides data for segment ids not yet in the Vuex store (see
     * fetchMissingSegments) and must be merged in locally rather than read from `this.*` directly,
     * since it is never committed to the store.
     */
    buildClipboardText (selectedIds, supplemental) {
      const segmentsById = {
        ...this.segmentsObject,
        ...supplemental.segmentsById,
      }
      const context = {
        statementsById: {
          ...this.statementsObject,
          ...supplemental.statementsById,
        },
        placesById: {
          ...this.placesObject,
          ...supplemental.placesById,
        },
        tagsById: {
          ...this.tagsObject,
          ...supplemental.tagsById,
        },
        hasRecommendationVersions: hasPermission('feature_enable_recommendation_versions'),
      }
      const headerFields = this.$refs.dataTable?.orderedHeaderFields || this.availableHeaderFields

      return selectedIds
        .map(id => segmentsById[id])
        .map(segment => headerFields
          .map(headerField => this.sanitizeClipboardCell(segment ? this.getClipboardCellValue(headerField, segment, context) : ''))
          .join('\t'))
        .join('\n')
    },

    /*
     * The Clipboard API (`navigator.clipboard`) is only available in secure contexts (https or
     * localhost) — on a plain-http local dev domain it is `undefined`. Falls back to the classic
     * hidden-textarea + execCommand('copy') technique in that case, matching DpEditor.vue's cut().
     */
    copyTextToClipboard (text) {
      if (navigator.clipboard) {
        return navigator.clipboard.writeText(text)
      }

      return new Promise((resolve, reject) => {
        const textarea = document.createElement('textarea')

        textarea.value = text
        textarea.setAttribute('readonly', '')
        textarea.style.position = 'fixed'
        textarea.style.opacity = '0'
        document.body.appendChild(textarea)
        textarea.select()

        try {
          document.execCommand('copy')
          resolve()
        } catch (error) {
          reject(error)
        } finally {
          textarea.remove()
        }
      })
    },

    /**
     * Get all segment ids (without pagination) to save them in localStorage for bulk editing.
     * If 'feature_segment_lock_by_workflow_place' is active, users without `feature_administrate_segment_lock`
     * must not be able to bulk-edit segments whose workflow place is locked, so exclude them from the ID set.
     */
    fetchBulkEditSegmentIds (search) {
      const idsFilter = {
        ...this.getFilterQuery,
        sameProcedure: {
          condition: {
            path: 'parentStatement.procedure.id',
            value: this.procedureId,
          },
        },
      }

      if (hasPermission('feature_segment_lock_by_workflow_place') && !this.canUnlock) {
        idsFilter.placeNotLocked = {
          condition: {
            path: 'place.locked',
            value: false,
          },
        }
      }

      this.fetchSegmentIds({
        filter: idsFilter,
        search,
      })
    },

    formatRecommendationVersionNumber (versionNumber) {
      return versionNumber ? String(versionNumber).padStart(3, '0') : ''
    },

    getClipboardCellValue (headerField, segment, context) {
      if (headerField.field.startsWith('customField_')) {
        return this.getCustomFieldOptionLabel(segment.attributes.customFields, headerField.field.replace('customField_', ''))
      }

      switch (headerField.field) {
        case 'deadline':
          return segment.attributes.deadline ? formatDate(segment.attributes.deadline) : ''
        case 'externId':
          return segment.attributes.externId || ''
        case 'internId':
          return this.getClipboardParentStatement(segment, context)?.attributes.internId || ''
        case 'organisation':
          return this.getClipboardParentStatement(segment, context)?.attributes.initialOrganisationName || ''
        case 'place':
          return context.placesById[segment.relationships?.place?.data?.id]?.attributes.name || ''
        case 'recommendation':
          return this.getClipboardRecommendation(segment, context)
        case 'statementStatus': {
          const status = this.getClipboardParentStatement(segment, context)?.attributes.status

          return status ? Translator.trans(status) : ''
        }

        case 'submitter':
          return this.getClipboardSubmitter(segment, context)
        case 'tags':
          return (segment.relationships?.tags?.data || [])
            .map(tag => context.tagsById[tag.id]?.attributes?.title)
            .filter(Boolean)
            .join(', ')
        case 'text':
          return this.stripHtmlForClipboard(segment.attributes.text)
        default:
          return ''
      }
    },

    getClipboardParentStatement (segment, context) {
      return context.statementsById[segment.relationships?.parentStatement?.data?.id]
    },

    getClipboardRecommendation (segment, context) {
      const text = this.stripHtmlForClipboard(segment.attributes.recommendation) || '-'
      const versionNumber = context.hasRecommendationVersions ? this.formatRecommendationVersionNumber(segment.attributes.currentRecommendationVersionNumber) : ''

      return versionNumber ? `${text} ${Translator.trans('version')}: ${versionNumber}` : text
    },

    getClipboardSubmitter (segment, context) {
      const statement = this.getClipboardParentStatement(segment, context)

      if (!statement) {
        return ''
      }

      const parts = [statement.attributes.authorName || statement.attributes.submitName]

      if (statement.attributes.initialOrganisationName !== '') {
        parts.push(statement.attributes.initialOrganisationName)
      }

      // Drop empty parts so anonymous submissions do not end up with a leading separator
      return parts.filter(Boolean).join(', ')
    },

    initializeFilters () {
      const filters = this.initialFilter

      if (!Array.isArray(filters) && filters && Object.keys(filters).length) {
        Object.values(filters).forEach(filter => {
          if (!filter.condition) {
            return
          }

          this.updateFilterQuery({
            [filter.condition.value]: filter,
          })
        })
      }

      this.commitFilterQuery()
    },

    /*
     * Value kept for this browser tab, or null. With a bookmarkId, only if it was set on that bookmark
     * (null: no bookmark); without one, regardless of the bookmark.
     */
    getTabValue (key, bookmarkId) {
      try {
        const stored = JSON.parse(sessionStorage.getItem(key))
        const isMatch = bookmarkId === undefined || stored?.bookmarkId === bookmarkId

        return isMatch ? stored?.value ?? null : null
      } catch {
        return null
      }
    },

    getTabColumnSelection (bookmarkId) {
      const stored = this.getTabValue(this.tabKey.selectedColumns, bookmarkId)

      // An empty selection is valid, externId is always shown
      return Array.isArray(stored) ? stored : null
    },

    // Effective order of the list and its export: the user-selected sort, or the default order
    getSortParams () {
      const defaultOrder = {
        'parentStatementOfSegment.submit': 'asc',
        'parentStatementOfSegment.externId': 'asc',
        orderInProcedure: 'asc',
      }

      const sortPaths = {
        deadline: 'deadline',
        externId: 'externId',
        internId: 'parentStatementOfSegment.original.internId',
        place: 'place.sortIndex',
        submitName: 'parentStatementOfSegment.meta.submitName',
      }

      const [sortBy, direction] = this.selectedSort?.split('-') ?? []
      const sortPath = sortPaths[sortBy]

      return sortPath && direction ?
        { [sortPath]: direction } :
        defaultOrder
    },

    /**
     * Collapses tabs/newlines in a value so it cannot break the copied table's row/column structure
     * @param {*} value
     * @returns {string}
     */
    sanitizeClipboardCell (value) {
      return String(value ?? '').replace(/[\t\r\n]+/g, ' ').trim()
    },

    /**
     * Extracts plain text from an HTML string, discarding all markup.
     * DOMParser builds an inert document, so unlike assigning to innerHTML it neither loads
     * embedded resources nor lets event handlers such as `onerror` run on unsanitized input.
     * @param {string} html
     * @returns {string}
     */
    stripHtmlForClipboard (html) {
      if (!html) {
        return ''
      }

      return new DOMParser().parseFromString(html, 'text/html').body.textContent || ''
    },

    buildResourceMapById (resources) {
      return resources.reduce((resourceMap, resource) => {
        resourceMap[resource.id] = resource

        return resourceMap
      }, {})
    },

    buildResourceMapByType (resources, type) {
      return this.buildResourceMapById(resources.filter(resource => resource.type === type))
    },

    /*
     * Loads full attribute data for selected segment ids that aren't in the Vuex store yet — only
     * possible when "select all" spans more segments than the 1000-row main-fetch cap. Uses the
     * apiUrl helper to ensure we hit the same API version (3.0) as the main fetch. Deliberately
     * bypasses the mapped `fetchSegments` ('list') action, which would reset the currently displayed
     * table; the raw JSON:API response is turned into standalone lookup maps instead.
     */
    fetchMissingSegments (missingIds) {
      const { include, fields } = this.buildSegmentFetchOptions()
      const chunkSize = 200
      const idChunks = []

      for (let start = 0; start < missingIds.length; start += chunkSize) {
        idChunks.push(missingIds.slice(start, start + chunkSize))
      }

      const fetchChunk = idChunk => dpApi.get(apiUrl('StatementSegment', 'list'), {
        include,
        fields,
        id: idChunk,
      })

      return idChunks
        .reduce((chain, idChunk) => chain.then(responses => fetchChunk(idChunk).then(response => [...responses, response])), Promise.resolve([]))
        .then(responses => {
          const segments = responses.flatMap(response => response.data.data)
          const included = responses.flatMap(response => response.data.included || [])

          return {
            segmentsById: this.buildResourceMapById(segments),
            statementsById: this.buildResourceMapByType(included, 'Statement'),
            placesById: this.buildResourceMapByType(included, 'Place'),
            tagsById: this.buildResourceMapByType(included, 'Tag'),
          }
        })
    },

    fetchSegmentIds (payload) {
      return dpRpc('segment.load.id', payload).then(({ data }) => {
        const allSegments = data[0]?.result ?? []

        this.storeAllSegments(allSegments)
        this.allItemsCount = allSegments.length
      })
    },

    getCustomFieldOptionLabel (customFields, fieldId) {
      // A singleSelect stores one option id, a multiSelect a list of option ids
      const optionIds = new Set([customFields?.find((el) => el.id === fieldId)?.value ?? []].flat())
      const options = this.customFieldDefinitions.find(
        (customField) => customField.id === fieldId,
      )?.attributes.options ?? []

      return options
        .filter((option) => optionIds.has(option.id))
        .map((option) => option.label)
        .join(', ')
    },

    loadSegmentCustomFields () {
      const { fetchCustomFields } = useCustomFields()

      return fetchCustomFields(this.procedureId, {
        sourceEntity: 'PROCEDURE',
        targetEntity: 'SEGMENT',
      })
        .then((definitions) => {
          this.customFieldDefinitions = definitions
        })
        .catch(() => {
          /* Notification already shown by useCustomFieldDefinitions */
        })
        .finally(() => {
          this.customFieldsReady = true
        })
    },

    // The sticky table header, which the segment popovers must not cover
    getTableHeader () {
      // The header row is the sticky element, the thead around it scrolls away
      return this.$refs.dataTable?.$el?.querySelector('.c-data-table__sticky-header') ?? null
    },

    getTagsBySegment (id) {
      const segment = this.segmentsObject[id]
      const relatedTagIds =
        segment.relationships.tags &&
        segment.relationships.tags.data.map((tag) => tag.id)

      return relatedTagIds.map((id) => this.tagsObject[id])
    },

    /**
     * Returns the hash of the original statement attachment
     */
    getOriginalPdfAttachmentHashBySegment (segment) {
      if (!segment.relationships?.parentStatement?.data) {
        return null
      }

      const parentStatement = segment.rel('parentStatement')

      if (parentStatement.hasRelationship('attachments')) {
        const originalAttachment = Object.values(
          parentStatement.relationships.attachments.list(),
        ).find(
          (attachment) =>
            attachment.attributes.attachmentType === 'source_statement',
        )

        if (originalAttachment) {
          return originalAttachment.rel('file').attributes.hash
        }
      }

      return null
    },

    handleBulkEdit () {
      this.storeToggledSegments()
      // Persist currentQueryHash to load the filtered SegmentsList after returning from bulk edit flow.
      lscache.set(this.lsKey.currentQueryHash, this.currentQueryHash)
      globalThis.location.href = Routing.generate(
        'dplan_segment_bulk_edit_form',
        { procedureId: this.procedureId },
      )
    },

    handleResetSearch () {
      this.resetSearchQuery()
      this.updateQueryHash()
      this.applyQuery(1)
    },

    handleSizeChange (newSize) {
      // Compute new page with current page for changed number of items per page
      const page = Math.floor(
        (this.pagination.perPage * (this.pagination.currentPage - 1)) /
          newSize +
          1,
      )

      this.pagination.perPage = newSize
      this.applyQuery(page)
    },

    setSlidebarContent (val) {
      this.setSlidebarState({ prop: 'slidebar', val })
    },

    /*
     * Links ask for page 1 with ?page=1. Removed right away: the query hash is read from the end of the URL,
     * and reload or back should restore the page again.
     */
    readPageResetFromUrl () {
      const url = new URL(globalThis.location.href)

      if (!url.searchParams.has('page')) {
        return
      }

      this.isPageResetRequested = url.searchParams.get('page') === '1'
      url.searchParams.delete('page')
      globalThis.history.replaceState(globalThis.history.state, document.title, url.href)
    },

    recommendationHasHtmlTags (recommendation) {
      const div = document.createElement('div')

      div.innerHTML = recommendation.trim()

      return div.children.length > 0
    },

    resetColumnSelection () {
      localStorage.removeItem('segmentList')
      this.setCurrentSelection([...this.defaultColumnSelection])

      // Clear persisted column widths
      Object.keys(localStorage)
        .filter((key) =>
          key.startsWith('dpDataTable:colWidth:segmentsListColumnWidths:'),
        )
        .forEach((key) => localStorage.removeItem(key))

      this.columnSelectorKey++
    },

    // Filters live in SegmentsListFilter (in the slidebar); delegate the reset there via the twig template.
    resetQuery () {
      this.resetSearchQuery()

      if (this.hasBookmarks) {
        this.setDefaultView()
      }

      this.$emit('resetFilters')
    },

    resetSearchQuery () {
      this.searchTerm = ''

      if (this.hasBookmarks) {
        this.setStoreSearchPhrase('')
      }

      this.$refs.customSearch.reset()
    },

    /*
     * Returns the true set of selected segment ids, independent of `currentlySelectedItems`
     * (which silently truncates to the loaded page/batch once `trackDeselected` is active — see
     * the override above). When "select all" is active, the full filtered-set id list (written to
     * `lscache` by fetchSegmentIds()/storeAllSegments(), covering the >1000-segment case too) minus
     * the individually deselected ids is the true selection.
     */
    resolveSelectedSegmentIds () {
      if (this.trackDeselected) {
        const deselectedIds = new Set(this.toggledItems.map(item => item.id))
        const allSegmentIds = lscache.get(this.lsKey.allSegments) || []

        return allSegmentIds.filter(id => !deselectedIds.has(id))
      }

      return this.toggledItems.map(item => item.id)
    },

    restoreSorting () {
      const storedSort = lscache.get(this.lsKey.selectedSort)

      if (storedSort) {
        this.selectedSort = storedSort

        if (this.hasBookmarks) {
          this.setStoreSorting(storedSort)
        }
      }
    },

    /**
     *
     * @param params {Object}
     * @param params.category {Object} id, label
     * @param params.currentQuery {Array}
     * @param params.filter {Object}
     * @param params.isInitialWithQuery {Boolean}
     * @param params.path {String}
     */
    sendFilterOptionsRequest (params) {
      const {
        category,
        currentQuery,
        filter,
        isInitialWithQuery,
        path,
      } = params
      const isUnusedTag = (filterPath, count, selected) =>
        filterPath === 'tags' && count === 0 && !selected

      const buildGroupOptions = (
        resource,
        resultIncluded,
        currentQuery,
        filterPath,
      ) => {
        const filterOptionsIds =
          resource.relationships.aggregationFilterItems?.data.length > 0 ?
            resource.relationships.aggregationFilterItems.data.map(
              (item) => item.id,
            ) :
            []
        const options = filterOptionsIds
          .map((id) => {
            const option = resultIncluded.find((item) => item.id === id)

            if (option) {
              const { attributes, id } = option
              const { count, description, label } = attributes

              return {
                count,
                description,
                id,
                label,
                selected: currentQuery?.length ?
                  currentQuery.includes(id) :
                  attributes.selected,
              }
            }

            return null
          })
          .filter(
            (option) =>
              option !== null &&
              !isUnusedTag(filterPath, option.count, option.selected),
          )

        if (options.length === 0) {
          return null
        }

        return {
          id: resource.id,
          label: resource.attributes.label,
          options,
        }
      }
      const requestParams = {
        searchPhrase: this.searchTerm,
        filter: {
          ...filter,
          sameProcedure: {
            condition: {
              path: 'parentStatement.procedure.id',
              value: this.procedureId,
            },
          },
        },
        path,
      }

      // We have to set the searchPhrase to null if its empty to satisfy the backend
      if (requestParams.searchPhrase === '') {
        requestParams.searchPhrase = null
      }

      dpRpc('segments.facets.list', requestParams, 'filterList').then(
        ({ data }) => {
          const result =
            hasOwnProp(data, 0) && data[0].id === 'filterList' ?
              data[0].result :
              null

          if (result) {
            const filter = result.data.find(
              (type) => type.attributes.path === path,
            )
            const groupIds = new Set(
              filter.relationships.aggregationFilterGroups?.data.map(
                (group) => group.id,
              ) ?? [],
            )
            const itemIds = new Set(
              filter.relationships.aggregationFilterItems?.data.map(
                (item) => item.id,
              ) ?? [],
            )

            const groupedOptions = (result.included ?? [])
              .filter(
                (resource) =>
                  resource.type === 'AggregationFilterGroup' &&
                  groupIds.has(resource.id),
              )
              .map((group) =>
                buildGroupOptions(group, result.included, currentQuery, path),
              )
              .filter(Boolean)

            const ungroupedOptions = (result.included ?? [])
              .filter(
                (resource) =>
                  resource.type === 'AggregationFilterItem' &&
                  itemIds.has(resource.id),
              )
              .map((resource) => {
                const { id, attributes } = resource
                const { count, description, label } = attributes
                const selected = currentQuery?.length ?
                  currentQuery.includes(id) :
                  attributes.selected

                return {
                  id,
                  count,
                  description,
                  label,
                  selected,
                  ungrouped: true,
                }
              })
              .filter(
                (option) => !isUnusedTag(path, option.count, option.selected),
              )

            // Needs to be added to ungroupedOptions
            if (result.data[0].attributes.path === 'assignee') {
              ungroupedOptions.push({
                id: 'unassigned',
                count: result.data[0].attributes.missingResourcesSum,
                label: Translator.trans('not.assigned'),
                ungrouped: true,
                selected: currentQuery?.length ?
                  currentQuery.includes('unassigned') :
                  result.meta.unassigned_selected,
              })
            }

            if (isInitialWithQuery && this.queryIds.length > 0) {
              const allOptions = [
                ...groupedOptions.flatMap((group) => group.options),
                ...ungroupedOptions,
              ]

              const currentFlyoutFilterIds = this.queryIds.filter((queryId) => {
                const item = allOptions.find((item) => item.id === queryId)

                return item ? item.id : null
              })

              this.setInitialFlyoutFilterIds({
                categoryId: category.id,
                filterIds: currentFlyoutFilterIds,
              })
            }

            this.setGroupedFilterOptions({
              categoryId: category.id,
              groupedOptions,
            })

            this.setUngroupedFilterOptions({
              categoryId: category.id,
              options: ungroupedOptions,
            })

            this.setIsLoadingFilterFlyout({
              categoryId: category.id,
              isLoading: false,
            })
            if (this.getIsExpandedByCategoryId(category.id)) {
              document.getElementById(`searchField_${path}`)?.focus()
            }
          }
        },
      )
    },

    setCurrentSelection (selection) {
      this.currentSelection = selection

      if (this.hasBookmarks) {
        // Unsaved column changes only last for this browser tab
        this.setTabValue(this.tabKey.selectedColumns, selection)
        this.setStoreSelectedColumns(selection)
        this.updateQueryHash()
      }
    },

    // Stored with the selected bookmark, so a restored bookmark only gets its own changes; null drops it
    setTabValue (key, value) {
      try {
        if (value === null) {
          sessionStorage.removeItem(key)
        } else {
          sessionStorage.setItem(key, JSON.stringify({ bookmarkId: this.currentBookmarkId ?? null, value }))
        }
      } catch {
        // Storage blocked: the value only lasts until the page is left
      }
    },

    // Saves the Ids of all segments represented by the current filterQuery for later use in bulk edit view.
    storeAllSegments (allSegments) {
      lscache.set(this.lsKey.allSegments, allSegments)
    },

    storeFilterInLocalStorage () {
      // Persist currentQueryHash to load the filtered SegmentsList after returning to segments list
      lscache.set(this.lsKey.currentQueryHash, this.currentQueryHash)

      globalThis.location.href = Routing.generate(
        'dplan_segment_bulk_edit_form',
        { procedureId: this.procedureId },
      )
    },

    storeNavigationContextInLocalStorage () {
      lscache.set(`${this.procedureId}:navigation:source`, 'SegmentsList')
      this.storeFilterInLocalStorage()
    },

    storeToggledSegments () {
      lscache.set(this.lsKey.toggledSegments, {
        hasLocked: this.hasLockedInSelection,
        lockedCount: this.lockedInSelectionCount,
        trackDeselected: this.trackDeselected,
        toggledSegments: this.toggledItems,
      })
    },

    // Called by apply as well as by reset in SegmentsListFilter
    sendFilterQuery (filter) {
      const isReset = Object.keys(filter).length === 0

      if (isReset) {
        this.appliedFilterQuery = Object.keys(this.getFilterQuery).length ?
          this.getFilterQuery :
          []
      } else {
        this.appliedFilterQuery = filter
      }

      this.updateQueryHash()
      this.resetSelection()
      this.applyQuery(1)
    },

    setCurrentQueryHashFromUrl () {
      const hrefParts = globalThis.location.href.split('/')

      this.currentQueryHash = hrefParts[hrefParts.length - 1]
      this.setCurrentQueryHash(this.currentQueryHash)
    },

    setDefaultView () {
      lscache.remove(`${this.procedureId}:segments:currentBookmarkId`)

      this.currentSelection = [...this.defaultColumnSelection]
      this.setStoreSelectedColumns(this.currentSelection)
      localStorage.setItem('segmentList', JSON.stringify(this.defaultColumnSelection))
      // The default view also replaces the tab's own columns and sorting on the next visit
      this.setTabValue(this.tabKey.selectedColumns, null)
      this.setTabValue(this.tabKey.selectedSort, null)
      this.columnSelectorKey++

      this.selectedSort = ''
      this.setStoreSorting('')
      lscache.remove(this.lsKey.selectedSort)

      this.searchTerm = ''
      this.setStoreSearchPhrase('')

      this.resetToDefaultView()
    },

    showVersionHistory (segmentId, externId) {
      this.setSlidebarContent({ externId, isOpen: true, segmentId, showTab: 'history' })
    },

    showSendViaMail (segmentId, externId) {
      this.setSlidebarContent({ externId, isOpen: true, segmentId, showTab: 'sendViaMail' })
    },

    closeFilterSlidebar () {
      if (this.slidebar.isOpen && this.slidebar.showTab === 'filter') {
        this.setSlidebarContent({ externId: '', isOpen: false, segmentId: '', showTab: '' })
      }
    },

    // Filters are not segment-scoped, hence empty string for externId/segmentId
    toggleFilterSlidebar () {
      const closing = this.slidebar.isOpen && this.slidebar.showTab === 'filter'

      this.setSlidebarContent({ externId: '', isOpen: !closing, segmentId: '', showTab: 'filter' })
    },

    openBookmarks () {
      const closing = this.slidebar.isOpen && this.slidebar.showTab === 'bookmarks'

      this.setSlidebarContent({ externId: '', isOpen: !closing, segmentId: '', showTab: 'bookmarks' })
    },

    // With replace, no back button entry is added, e.g. for state restored on page load
    updateQueryHash ({ replace = false } = {}) {
      const hrefParts = globalThis.location.href.split('/')
      const oldQueryHash = hrefParts[hrefParts.length - 1]
      const url = Routing.generate('dplan_rpc_segment_list_query_update', {
        queryHash: oldQueryHash,
      })

      const data = { filter: this.getFilterQuery }

      if (this.hasBookmarks) {
        const orderedFields = this.$refs.dataTable?.orderedHeaderFields || this.availableHeaderFields
        const columns = orderedFields.map(headerField => headerField.field)

        data.viewSettings = {
          columnOrder: columns,
          selectedColumns: this.currentSelection,
          sorting: this.selectedSort,
        }
      }

      // Always include searchPhrase so clearing it updates the query hash
      data.searchPhrase = this.searchTerm

      return dpApi
        .patch(url, {}, data)
        .then(({ data }) => {
          if (data) {
            this.updateQueryHashInURL(oldQueryHash, data, replace)
            this.currentQueryHash = data
            this.setCurrentQueryHash(data)
          }
        })
        .catch((err) => console.log(err))
    },

    updateQueryHashInURL (oldQueryHash, newQueryHash, replace = false) {
      const newHref = globalThis.location.href.replace(
        oldQueryHash,
        newQueryHash,
      )

      globalThis.history[replace ? 'replaceState' : 'pushState'](
        { html: newHref, pageTitle: document.title },
        document.title,
        newHref,
      )
    },

    updateSearchFields (selectedFields) {
      this.searchFieldsSelected = selectedFields
    },

    updateSearchQuery (term) {
      this.searchTerm = term

      if (this.hasBookmarks) {
        this.setStoreSearchPhrase(term)
        this.updateQueryHash()
      }

      this.resetSelection()
      this.applyQuery(1)
    },
  },

  created () {
    // Before anything reads the query hash from the URL
    this.readPageResetFromUrl()
  },

  async mounted () {
    /*
     * When bookmarks are enabled, set the default columns in the store immediately.
     * This ensures SegmentsBookmarks has the correct defaults when initializing view state.
     */
    if (this.hasBookmarks) {
      this.setStoreDefaultSelectedColumns(this.defaultColumnSelection)
    }

    /*
     * When bookmarks are enabled, the view state initialization is handled by SegmentsBookmarks.
     * It will call applyBookmarkSettings() with the saved bookmark (or null for default view),
     * which then triggers applyQuery(). This ensures we only query once with the correct settings.
     */
    if (!this.hasBookmarks) {
      this.initializeFilters()
    }

    this.setCurrentQueryHashFromUrl()

    this.initPagination()

    const addons = await loadAddonComponents('tag.style.segments.list')

    this.hasStyledTopicalTags = addons.length > 0

    /*
     * Clear temporary navigation state. When returning from bulk edit flow,
     * the currentQueryHash which was used there to build a return link must be deleted.
     */
    lscache.remove(this.lsKey.currentQueryHash)

    const navigationSourceKey = `${this.procedureId}:navigation:source`

    lscache.remove(navigationSourceKey)

    // With bookmarks, sorting comes from the bookmark or the URL hash only
    if (!this.hasBookmarks) {
      this.restoreSorting()
    }

    if (hasPermission('field_segments_custom_fields')) {
      await this.loadSegmentCustomFields()
    }

    /*
     * When bookmarks are enabled, applyQuery() is called by applyBookmarkSettings()
     * after the bookmark/default view is determined by SegmentsBookmarks.
     */
    if (!this.hasBookmarks) {
      this.applyQuery(this.pagination.currentPage)
    }

    await this.fetchPlaces({
      fields: {
        Place: [
          'name',
          ...(hasPermission('feature_segment_lock_by_workflow_place') ?
            ['locked'] :
            []),
        ].join(),
      },
    })
    await this.fetchAssignableUsers({ sort: 'lastname' })
  },
}
</script>
