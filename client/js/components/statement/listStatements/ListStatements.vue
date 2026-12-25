<license>
  (c) 2010-present DEMOS plan GmbH.

  This file is part of the package demosplan,
  for more information see the license file.

  All rights reserved
</license>

<template>
  <div :class="{ 'top-0 left-0 flex flex-col w-full h-full fixed z-fixed bg-surface': isFullscreen }">
    <dp-inline-notification
      v-if="isReadOnly && !isFullscreen"
      :message="Translator.trans('procedure.archived.hint.statements')"
      :title="Translator.trans('procedure.archived.hint.title')"
      class="mt-4 mb-2"
      data-cy="listStatements:readOnlyHint"
      type="info"
    />
    <dp-sticky-element
      :class="{ 'fixed top-0 left-0 w-full px-2': isFullscreen }"
      class="pt-2 pb-3"
      border
    >
      <div class="flex items-center justify-between mb-2">
        <div class="flex items-start gap-2">
          <custom-search-statements
            ref="customSearchStatements"
            :search-in-fields="searchFields"
            @change-fields="updateSearchFields"
            @reset="resetSearch"
            @search="(term) => applySearch(term)"
          />
          <template v-if="hasPermission('field_statements_custom_fields')">
            <dp-button
              :text="filterButtonText"
              data-cy="listStatements:openFilter"
              icon="sliders-horizontal"
              icon-size="small"
              variant="outline"
              @click="openSlidebar('filter')"
            />
            <dp-button
              v-tooltip="Translator.trans('filter.reset')"
              :disabled="appliedFilterCount === 0"
              :text="Translator.trans('reset')"
              data-cy="listStatements:resetFilter"
              variant="outline"
              @click="resetFilter"
            />
          </template>
        </div>
        <dp-button
          :icon="isFullscreen ? 'compress' : 'expand'"
          :text="isFullscreen ? Translator.trans('editor.fullscreen.close') : Translator.trans('editor.fullscreen')"
          data-cy="editorFullscreen"
          icon-size="medium"
          variant="outline"
          hide-text
          @click="handleFullscreenMode()"
        />
      </div>
      <dp-bulk-edit-header
        v-if="selectedItemsCount > 0 && hasPermission('feature_statements_sync_to_procedure')"
        :selected-items-text="Translator.trans('items.selected.multi.page', { count: selectedItemsCount })"
        class="layout__item u-12-of-12 u-mt-0_5"
        @reset-selection="resetSelection"
      >
        <dp-button
          :text="Translator.trans('procedure.share_statements.bulk.share')"
          data-cy="statementsBulkShare"
          variant="solid"
          @click.prevent="handleBulkShare"
        />
      </dp-bulk-edit-header>

      <dp-bulk-edit-header
        v-if="selectedItemsCount > 0 && hasPermission('feature_statement_cluster')"
        :selected-items-text="Translator.trans('statements.selected', { count: selectedItemsCount })"
        class="w-full mt-2"
        @reset-selection="resetSelection"
      >
        <dp-button
          :text="Translator.trans('selection.group')"
          data-cy="statementsBulkGroup"
          @click.prevent="handleBulkGroup"
        />
      </dp-bulk-edit-header>
      <statement-export-modal
        v-if="hasPermission('feature_segments_of_statement_list_export') || hasPermission('feature_admin_assessmenttable_export_statement_generic_xlsx') || hasPermission('feature_statement_segments_export_csv')"
        :has-permission-adjust-preamble="hasPermission('feature_adjust_preamble_export_file')"
        :is-export-disabled="!hasStatements"
        :procedure-id="procedureId"
        :procedure-name="procedureName"
        :search-fields-selected="searchFieldsSelected"
        :search-value="searchValue"
        :selected-sort="selectedSort"
        data-cy="listStatements:export"
        @export="showHintAndDoExport"
      />
      <assign-entity-modal
        v-if="hasPermission('feature_statement_assignment') && assignEntityModal.show"
        :assign-action="assignStatement"
        :authorised-users="assignableUsers"
        :current-user-id="currentUserId"
        :procedure-id="procedureId"
        @assigned="handleEntityAssigned"
      />
      <copy-statement-modal
        v-if="hasPermission('feature_statement_copy_to_procedure') && copyStatementModal.show"
        :accessible-procedures="accessibleProcedures"
        :current-user-id="currentUserId"
        :inaccessible-procedures="inaccessibleProcedures"
        :procedure-id="procedureId"
      />
      <dp-move-statement-modal
        v-if="hasPermission('feature_statement_move_to_procedure') && moveStatementModal.show"
        :accessible-procedures="accessibleProcedures"
        :current-user-id="currentUserId"
        :inaccessible-procedures="inaccessibleProcedures"
        :procedure-id="procedureId"
        @statement:move-to-procedure="handleMoveToProcedure"
      />
      <div
        v-if="items.length > 0"
        class="flex mt-2"
      >
        <dp-pager
          v-if="pagination.currentPage"
          :key="`pager1_${pagination.currentPage}_${pagination.count}`"
          :class="{ 'invisible': isLoading }"
          :current-page="pagination.currentPage"
          :limits="pagination.limits"
          :per-page="pagination.perPage"
          :total-items="pagination.total"
          :total-pages="pagination.totalPages"
          @page-change="getItemsByPage"
          @size-change="handleSizeChange"
        />
        <div class="ml-auto flex items-center space-inline-xs">
          <label
            class="u-mb-0"
            for="applySortSelection"
          >
            {{ Translator.trans('sorting') }}
          </label>
          <dp-select
            id="applySortSelection"
            :options="sortOptions"
            :selected="selectedSort"
            @select="applySort"
          />
        </div>
        <dp-column-selector
          v-if="customFieldsReady || customFieldsFailed"
          :key="columnSelectorKey"
          :initial-selection="currentSelection"
          :local-storage-key="storageKeyColumns"
          :selectable-columns="selectableColumns"
          :use-local-storage="customFieldsReady"
          appearance="subtle"
          class="ml-2"
          data-cy="statementList:selectableColumns"
          has-reset-option
          has-select-all-option
          @reset="resetColumnSelection"
          @selection-changed="setCurrentSelection"
        />
      </div>
    </dp-sticky-element>

    <dp-slidebar
      :open="isSlidebarOpen"
      @close="closeSlidebar"
    >
      <version-history
        v-show="isVersionHistoryOpen"
        :entity-id="versionHistoryEntity?.id"
        :entity-type="versionHistoryEntity?.type"
        :extern-id="versionHistoryEntity?.externId"
        :procedure-id="procedureId"
        :reload-key="versionHistoryReloadKey"
      />
      <list-filter-panel
        v-if="hasPermission('field_statements_custom_fields')"
        ref="listFilterPanel"
        :filters="{}"
        :initial-filter="initialFilter"
        :is-active="isFilterPanelOpen"
        :procedure-id="procedureId"
        entity="STATEMENT"
        @close="closeSlidebar"
        @filter-apply="applyFilter"
      />
    </dp-slidebar>

    <dp-loading
      v-if="isLoading"
      class="u-mt"
    />

    <template v-else>
      <template v-if="items.length > 0">
        <div
          id="statementsListScrollContainer"
          ref="scrollContainer"
          class="overflow-x-auto scrollbar-none isolate"
        >
          <dp-data-table
            ref="dataTable"
            :key="columnSelectorKey"
            :class="{ 'px-2': isFullscreen, 'scrollbar-none': !isFullscreen }"
            :column-storage-key="storageKeyColumns"
            :header-fields="headerFields"
            :is-selectable="(isSourceAndCoupledProcedure && hasPermission('feature_statements_sync_to_procedure')) || hasPermission('feature_statement_cluster')"
            :items="items"
            :multi-page-all-selected="allSelectedVisually"
            :multi-page-selection-items-toggled="toggledItems.length"
            :multi-page-selection-items-total="allItemsCount"
            :should-be-selected-items="currentlySelectedItems"
            :translations="{ lockedForSelection: Translator.trans('item.lockedForSelection') }"
            class="min-h-12"
            column-width-storage-key="statementsListColumnWidths"
            data-cy="listStatements"
            density="spacious"
            lock-checkbox-by="lockedForSelection"
            lock-message-by="lockedForSelectionMessage"
            track-by="id"
            has-borders
            has-flyout
            has-sticky-columns-when-expanded
            has-sticky-header
            is-columns-draggable
            is-expandable
            is-resizable
            @items-toggled="handleToggleItem"
            @select-all="handleSelectAll"
          >
            <template v-slot:externId="{ assignee = {}, externId, id: statementId, isCluster, isPlaceholder, synchronized }">
              <dp-icon
                v-if="isCluster"
                class="mr-1 text-interactive"
                icon="folders"
                weight="fill"
              />
              <span
                class="weight--bold"
                v-text="externId"
              />
              <dp-claim
                v-if="!synchronized && !isPlaceholder && hasPermission('feature_statement_claim')"
                :assigned-id="assignee.id || ''"
                :assigned-name="assignee.name || ''"
                :assigned-organisation="assignee.orgaName || ''"
                :current-user-id="currentUserId"
                :is-loading="claimLoadingIds.indexOf(statementId) >= 0"
                entity-type="statement"
                @click="toggleClaimStatement(assignee.id, statementId)"
              />
            </template>
            <template
              v-slot:meta="{
                authorName,
                isSubmittedByCitizen,
                initialOrganisationName,
                isPlaceholder,
                submitDate,
                submitName
              }"
            >
              <ul
                v-if="!isPlaceholder"
                class="o-list max-w-12"
              >
                <li
                  v-if="authorName !== '' || submitName !== ''"
                  class="o-list__item o-hellip--nowrap"
                >
                  {{ authorName ? authorName : (submitName ? submitName : Translator.trans('citizen')) }}
                </li>
                <li
                  v-if="initialOrganisationName !== '' && !isSubmittedByCitizen"
                  class="o-list__item o-hellip--nowrap"
                >
                  {{ initialOrganisationName }}
                </li>
                <li class="o-list__item o-hellip--nowrap">
                  {{ date(submitDate) }}
                </li>
              </ul>
            </template>
            <template v-slot:status="{ isPlaceholder, status }">
              <status-badge
                v-if="!isPlaceholder"
                :status="status"
                class="mt-0.5"
              />
            </template>
            <template v-slot:internId="{ internId }">
              <div class="o-hellip__wrapper">
                <div
                  v-tooltip="internId"
                  class="o-hellip--nowrap text-right"
                  v-text="internId"
                />
              </div>
            </template>
            <template v-slot:text="{ isPlaceholder, movedStatementId, movedToProcedureId, movedToProcedureName, text }">
              <p v-if="isPlaceholder">
                {{ Translator.trans('movedTo') }}:
                <a
                  v-if="isMovedToAccessibleProcedure(movedToProcedureId)"
                  :href="Routing.generate('dplan_statement_segments_list', { statementId: movedStatementId, procedureId: movedToProcedureId })"
                >
                  {{ movedToProcedureName }}
                </a>
                <template v-else>
                  {{ movedToProcedureName }} ({{ Translator.trans('inaccessible') }})
                </template>
              </p>
              <div
                v-else
                v-cleanhtml="renderStatementText(text)"
                class="line-clamp-3 c-styled-html"
              />
            </template>
            <template v-slot:flyout="{ assignee, externId, id, isCluster, isPlaceholder, movedStatementId, movedToProcedureId, originalId, originalPdf, segmentsCount, synchronized }">
              <dp-flyout
                v-if="isPlaceholder && isMovedToAccessibleProcedure(movedToProcedureId)"
                data-cy="listStatements:placeholderActionsMenu"
              >
                <a
                  :href="Routing.generate('dplan_statement_segments_list', { statementId: movedStatementId, procedureId: movedToProcedureId })"
                  class="block leading-[2] whitespace-nowrap"
                  data-cy="listStatements:movedStatementLink"
                  rel="noopener"
                >
                  {{ Translator.trans('statement.moved.link') }}
                </a>
              </dp-flyout>
              <dp-flyout
                v-else-if="!isPlaceholder"
                data-cy="listStatements:statementActionsMenu"
              >
                <span
                  v-if="hasPermission('feature_segmentation_start') || hasPermission('feature_segmentation_role_hint')"
                  v-tooltip="splitMissingRoleHint(segmentsCount)"
                  :tabindex="splitMissingRoleHint(segmentsCount) ? 0 : null"
                  class="block"
                  data-cy="listStatements:statementSplitWrapper"
                >
                  <button
                    :class="{
                      'is-disabled': isSplitDisabled(segmentsCount),
                      'hover:underline active:underline': !isSplitDisabled(segmentsCount) }"
                    :disabled="isSplitDisabled(segmentsCount)"
                    class="block btn--blank o-link--default leading-[2] whitespace-nowrap"
                    data-cy="listStatements:statementSplit"
                    rel="noopener"
                    @click.prevent="handleStatementSegmentation(id, assignee, segmentsCount)"
                  >
                    {{ Translator.trans('split') }}
                  </button>
                </span>
                <a
                  :href="Routing.generate('dplan_statement_segments_list', { statementId: id, procedureId: procedureId })"
                  class="block leading-[2] whitespace-nowrap"
                  data-cy="listStatements:statementDetailsAndRecommendation"
                  rel="noopener"
                  @click="storeNavigationContextInLocalStorage"
                >
                  {{ Translator.trans(hasPermission('feature_segment_recommendation_edit') ? 'statement.details_and_recommendation' : 'details') }}
                </a>
                <button
                  v-if="hasPermission('feature_statement_content_changes_view')"
                  class="block btn--blank o-link--default leading-[2] whitespace-nowrap hover:underline active:underline"
                  data-cy="listStatements:statementVersionHistory"
                  type="button"
                  @click="openVersionHistory({ externId, id })"
                >
                  {{ Translator.trans('history') }}
                </button>
                <button
                  v-if="hasPermission('feature_statement_assignment')"
                  :class="{
                    'is-disabled': synchronized,
                    'hover:underline active:underline': !synchronized }"
                  :disabled="synchronized"
                  class="block btn--blank o-link--default leading-[2] whitespace-nowrap"
                  data-cy="listStatements:statementAssign"
                  type="button"
                  @click="toggleAssignEntityModal(id, assignee.id)"
                >
                  {{ Translator.trans('assignment.generic.assign.to.other') }}
                </button>
                <a
                  v-if="hasPermission('feature_read_source_statement_via_api')"
                  :class="{'is-disabled': !originalPdf}"
                  :href="Routing.generate('core_file_procedure', { hash: originalPdf, procedureId: procedureId })"
                  class="block leading-[2] whitespace-nowrap"
                  data-cy="listStatements:originalPDF"
                  rel="noreferrer noopener"
                  target="_blank"
                >
                  {{ Translator.trans('original.pdf') }}
                </a>
                <a
                  v-if="hasPermission('area_admin_original_statement_list')"
                  :class="{'is-disabled': !originalId}"
                  :href="Routing.generate('dplan_procedure_original_statement_list', { procedureId: procedureId })"
                  class="block leading-[2] whitespace-nowrap"
                  data-cy="listStatements:originalStatement"
                  rel="noreferrer noopener"
                >
                  {{ Translator.trans('statement.original') }}
                </a>
                <span
                  v-if="hasPermission('feature_statement_copy_to_procedure')"
                  v-tooltip="isCluster || (segmentsCount > 0 && segmentsCount !== '-') ? Translator.trans('statement.copy.disabled.segmented') : ''"
                  class="block"
                >
                  <button
                    :class="{
                      'is-disabled': isCluster || (segmentsCount > 0 && segmentsCount !== '-'),
                      'hover:underline active:underline': !isCluster && (segmentsCount <= 0 || segmentsCount === '-') }"
                    :disabled="isCluster || (segmentsCount > 0 && segmentsCount !== '-')"
                    class="block btn--blank o-link--default leading-[2] whitespace-nowrap"
                    data-cy="listStatements:statementCopy"
                    type="button"
                    @click="openCopyStatementModal(id)"
                  >
                    {{ Translator.trans('copy.to.procedure') }}
                  </button>
                </span>
                <span
                  v-if="hasPermission('feature_statement_move_to_procedure')"
                  v-tooltip="isCluster || (segmentsCount > 0 && segmentsCount !== '-') ? Translator.trans('statement.move.disabled.segmented') : ''"
                  class="block"
                >
                  <button
                    :class="{
                      'is-disabled': isCluster || (segmentsCount > 0 && segmentsCount !== '-'),
                      'hover:underline active:underline': !isCluster && (segmentsCount <= 0 || segmentsCount === '-') }"
                    :disabled="isCluster || (segmentsCount > 0 && segmentsCount !== '-')"
                    class="block btn--blank o-link--default leading-[2] whitespace-nowrap"
                    data-cy="listStatements:statementMove"
                    type="button"
                    @click="openMoveStatementModal(id)"
                  >
                    {{ Translator.trans('move.to.procedure') }}
                  </button>
                </span>
                <button
                  v-if="hasPermission('feature_statement_delete')"
                  :class="{
                    'is-disabled': synchronized || assignee.id !== currentUserId,
                    'hover:underline active:underline': !(synchronized || assignee.id !== currentUserId) }"
                  :disabled="synchronized || assignee.id !== currentUserId"
                  class="btn--blank o-link--default block leading-[2] whitespace-nowrap"
                  data-cy="listStatements:statementDelete"
                  type="button"
                  @click="triggerStatementDeletion(id)"
                >
                  {{ Translator.trans('delete') }}
                </button>
              </dp-flyout>
            </template>
            <template v-slot:customFieldsCollection="{ customFields, externId }">
              <statement-custom-field-chips
                :custom-fields="customFields"
                :definitions="customFieldDefinitions"
                :extern-id="externId"
              />
            </template>
            <template
              v-for="customField in selectedSeparateCustomFields"
              :key="customField.field"
              v-slot:[customField.field]="{ customFields }"
            >
              <div class="flex flex-wrap gap-1">
                <dp-badge
                  v-for="label in getCustomFieldLabels(customFields, customField.definition)"
                  :key="label"
                  :text="label"
                  color="default"
                  size="small"
                />
              </div>
            </template>
            <template v-slot:expandedContent="{ id }">
              <!-- Statement meta data -->
              <statement-meta-data
                :statement="statementsObject[id]"
                :submit-type-options="submitTypeOptions"
                class="u-pt-0_5"
              >
                <template
                  v-slot:default="{
                    authorName,
                    formattedAuthoredDate,
                    formattedSubmitDate,
                    isSubmittedByCitizen,
                    initialOrganisationDepartmentName,
                    initialOrganisationName,
                    internId,
                    memo,
                    submitName,
                    submitType,
                    location
                  }"
                >
                  <div class="layout">
                    <dl class="description-list-inline layout__item u-1-of-2">
                      <dt>{{ Translator.trans('submitter') }}:</dt>
                      <dd>{{ authorName ? authorName : submitName }}</dd>
                      <template
                        v-if="!isSubmittedByCitizen"
                      >
                        <dt>{{ Translator.trans('organisation') }}:</dt>
                        <dd>{{ initialOrganisationName }}</dd>
                        <dt>{{ Translator.trans('department') }}:</dt>
                        <dd>{{ initialOrganisationDepartmentName }}</dd>
                      </template>
                      <dt>{{ Translator.trans('address') }}:</dt>
                      <dd>{{ location }}</dd>
                      <template v-if="hasPermission('field_statement_memo')">
                        <dt>{{ Translator.trans('memo') }}:</dt>
                        <dd>{{ memo }}</dd>
                      </template>
                    </dl><!--

                 --><dl class="description-list-inline layout__item u-1-of-2">
                      <dt>{{ Translator.trans('internId') }}:</dt>
                      <dd>{{ internId }}</dd>
                      <dt>{{ Translator.trans('statement.date.authored') }}:</dt>
                      <dd>{{ formattedAuthoredDate }}</dd>
                      <dt>{{ Translator.trans('statement.date.submitted') }}:</dt>
                      <dd>{{ formattedSubmitDate }}</dd>
                      <dt class="whitespace-nowrap">
                        {{ Translator.trans('submit.type') }}:
                      </dt>
                      <dd>{{ submitType }}</dd>
                      <dt>{{ Translator.trans('statement.associated.group') }}:</dt>
                      <dd v-if="statementsObject[id].attributes.isCluster">
                        {{ statementsObject[id].attributes.name }}
                        <span
                          v-if="groupMemberCounts[id] != null"
                          class="block color--grey"
                        >
                          {{ Translator.trans('statements.count.parenthesized', { count: groupMemberCounts[id] }) }}
                        </span>
                      </dd>
                      <dd v-else>
                        -
                      </dd>
                      <template v-if="hasPermission('field_procedure_elements')">
                        <dt>{{ Translator.trans('plandocument') }}:</dt>
                        <dd>{{ planningDocumentLabel(statementsObject[id]) }}</dd>
                      </template>
                    </dl>
                  </div>
                </template>
              </statement-meta-data>

              <!-- Statement text -->
              <div class="u-pt-0_5 c-styled-html">
                <strong>{{ Translator.trans('statement.text.short') }}:</strong>
                <p v-cleanhtml="displayedText(id)" />
                <a
                  v-if="statementsObject[id].attributes.textIsTruncated"
                  :class="{ 'show-more': !statementsObject[id].attributes.isFulltextDisplayed }"
                  class="cursor-pointer"
                  rel="noopener"
                  @click.prevent="handleFullTextAction(id)"
                >
                  {{ toggleFullTextLabel(id) }}
                </a>
              </div>
            </template>
          </dp-data-table>
        </div>
        <dp-table-scrollbar
          v-show="scrollbarVisible"
          ref="scrollBar"
          :is-fullscreen="isFullscreen"
          :scroll-percent="scrollPercent"
          :thumb-style="thumbStyle"
          controls="statementsListScrollContainer"
          @thumb-mousedown="onThumbMousedown"
        />
      </template>

      <dp-inline-notification
        v-else
        :class="{ 'mx-2': isFullscreen }"
        :message="emptyListMessage"
        type="info"
      />
    </template>
  </div>
</template>

<script>
import {
  CleanHtml,
  dpApi,
  DpBadge,
  DpBulkEditHeader,
  DpButton,
  DpColumnSelector,
  DpDataTable,
  DpFlyout,
  DpIcon,
  DpInlineNotification,
  DpLoading,
  DpPager,
  dpRpc,
  DpSelect,
  DpSlidebar,
  DpStickyElement,
  DpTableScrollbar,
  formatDate,
  hasOwnProp,
  sessionStorageMixin,
  tableSelectAllItems,
} from '@demos-europe/demosplan-ui'
import { inlineImageAnchors, stripInlineImageAnchors } from '@DpJs/lib/shared/inlineImageAnchors'
import { mapActions, mapGetters, mapMutations, mapState } from 'vuex'
import AssignEntityModal from '@DpJs/components/statement/assessmentTable/AssignEntityModal.vue'
import CustomSearchStatements from './CustomSearchStatements.vue'
import { defineAsyncComponent } from 'vue'
import DpClaim from '@DpJs/components/statement/DpClaim.vue'
import ListFilterPanel from '@DpJs/components/shared/ListFilterPanel.vue'
import lscache from 'lscache'
import paginationMixin from '@DpJs/components/shared/mixins/paginationMixin'
import { pollExportJob } from '@DpJs/lib/shared/persistentExportPoll'
import { resolveCustomFieldLabels } from '@DpJs/lib/shared/resolveCustomFieldLabels'
import StatementCustomFieldChips from './StatementCustomFieldChips.vue'
import StatementExportModal from '@DpJs/components/statement/statementExportModal/StatementExportModal.vue'
import StatementMetaData from '@DpJs/components/statement/StatementMetaData.vue'
import StatusBadge from '@DpJs/components/procedure/Shared/StatusBadge.vue'
import tableScrollbarMixin from '@DpJs/components/shared/mixins/tableScrollbarMixin'
import { useApiPlatformFilters } from '@DpJs/composables/useApiPlatformFilters'
import { useCustomFields } from '@DpJs/composables/useCustomFields'
import VersionHistory from '@DpJs/components/statement/statement/VersionHistory.vue'

// The initial width of a column is also its minimum width
const createHeaderField = (field, label, width, options = {}) => ({
  field,
  label,
  colWidth: `${width}px`,
  initialMinWidth: width,
  ...options,
})

export default {
  name: 'ListStatements',

  components: {
    AssignEntityModal,
    CopyStatementModal: defineAsyncComponent(() => import(/* webpackChunkName: "copy-statement-modal" */ '@DpJs/components/statement/assessmentTable/CopyStatementModal.vue')),
    CustomSearchStatements,
    DpBadge,
    DpBulkEditHeader,
    DpButton,
    DpClaim,
    DpColumnSelector,
    DpDataTable,
    DpFlyout,
    DpIcon,
    DpInlineNotification,
    DpLoading,
    DpPager,
    DpSelect,
    DpSlidebar,
    DpStickyElement,
    DpTableScrollbar,
    DpMoveStatementModal: defineAsyncComponent(() => import(/* webpackChunkName: "dp-move-statement-modal" */ '@DpJs/components/statement/assessmentTable/DpMoveStatementModal.vue')),
    ListFilterPanel,
    StatementCustomFieldChips,
    StatementExportModal,
    StatementMetaData,
    StatusBadge,
    VersionHistory,
  },

  directives: {
    cleanhtml: CleanHtml,
  },

  mixins: [paginationMixin, sessionStorageMixin, tableScrollbarMixin, tableSelectAllItems],

  props: {
    accessibleProcedures: {
      type: Object,
      required: false,
      default: () => ({}),
    },

    currentUserId: {
      type: String,
      required: true,
    },

    inaccessibleProcedures: {
      type: Object,
      required: false,
      default: () => ({}),
    },

    /**
     * If inside a source procedure that is already coupled, HEARING_AUTHORITY_ADMIN users may copy statements to the
     * respective target procedure, while HEARING_AUTHORITY_WORKER users may see which statements are synchronized.
     */
    isSourceAndCoupledProcedure: {
      type: Boolean,
      required: false,
      default: false,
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

    procedureName: {
      required: false,
      type: String,
      default: '',
    },

    submitTypeOptions: {
      type: Array,
      required: false,
      default: () => [],
    },
  },

  setup () {
    const { transformFiltersToApiPlatform } = useApiPlatformFilters()

    return { transformFiltersToApiPlatform }
  },

  data () {
    const defaultColumnSelection = [
      'status',
      'meta',
      'segmentsCount',
    ]

    return {
      activeSlidebarPanel: null,
      claimLoadingIds: [],
      columnSelectorKey: 0,
      // Prefilled so the column selector starts with the defaults when localStorage is empty
      currentSelection: [...defaultColumnSelection],
      customFieldDefinitions: [],
      // The column selector is rendered once the definitions are known, so a stored selection of custom field columns is kept
      customFieldsReady: !hasPermission('field_statements_custom_fields'),
      customFieldsFailed: false,
      defaultColumnSelection,
      defaultPagination: {
        currentPage: 1,
        limits: [10, 25, 50, 100],
        perPage: 10,
      },
      // Member counts per group head (keyed by head statement id), fetched from the 3.0 StatementGroup endpoint.
      groupMemberCounts: {},
      headerFieldsAvailable: [
        createHeaderField('externId', Translator.trans('id'), 120, { fixed: true }),
        createHeaderField('status', Translator.trans('status'), 180),
        createHeaderField('internId', Translator.trans('internId.shortened'), 120),
        createHeaderField('meta', Translator.trans('submitter.invitable_institution'), 180),
        createHeaderField('text', Translator.trans('text'), 270),
        createHeaderField('segmentsCount', Translator.trans('segments'), 150),
        createHeaderField('customFieldsCollection', Translator.trans('custom.fields.collection'), 220),
      ],
      initialFilter: this.getItemFromSessionStorage(`${this.procedureId}:statementListFilter`) ?? {},
      isFullscreen: false,
      lsKey: {
        // LocalStorage keys
        toggledStatements: `${this.procedureId}:toggledStatements`,
      },
      pagination: {},
      searchFields: [
        'authorName',
        'department',
        'internId',
        'memo',
        'municipalitiesNames',
        'orgaCity',
        'organisationName',
        'orgaPostalCode',
        'planDocument',
        'statementId',
        'statementText',
        'typeOfSubmission',
      ],
      searchFieldsSelected: null,
      searchValue: '',
      selectedSort: '-submitDate',
    }
  },

  computed: {
    ...mapGetters('AssessmentTable', [
      'assignEntityModal',
      'copyStatementModal',
      'moveStatementModal',
    ]),

    ...mapGetters('FilterFlyout', [
      'getLastAppliedFilterQuery',
    ]),

    ...mapState('AssignableUser', {
      assignableUsersObject: 'items',
    }),

    ...mapState('Orga', {
      orgaObject: 'items',
    }),

    ...mapState('Statement', {
      statementsObject: 'items',
      currentPage: 'currentPage',
      totalFiles: 'totalFiles',
      isLoading: 'loading',
    }),

    ...mapState('VersionHistorySlidebar', {
      isVersionHistoryOpen: 'isOpen',
      versionHistoryEntity: 'entity',
      versionHistoryReloadKey: 'reloadKey',
    }),

    appliedFilterCount () {
      return Object.values(this.getLastAppliedFilterQuery).filter(filter => filter.condition).length
    },

    emptyListMessage () {
      if (this.searchValue !== '') {
        return Translator.trans('search.no.results', { searchterm: this.searchValue })
      }

      return Translator.trans(this.appliedFilterCount > 0 ? 'statements.filtered.none' : 'statements.none')
    },

    filterButtonText () {
      return this.appliedFilterCount > 0 ?
        `${Translator.trans('filter')} (${this.appliedFilterCount})` :
        Translator.trans('filter')
    },

    isFilterPanelOpen () {
      return this.activeSlidebarPanel === 'filter'
    },

    isSlidebarOpen () {
      return this.activeSlidebarPanel !== null
    },

    assignableUsers () {
      return Object.keys(this.assignableUsersObject).length ?
        Object.values(this.assignableUsersObject)
          .map(user => ({
            name: user.attributes.firstname + ' ' + user.attributes.lastname,
            id: user.id,
          })) :
        []
    },

    sortOptions () {
      return [
        { value: '-submitDate', label: Translator.trans('sort.date.descending') },
        { value: 'submitDate', label: Translator.trans('sort.date.ascending') },
        { value: '-submitName', label: Translator.trans('sort.author.descending') },
        { value: 'submitName', label: Translator.trans('sort.author.ascending') },
        { value: '-internId', label: Translator.trans('sort.internId.descending') },
        { value: 'internId', label: Translator.trans('sort.internId.ascending') },
        { value: '-initialOrganisationName', label: Translator.trans('sort.organisation.descending') },
        { value: 'initialOrganisationName', label: Translator.trans('sort.organisation.ascending') },
        ...(hasPermission('field_procedure_elements') ? [
          { value: '-elementTitle,-documentTitle,-paragraphTitle', label: Translator.trans('sort.plandocument.descending') },
          { value: 'elementTitle,documentTitle,paragraphTitle', label: Translator.trans('sort.plandocument.ascending') },
        ] : []),
      ]
    },

    exportRoute: function () {
      return (exportRoute, docxHeaders, fileNameTemplate, isObscured, isInstitutionDataCensored, isCitizenDataCensored, tagFilterIds, customHeaderText) => {
        const parameters = {
          filter: {
            procedureId: {
              condition: {
                path: 'procedure.id',
                value: this.procedureId,
              },
            },
          },
          procedureId: this.procedureId,
          search: {
            value: this.searchValue,
            ...this.searchFieldsSelected !== null ? { fieldsToSearch: this.searchFieldsSelected } : {},
          },
          sort: this.selectedSort,
          tagsFilter: {
            tagIds: tagFilterIds,
          },
          isObscured,
          isInstitutionDataCensored,
          isCitizenDataCensored,
        }

        if (docxHeaders) {
          parameters.tableHeaders = {
            col1: docxHeaders.col1,
            col2: docxHeaders.col2,
            col3: docxHeaders.col3,
          }
        }

        if (fileNameTemplate) {
          parameters.fileNameTemplate = fileNameTemplate
        }

        if (customHeaderText) {
          parameters.customHeaderText = customHeaderText
        }

        return Routing.generate(exportRoute, parameters)
      }
    },

    hasStatements () {
      return !this.isLoading && this.items.length > 0
    },

    // All columns the user can choose from: the static ones plus one per custom field shown in its own column
    allHeaderFieldsAvailable () {
      const hasCustomFields = hasPermission('field_statements_custom_fields')
      const staticHeaderFields = this.headerFieldsAvailable
        .filter(headerField => hasCustomFields || headerField.field !== 'customFieldsCollection')
      const customFieldHeaderFields = this.separateCustomFields
        .map(({ field, definition }) => createHeaderField(field, definition.attributes.name, 180))

      return [...staticHeaderFields, ...customFieldHeaderFields]
    },

    headerFields () {
      const externIdField = this.allHeaderFieldsAvailable.find(headerField => headerField.field === 'externId')
      const userHeaderFields = this.allHeaderFieldsAvailable.filter(headerField =>
        headerField.field !== 'externId' && this.currentSelection.includes(headerField.field),
      )

      // Always include externId as the first column
      return [externIdField, ...userHeaderFields]
    },

    items () {
      return Object.values(this.statementsObject)
        .map(statement => {
          const { segmentsCount = 0 } = statement.attributes
          const originalPdf = this.getOriginalPdfAttachmentHash(statement)

          return {
            ...statement.attributes,
            assignee: this.getAssignee(statement),
            id: statement.id,
            segmentsCount: segmentsCount || '-',
            // Lock selection for synchronized statements, statements already split into segments, groups, and moved-away placeholders.
            lockedForSelection: Boolean(statement.attributes.synchronized) || segmentsCount > 0 || Boolean(statement.attributes.isCluster) || Boolean(statement.attributes.isPlaceholder),
            // Per-row tooltip for the locked checkbox, specific to the reason the statement is locked.
            lockedForSelectionMessage: this.getLockMessage(statement),
            originalPdf,
          }
        })
    },

    selectableColumns () {
      // ExternId is always displayed, so it is not selectable
      return this.allHeaderFieldsAvailable
        .filter(headerField => headerField.field !== 'externId')
        .map(headerField => [headerField.field, headerField.label])
    },

    selectedSeparateCustomFields () {
      return this.separateCustomFields.filter(({ field }) => this.currentSelection.includes(field))
    },

    separateCustomFields () {
      return this.customFieldDefinitions
        .filter(definition => definition.attributes.isSeparateColumn)
        .map(definition => ({ field: `customField_${definition.id}`, definition }))
    },

    // Custom field columns exist only in their procedure, so the selection and order of columns are stored per procedure
    storageKeyColumns () {
      return `statementsList:${this.procedureId}`
    },

    storageKeyPagination () {
      return `${this.currentUserId}:${this.procedureId}:paginationStatementList`
    },
  },

  methods: {
    ...mapActions('AssignableUser', {
      fetchAssignableUsers: 'list',
    }),

    ...mapActions('Statement', {
      deleteStatement: 'delete',
      fetchStatements: 'list',
      restoreStatementAction: 'restoreFromInitial',
    }),

    ...mapActions('FilterFlyout', [
      'commitFilterQuery',
      'updateFilterQuery',
    ]),

    ...mapMutations('AssessmentTable', [
      'setModalProperty',
    ]),

    ...mapMutations('Statement', {
      setStatement: 'setItem',
    }),

    ...mapMutations('VersionHistorySlidebar', [
      'setIsOpen',
      'showHistory',
    ]),

    assigneeId (statement) {
      if (statement.hasRelationship('assignee') && statement.relationships.assignee.data.id !== '') {
        return statement.relationships.assignee.data.id
      } else {
        return null
      }
    },

    displayedText (statementId) {
      const { attributes } = this.statementsObject[statementId]

      if (!attributes) {
        return ''
      }

      return inlineImageAnchors(attributes.isFulltextDisplayed ? attributes.fullText : attributes.text)
    },

    planningDocumentLabel (statement) {
      const { documentTitle, elementTitle, paragraphTitle } = statement.attributes || {}
      const parts = [elementTitle, documentTitle, paragraphTitle].filter(Boolean)

      return parts.length > 0 ? parts.join(' / ') : '–'
    },

    getAssignee (statement) {
      if (this.assigneeId(statement)) {
        const assignee = this.assignableUsersObject[this.assigneeId(statement)]
        const assigneeOrga = assignee?.rel ? assignee.rel('orga') : null

        if (assignee === undefined) {
          return {
            id: statement.relationships.assignee.data.id,
            name: 'Benutzer',
            orgaName: 'unbekannt',
          }
        }

        return {
          id: statement.relationships.assignee.data.id,
          name: `${assignee.attributes.firstname} ${assignee.attributes.lastname}`,
          orgaName: assigneeOrga ? assigneeOrga.attributes.name : '',

        }
      }

      return {
        id: '',
        name: '',
        orgaName: '',
      }
    },

    handleBulkGroup () {
      /*
       * Statements must be assigned to the current user. Only statements loaded on the current page
       * are present in statementsObject, so items selected on other pages (or via "select all") are
       * validated server-side on the group-creation page (handleConfirmStep1).
       */
      if (hasPermission('feature_statement_assignment') && !this.allSelectedVisually) {
        const allAssigned = this.toggledItems.every(item => {
          const statement = this.statementsObject[item.id]

          return !statement || this.assigneeId(statement) === this.currentUserId
        })

        if (!allAssigned) {
          dplan.notify.notify('error', Translator.trans('confirm.consolidation.not.assigned'))

          return
        }
      }

      this.storeToggledStatements()
      /*
       * Store the selection first, then navigate to the dedicated group-creation page,
       * whose form reads the selection from localStorage on mount.
       */
      globalThis.location.href = Routing.generate('dplan_procedure_statement_group_create', { procedureId: this.procedureId })
    },

    // Show the "group resolved" toast once when arriving here after the last group member was detached
    notifyClusterResolved () {
      const detachedToastData = lscache.get(`${this.procedureId}:clusterElementDetached`)

      if (detachedToastData) {
        // One-shot flag: remove it so a reload does not re-trigger the toast
        lscache.remove(`${this.procedureId}:clusterElementDetached`)

        const { statementId, clusterId: detachedClusterId } = JSON.parse(detachedToastData)

        dplan.notify.notify('confirm', Translator.trans('confirm.statement.detach.cluster.element', {
          statementId,
          clusterId: detachedClusterId,
        }))
      }

      const clusterId = lscache.get(`${this.procedureId}:clusterResolved`)

      if (!clusterId) {
        return
      }

      // One-shot flag: remove it so a reload does not re-trigger the toast
      lscache.remove(`${this.procedureId}:clusterResolved`)
      dplan.notify.notify('confirm', Translator.trans('confirm.statement.cluster.resolved', { clusterId }))
    },

    handleFullTextAction (statementId) {
      const attributes = this.statementsObject[statementId].attributes

      if (!attributes) {
        return
      }

      if (!attributes.isFulltextDisplayed) {
        this.getStatementsFullText(statementId)

        return
      }

      this.toggleFulltext(statementId)
    },

    handleSizeChange (newSize) {
      const page = Math.floor((this.pagination.perPage * (this.pagination.currentPage - 1) / newSize) + 1)

      this.pagination.perPage = newSize
      this.getItemsByPage(page)
    },

    /**
     * If statement already has segments, do nothing
     * If statement is not claimed, silently assign it to the current user and go to split statement view
     * If statement is claimed by current user, go to split statement view
     * If statement is claimed by another user, ask the current user to claim it and, after they confirm, assign it to
     * the current user, then go to split statement view. If the user doesn't confirm, do nothing.
     * @param statementId {string}
     * @param assignee {object} { data: { id: string, type: string }}
     * @param segmentsCount {number || string} can be a number or '-'
     */
    handleStatementSegmentation (statementId, assignee, segmentsCount) {
      const isStatementSegmented = this.isStatementSegmented(segmentsCount)
      const isStatementClaimedByCurrentUser = assignee.id === this.currentUserId
      const isStatementClaimed = assignee.id !== ''
      const isStatementClaimedByOtherUser = isStatementClaimed && !isStatementClaimedByCurrentUser

      if (isStatementSegmented) {
        return
      }

      if (isStatementClaimedByCurrentUser) {
        window.location.href = Routing.generate('dplan_drafts_list_edit', { statementId, procedureId: this.procedureId })
      }

      if (!isStatementClaimed || (isStatementClaimedByOtherUser && dpconfirm(Translator.trans('warning.statement.needLock.generic')))) {
        this.claimStatement(statementId)
          .then(() => {
            window.location.href = Routing.generate('dplan_drafts_list_edit', { statementId, procedureId: this.procedureId })
          })
          .catch(err => {
            console.error(err)
          })
      }
    },

    /**
     * @param segmentsCount {number || string} can be a number or '-'
     */
    isSplitDisabled (segmentsCount) {
      return !hasPermission('feature_segmentation_start') || this.isStatementSegmented(segmentsCount)
    },

    /**
     * @param segmentsCount {number || string} can be a number or '-'
     */
    isStatementSegmented (segmentsCount) {
      return segmentsCount > 0
    },

    /**
     * Already segmented statements cannot be split by anyone, so they get no role hint.
     * @param segmentsCount {number || string} can be a number or '-'
     */
    splitMissingRoleHint (segmentsCount) {
      if (hasPermission('feature_segmentation_start') || this.isStatementSegmented(segmentsCount)) {
        return ''
      }

      return Translator.trans('statement.split.missing_role')
    },

    renderStatementText (text) {
      /*
       * Truncated list preview: strip image references to plain text. The full
       * image + link renders in the expanded detail panel (see displayedText).
       */
      return stripInlineImageAnchors(text)
    },

    resetColumnSelection () {
      localStorage.removeItem(this.storageKeyColumns)
      localStorage.removeItem(`dpDataTable:columnOrder:${this.storageKeyColumns}`)
      this.setCurrentSelection([...this.defaultColumnSelection])

      // Clear persisted column widths
      Object.keys(localStorage)
        .filter((key) =>
          key.startsWith('dpDataTable:colWidth:statementsListColumnWidths:'),
        )
        .forEach((key) => localStorage.removeItem(key))

      this.columnSelectorKey++
    },

    setCurrentSelection (selection) {
      this.currentSelection = selection
    },

    getCustomFieldLabels (customFields, definition) {
      const storedValue = customFields?.find(customField => customField.id === definition.id)?.value

      return resolveCustomFieldLabels(definition, storedValue)
    },

    /*
     * Without the definitions, the custom field columns are unknown. The selector is shown with the stored selection
     * but does not save, which would drop the stored custom field columns.
     */
    showColumnSelectorWithoutCustomFields () {
      const storedSelection = localStorage.getItem(this.storageKeyColumns)

      if (storedSelection) {
        this.currentSelection = JSON.parse(storedSelection)
      }

      this.customFieldsFailed = true
    },

    loadStatementCustomFields () {
      if (!hasPermission('field_statements_custom_fields')) {
        return
      }

      const { fetchCustomFields } = useCustomFields()

      fetchCustomFields(this.procedureId, {
        sourceEntity: 'PROCEDURE',
        targetEntity: 'STATEMENT',
      })
        .then(definitions => {
          this.customFieldDefinitions = definitions
          // The column selector filters the saved selection by the available columns, so it must not mount before they are known
          this.customFieldsReady = true
        })
        .catch(() => {
          // The notification is already shown by useCustomFieldDefinitions
          this.showColumnSelectorWithoutCustomFields()
        })
    },

    applyFilter () {
      this.updateSessionStorage(`${this.procedureId}:statementListFilter`, this.getLastAppliedFilterQuery)
      this.resetSelection()
      this.getItemsByPage(1)
    },

    closeSlidebar () {
      if (this.activeSlidebarPanel === 'versionHistory') {
        this.setVersionHistoryOpenState(false)
      }

      this.activeSlidebarPanel = null
    },

    // Puts the filter restored from the session into the FilterFlyout store, before the first request reads it
    initializeFilter () {
      Object.values(this.initialFilter).forEach(filter => {
        if (filter.condition) {
          this.updateFilterQuery({ [filter.condition.value]: filter })
        }
      })

      this.commitFilterQuery()
    },

    resetFilter () {
      this.$refs.listFilterPanel?.resetAllFilters()
    },

    openSlidebar (panel) {
      this.activeSlidebarPanel = panel
      this.setVersionHistoryOpenState(panel === 'versionHistory')
    },

    openVersionHistory ({ externId, id }) {
      this.showHistory({ externId, id, type: 'statement' })
      this.openSlidebar('versionHistory')
    },

    applySearch (term) {
      this.searchValue = term
      this.getItemsByPage(1)
    },

    applySort (sortValue) {
      this.selectedSort = sortValue
      this.updateSessionStorage('selectedSort', sortValue)
      this.getItemsByPage(1)
    },

    /**
     * Returns an error if claiming fails
     * @return {Promise<*>}
     */
    claimStatement (statementId) {
      const statement = this.statementsObject[statementId]

      if (typeof statement !== 'undefined') {
        const dataToUpdate = { ...statement, ...{ relationships: { ...statement.relationships, ...{ assignee: { data: { type: 'Claim', id: this.currentUserId } } } } } }

        this.setStatement({ ...dataToUpdate, id: statementId })

        const payload = {
          data: {
            id: statementId,
            type: 'Statement',
            relationships: {
              assignee: {
                data: {
                  type: 'Claim',
                  id: this.currentUserId,
                },
              },
            },
          },
        }

        return dpApi.patch(Routing.generate('api_resource_update', { resourceType: 'Statement', resourceId: statementId }), {}, payload)
          .then(() => {
            dplan.notify.notify('confirm', Translator.trans('confirm.statement.assignment.assigned'))
          })
          .catch((err) => {
            console.error(err)
            // Restore statement in store in case request failed
            this.restoreStatementAction(statementId)

            return err
          })
          .finally(() => {
            this.claimLoadingIds.splice(this.claimLoadingIds.indexOf(statementId), 1)
          })
      }
    },

    toggleClaimStatement (assigneeId, statementId) {
      this.claimLoadingIds.push(statementId)

      if (assigneeId !== this.currentUserId) {
        this.claimStatement(statementId)
      } else {
        this.unclaimStatement(statementId)
      }
    },

    // The statement list doesn't register the assessment table's `Statement/setAssigneeAction`.
    assignStatement ({ statementId, assigneeId }) {
      return dpApi({
        method: 'PATCH',
        url: Routing.generate('dplan_claim_statements_api', { statementId }),
        data: {
          data: {
            type: 'user',
            id: assigneeId,
          },
        },
        headers: {
          'Content-type': 'application/vnd.api+json',
          Accept: 'application/vnd.api+json',
        },
      }).then(response => {
        const assignee = assigneeId ?
          {
            id: response.data.data.id,
            uId: response.data.data.id,
            name: response.data.data.attributes.name,
            orgaName: response.data.data.attributes.orgaName,
          } :
          { id: '', name: '', orgaName: '', uId: '' }

        return { id: statementId, assignee }
      })
    },

    // The modal already dispatched the assignment; update the row here so it reflects it without a reload.
    handleEntityAssigned ({ entityId, assignee }) {
      const statement = this.statementsObject[entityId]

      if (!statement) {
        return
      }

      const dataToUpdate = { ...statement, relationships: { ...statement.relationships, assignee: { data: assignee.id ? { type: 'AssignableUser', id: assignee.id } : null } } }

      this.setStatement({ ...dataToUpdate, id: entityId })
    },

    toggleAssignEntityModal (statementId, assigneeId) {
      this.setModalProperty({
        prop: 'assignEntityModal',
        val: {
          entityId: statementId,
          entityType: 'statement',
          initialAssigneeId: assigneeId,
          show: true,
        },
      })
    },

    setVersionHistoryOpenState (isOpen) {
      this.setIsOpen(isOpen)
    },

    storeToggledStatements () {
      // Store selection as criteria so "select all" resolves across pages on load.
      const { search, filter } = this.getParamsForBulkShare()

      lscache.set(this.lsKey.toggledStatements, { search, filter })
    },

    unclaimStatement (statementId) {
      const statement = this.statementsObject[statementId]
      const dataToUpdate = { ...statement, ...{ relationships: { ...statement.relationships, ...{ assignee: { data: { type: 'Claim', id: null } } } } } }

      this.setStatement({ ...dataToUpdate, id: statementId })

      const payload = {
        data: {
          type: 'Statement',
          id: statementId,
          relationships: {
            assignee: {
              data: null,
            },
          },
        },
      }

      return dpApi.patch(Routing.generate('api_resource_update', { resourceType: 'Statement', resourceId: statementId }), {}, payload)
        .catch((err) => {
          this.restoreStatementAction(statementId)
          console.error(err)
        })
        .finally(() => {
          this.claimLoadingIds.splice(this.claimLoadingIds.indexOf(statementId), 1)
        })
    },

    date (d) {
      return formatDate(d)
    },

    /**
     * Fetch the member count for each group head on the current page from the 3.0 StatementGroup
     * endpoint. The 2.0 statement list does not carry the count, so it is loaded per head.
     */
    fetchGroupMemberCounts () {
      if (!hasPermission('feature_statement_cluster')) {
        return
      }

      Object.values(this.statementsObject)
        .filter(statement => statement.attributes.isCluster && this.groupMemberCounts[statement.id] == null)
        .forEach(head => {
          dpApi.get(`${Routing.getBaseUrl()}/api/3.0/StatementGroup/${head.id}`, { properties: ['statementsCount'] })
            .then(response => {
              this.groupMemberCounts[head.id] = response.data.data.attributes.statementsCount
            })
            .catch(error => {
              console.error('Failed to fetch group member count for', head.id, error)
            })
        })
    },

    getItemsByPage (page) {
      const statementFields = [
        // Attributes:
        'authoredDate',
        'authorName',
        'documentTitle',
        'elementTitle',
        'externId',
        'isSubmittedByCitizen',
        'initialOrganisationCity',
        'initialOrganisationDepartmentName',
        'initialOrganisationHouseNumber',
        'initialOrganisationName',
        'initialOrganisationPostalCode',
        'initialOrganisationStreet',
        'internId',
        'isCluster',
        'isPlaceholder',
        'isSubmittedByCitizen',
        'memo',
        'movedStatementId',
        'movedToProcedureId',
        'movedToProcedureName',
        'name',
        'originalId',
        'paragraphTitle',
        'segmentsCount',
        'status',
        'submitDate',
        'submitName',
        'submitType',
        'text',
        'textIsTruncated',
        // Relationships:
        'assignee',
        'sourceAttachment',
      ]

      if (this.isSourceAndCoupledProcedure) {
        statementFields.push('synchronized')
      }

      if (hasPermission('area_statement_segmentation') || hasPermission('feature_segmentation_start')) {
        statementFields.push('segmentDraftList')
      }

      if (hasPermission('field_statements_custom_fields')) {
        statementFields.push('customFields')
      }

      const defaultFilter = {
        'filter[procedureId]': this.procedureId,
      }
      const filter = {
        ...defaultFilter,
        // Custom field filter: customField[<fieldId>][]=<optionId>
        ...this.transformFiltersToApiPlatform(this.getLastAppliedFilterQuery),
      }

      this.fetchStatements({
        include: [
          'assignee',
          'sourceAttachment',
          'sourceAttachment.file',
        ].join(),
        /**
         * API Platform (3.0)
         *
         * Key naming convention:
         * - Main resource type: PascalCase - matches the resource's shortName
         * - Related resources: the relationship path exactly as in `include` (e.g. `sourceAttachment.file`).
         *   Once `fields` is sent, API Platform only includes the paths that are also keys here; a missing
         *   key leaves the relationship pointing to a resource that is not in the response.
         */
        fields: {
          Statement: statementFields.join(),
          assignee: [
            'name',
            'orgaName',
          ].join(),
          sourceAttachment: [
            'file',
          ].join(),
          'sourceAttachment.file': [
            'hash',
          ].join(),
        },
        includePlaceholders: 1,
        page,
        itemsPerPage: this.pagination.perPage,
        ...filter,
        order: this.getOrderParams(),
        ...(this.searchValue !== '' ?
          {
            search: {
              value: this.searchValue,
              ...(this.searchFieldsSelected !== null ? { fieldsToSearch: this.searchFieldsSelected } : {}),
            },
          } :
          {}),
      }).then((data) => {
        /**
         * We need to set the localStorage to be able to persist the last viewed page selected in the vue-sliding-pagination.
         */
        this.setLocalStorage(data.meta)

        this.setNumSelectableItems(data)
        this.updatePagination(data.meta)
        this.fetchGroupMemberCounts()
      }).catch(() => {
        /*
         * DpApi rejects on HTTP >= 400. Don't let it bubble as an unhandled rejection: a stale
         * stored page can be recovered by falling back to page 1; otherwise inform the user.
         */
        if (page === 1) {
          dplan.notify.notify('error', Translator.trans('error.api.generic'))
        } else {
          this.getItemsByPage(1)
        }
      })
    },

    /**
     * Returns the tooltip message for a locked checkbox, specific to why the statement cannot be selected.
     */
    getLockMessage (statement) {
      const { isCluster, isPlaceholder, segmentsCount, synchronized } = statement.attributes

      if (synchronized) {
        return Translator.trans('item.lockedForSelection.sharedStatement')
      }

      if (isCluster) {
        return Translator.trans('item.lockedForSelection.cluster')
      }

      if (isPlaceholder) {
        return Translator.trans('item.lockedForSelection.placeholder')
      }

      if (segmentsCount > 0) {
        return Translator.trans('item.lockedForSelection.segmented')
      }

      return ''
    },

    /**
     * Converts the selected sort (e.g. '-submitDate' or 'elementTitle,documentTitle,paragraphTitle')
     * into the `order` parameter of API 3.0 (e.g. { submitDate: 'desc' }).
     * The sort string itself is kept, because the export and the session storage use it.
     *
     * @returns {Object<string, string>}
     */
    getOrderParams () {
      return Object.fromEntries(
        this.selectedSort
          .split(',')
          .map(key => key.startsWith('-') ? [key.slice(1), 'desc'] : [key, 'asc']),
      )
    },

    /**
     * Returns the hash of the original statement attachment
     */
    getOriginalPdfAttachmentHash (el) {
      if (!el.hasRelationship('sourceAttachment')) {
        return null
      }

      const attachments = el.relationships.sourceAttachment.list()
      const firstAttachment = Object.values(attachments)[0]

      if (!firstAttachment?.relationships?.file) {
        return null
      }

      return firstAttachment.relationships.file.get()?.attributes?.hash || null
    },

    /**
     * Returns the params needed for the RPC to synchronize statements in coupled procedures.
     * We need to send a filter and a search with the call.
     * There are three different cases for the filter.
     * 1. All items
     * 2. All items minus deselected items
     * 3. Only selected items
     * We can group filters, so multiple conditions are applied.
     * You can find more on how to use filters in the documentation here
     * {@link https://demoseurope.youtrack.cloud/articles/TECH-A-105}.
     *
     * @param {boolean} [isDry=false] If set to true, the call will be executed as dry run - no actions will be applied.
     *
     * @returns {Object}
     */
    getParamsForBulkShare (isDry = false) {
      const params = {
        dry: isDry,
        search: {
          value: this.searchValue,
          ...this.searchFieldsSelected !== null ? { fieldsToSearch: this.searchFieldsSelected } : {},
        },
      }

      /*
       * When tracking deselected items, we want the action to apply to all but the deselected items.
       * That's why `AND` is used as conjunction, and `<>` (not equal) as operator, in that case.
       */
      const filterForToggledItems = {}

      if (this.toggledItems.length > 0) {
        filterForToggledItems.statementFilterGroup = {
          group: {
            conjunction: this.trackDeselected ? 'AND' : 'OR',
          },
        }
        this.toggledItems.forEach((item, idx) => {
          filterForToggledItems['statement_' + idx] = {
            condition: {
              path: 'id',
              value: item.id,
              memberOf: 'statementFilterGroup',
              operator: this.trackDeselected ? '<>' : '=',
            },
          }
        })
      }

      // If we send a dry call, we always need to get all statements
      if (this.allSelectedVisually || isDry) {
        // All
        params.filter = {
          procedureId: {
            condition: {
              path: 'procedure.id',
              value: this.procedureId,
            },
          },
        }
      } else if (this.trackDeselected) {
        // All but deselected
        params.filter = {
          procedureId: {
            condition: {
              path: 'procedure.id',
              value: this.procedureId,
            },
          },
          ...filterForToggledItems,
        }
      } else {
        // Only selected
        params.filter = filterForToggledItems
      }

      return params
    },

    getStatementsFullText (statementId) {
      return dpApi.get(Routing.generate('api_resource_get', { resourceType: 'Statement', resourceId: statementId }), { fields: { Statement: ['fullText'].join() } })
        .then(response => {
          const oldStatement = Object.values(this.statementsObject).find(el => el.id === statementId)
          const fullText = response.data.data.attributes.fullText
          const updatedStatement = { ...oldStatement, attributes: { ...oldStatement.attributes, fullText, isFulltextDisplayed: true } }

          this.setStatement({ ...updatedStatement, id: statementId })
        })
    },

    handleBulkShare () {
      if (window.dpconfirm(Translator.trans('procedure.share_statements.bulk.confirm'))) {
        const params = this.getParamsForBulkShare()

        dplan.notify.notify('warning', Translator.trans('procedure.share_statements.info.duration'))
        dpRpc('statement.procedure.sync', params)
          .then(response => {
            /*
             * Error messages are displayed with "checkResponse", but we need to check for error here to, because
             * we also get 200 status with an error
             */
            if (!response.data[0].error) {
              this.getItemsByPage(this.pagination.currentPage)
              this.resetSelection()
            }
          })
          .catch(e => {
            console.error(e)
          })
      }
    },

    handleFullscreenMode () {
      this.isFullscreen = !this.isFullscreen
      if (this.isFullscreen) {
        document.querySelector('html').setAttribute('style', 'overflow: hidden')
      } else {
        document.querySelector('html').removeAttribute('style')
      }
    },

    resetSearch () {
      this.searchValue = ''
      this.getItemsByPage(1)
      this.$refs.customSearchStatements.toggleAllFields(false)
    },

    restoreSelectedSort () {
      const storedSort = this.getItemFromSessionStorage('selectedSort')

      if (storedSort) {
        this.selectedSort = storedSort
      }
    },

    /**
     * If the procedure is coupled get the num of total items, that are not synchronized yet and
     * therefor are selectable, and set the num of total items to it.
     * Otherwise, set it to the total number of items available.
     */
    setNumSelectableItems (data) {
      if (this.isSourceAndCoupledProcedure) {
        // Call without actually changing anything in the backend.
        dpRpc('statement.procedure.sync', this.getParamsForBulkShare(true), 'rpc_generic_post')
          .then((response) => {
            // ActuallySynchronizedStatementCount is the num of items that are not synchronized yet, but can be
            this.allItemsCount = response.data[0].result.actuallySynchronizedStatementCount
          })
          .catch(e => {
            console.error(e)
          })
      } else {
        this.allItemsCount = data.meta.totalItems
      }
    },

    showHintAndDoExport ({ route, docxHeaders, fileNameTemplate, shouldConfirm, isObscured, isInstitutionDataCensored, isCitizenDataCensored, tagFilterIds, customHeaderText }) {
      // The grouped DOCX/ODT and the ZIP export can time out, so they run as a background job
      const asyncStartRoute = {
        dplan_statement_segments_export: 'dplan_statement_segments_export_async_start',
        dplan_statement_segments_export_packaged: 'dplan_statement_segments_export_packaged_async_start',
      }[route]
      const url = this.exportRoute(asyncStartRoute ?? route, docxHeaders, fileNameTemplate, isObscured, isInstitutionDataCensored, isCitizenDataCensored, tagFilterIds, customHeaderText)

      if (shouldConfirm && !window.dpconfirm(Translator.trans('export.statements.hint'))) {
        return
      }

      if (!asyncStartRoute) {
        window.location.href = url

        return
      }

      dplan.notify.notify('info', Translator.trans('export.processing'))
      fetch(url, { method: 'POST', credentials: 'same-origin' })
        .then(response => response.json())
        .then(({ jobId }) => pollExportJob({
          key: `segments.${this.procedureId}.${jobId}`,
          statusUrl: Routing.generate('dplan_statement_segments_export_status', { procedureId: this.procedureId, jobId }),
          downloadUrl: Routing.generate('dplan_statement_segments_export_download', { procedureId: this.procedureId, jobId }),
        }))
        .catch(() => dplan.notify.error(Translator.trans('error.export')))
    },

    handleMoveToProcedure () {
      // Reload to show the placeholder row that replaces the moved statement
      this.getItemsByPage(this.pagination.currentPage)
    },

    isMovedToAccessibleProcedure (procedureId) {
      return hasOwnProp(this.accessibleProcedures, procedureId)
    },

    openCopyStatementModal (id) {
      this.setModalProperty({ prop: 'copyStatementModal', val: { show: true, statementId: id } })
    },

    openMoveStatementModal (id) {
      this.setModalProperty({ prop: 'moveStatementModal', val: { show: true, statementId: id } })
    },

    storeNavigationContextInLocalStorage () {
      lscache.set(`${this.procedureId}:navigation:source`, 'StatementsList')
    },

    triggerStatementDeletion (id) {
      if (window.confirm(Translator.trans('check.statement.delete'))) {
        // Override the default success callback to display a custom message
        this.$store.api.successCallbacks[0] = async (success) => this.$store.api.handleResponse(success, {
          200: { type: 'confirm', text: Translator.trans('confirm.statement.deleted') },
          204: { type: 'confirm', text: Translator.trans('confirm.statement.deleted') },
        })

        this.deleteStatement(id)
          .then(() => {
            /*
             * If this was the only item on the current page, that page no longer exists after
             * deletion — go back to the previous page directly
             * instead of requesting an out-of-range page.
             */
            if (this.items.length <= 1 && this.pagination.currentPage > 1) {
              this.pagination.currentPage -= 1
            }

            this.getItemsByPage(this.pagination.currentPage)
            // Reset the custom success callback to the default one
            this.$store.api.successCallbacks[0] = this.$store.api.handleResponse
          })
      }
    },

    toggleFulltext (statementId) {
      const statement = this.statementsObject[statementId]
      const isFulltext = statement.attributes.isFulltextDisplayed

      this.setStatement({ ...{ ...statement, attributes: { ...statement.attributes, isFulltextDisplayed: !isFulltext }, id: statementId } })
    },

    toggleFullTextLabel (statementId) {
      const { attributes } = this.statementsObject[statementId]

      if (!attributes) {
        return ''
      }

      return Translator.trans(attributes.isFulltextDisplayed ? 'show.less' : 'show.more')
    },

    updateSearchFields (selectedFields) {
      const planDocumentFields = ['documentTitle', 'elementTitle', 'paragraphTitle']

      this.searchFieldsSelected = selectedFields?.flatMap(field => field === 'planDocument' ? planDocumentFields : [field]) ?? null
    },
  },

  mounted () {
    /*
     * Defer to after the whole tree (incl. the root app) is mounted, since dplan.notify is only
     * set in the root's mounted hook, which runs after this child's mounted.
     */
    this.$nextTick(() => this.notifyClusterResolved())

    if (lscache.get(`${this.procedureId}:navigation:source`)) {
      lscache.remove(`${this.procedureId}:navigation:source`)
    }

    this.fetchAssignableUsers({
      include: 'orga',
      fields: {
        AssignableUser: [
          'firstname',
          'lastname',
          'orga',
        ].join(),
        orga: 'name',
      },
    })
    this.loadStatementCustomFields()
    this.initPagination()
    /*
     * After grouping, the statement count shrinks, so the persisted page may no longer exist.
     * Start on page 1 to avoid an out-of-range request (and its slow double-fetch).
     */
    if (lscache.get(`${this.procedureId}:statementListResetPage`)) {
      lscache.remove(`${this.procedureId}:statementListResetPage`)
      this.pagination.currentPage = 1
    }

    this.restoreSelectedSort()
    this.initializeFilter()
    this.getItemsByPage(this.pagination.currentPage)
  },
}
</script>
