<license>
  (c) 2010-present DEMOS plan GmbH.

  This file is part of the package demosplan,
  for more information see the license file.

  All rights reserved
</license>

<template>
  <div>
    <dp-slidebar
      :open="slidebar.isOpen"
      @close="resetSlidebar"
    >
      <version-history
        v-if="slidebar.showTab === 'history'"
        class="u-pr"
        :entity-id="slidebar.segmentId"
        :extern-id="slidebar.externId"
        :procedure-id="procedure.id"
        entity-type="segment"
      />
      <segment-comments-list
        v-if="hasPermission('feature_segment_comment_list_on_segment')"
        v-show="slidebar.showTab === 'comments'"
        ref="commentsList"
        class="u-mb-2 u-pr"
        :current-user="currentUser"
      />
      <segment-location-map
        v-if="isMapDataLoaded"
        v-show="slidebar.showTab === 'map'"
        ref="locationMap"
        :map-data="procedureMapSettings"
        :procedure-id="procedure.id"
        :segment-id="slidebar.segmentId"
        :statement-id="statementId"
      />
      <dp-segment-recommendation-email
        :current-user-email="currentUser.email"
        :procedure-name="procedure.name"
      />
    </dp-slidebar>

    <dp-confirm-dialog
      ref="dissolveGroupConfirmDialog"
      :message="Translator.trans('check.cluster.release')"
    />

    <dp-sticky-element v-if="statement">
      <header class="border--bottom u-pv-0_5 flow-root">
        <div class="inline-flex space-inline-m">
          <status-badge
            class="mr-2"
            :status="statement.attributes.status || 'new'"
          />
          <h1 class="font-size-larger align-middle inline-block u-m-0">
            #{{ statementExternId }}
          </h1>
          <div
            v-if="hasPermission('feature_segment_recommendation_edit')"
            class="btn-group"
          >
            <a
              href="#recommendation"
              class="btn btn--outline btn--primary p-2"
              :class="{'is-current': currentAction === 'recommendation'}"
              data-cy="addRecommendation"
            >
              {{ Translator.trans('segment.recommendation') }}
            </a>
            <a
              href="#details"
              class="btn btn--outline btn--primary p-2"
              :class="{'is-current': currentAction === 'details'}"
              data-cy="editText"
            >
              {{ Translator.trans('details') }}
            </a>
          </div>
        </div>
        <ul class="float-right space-inline-s flex items-center">
          <li v-if="!statement.attributes.synchronized && hasPermission('feature_statement_claim')">
            <dp-claim
              class="rounded-button px-1 py-0.5 leading-[2] whitespace-nowrap text-interactive hover:text-interactive-hover hover:bg-interactive-subtle-hover active:text-interactive-active active:bg-interactive-subtle-active"
              :assigned-id="currentAssignee.id"
              :assigned-name="currentAssignee.name"
              :assigned-organisation="currentAssignee.orgaName"
              :current-user-id="currentUser.id"
              entity-type="statement"
              :is-loading="isLoading"
              :label="Translator.trans(`${currentUser.id === currentAssignee.id ? 'assigned' : 'assign'}`)"
              @click="toggleClaimStatement"
            />
          </li>
          <li v-if="hasPermission('feature_segments_of_statement_list_export')">
            <statement-export-modal
              :procedure-id="procedure.id"
              data-cy="statementSegmentsList:export"
              is-single-statement-export
              @export="showHintAndDoExport"
            />
          </li>
          <li v-if="hasPermission('feature_read_source_statement_via_api')">
            <dp-flyout :disabled="isDisabledAttachmentFlyout">
              <template v-slot:trigger>
                <span>
                  {{ Translator.trans('attachments') }}
                  <span v-text="attachmentsAndOriginalPdfCount" />
                  <i
                    class="fa fa-angle-down"
                    aria-hidden="true"
                  />
                </span>
              </template>
              <template v-if="statement">
                <div class="overflow-x-scroll break-words max-h-13 max-w-14 w-max">
                  <span
                    v-if="originalAttachment.hash"
                    class="block weight--bold"
                  >
                    {{ Translator.trans('original.pdf') }}
                  </span>
                  <statement-meta-attachments-link
                    v-if="originalAttachment.hash"
                    class="block whitespace-normal u-mr-0_75"
                    :attachment="originalAttachment"
                    :procedure-id="procedure.id"
                  />
                  <span
                    v-if="additionalAttachments.length > 0"
                    class="block weight--bold"
                  >
                    {{ Translator.trans('more.attachments') }}
                  </span>
                  <statement-meta-attachments-link
                    v-for="attachment in additionalAttachments"
                    :key="attachment.hash"
                    class="block whitespace-normal u-mr-0_75"
                    :attachment="attachment"
                    :procedure-id="procedure.id"
                  />
                </div>
              </template>
            </dp-flyout>
          </li>
          <li>
            <dp-flyout>
              <template v-slot:trigger>
                <span>
                  {{ Translator.trans('statement.metadata') }}
                  <i
                    class="fa fa-angle-down"
                    aria-hidden="true"
                  />
                </span>
              </template>
              <statement-meta-tooltip
                v-if="statement"
                :statement="statement"
                :submit-type-options="submitTypeOptions"
              />
            </dp-flyout>
          </li>
          <li v-if="isGroupMember">
            <dp-button
              :text="Translator.trans('cluster.element.release', { groupName })"
              class="ml-2 h-fit"
              color="warning"
              data-cy="statementSegmentsList:detachFromGroup"
              variant="subtle"
              @click="detachFromGroup"
            />
          </li>
          <li v-if="isCluster">
            <dp-button
              :text="Translator.trans('cluster.release')"
              class="h-fit"
              color="warning"
              data-cy="statementSegmentsList:dissolveGroup"
              variant="subtle"
              @click="dissolveGroup"
            />
          </li>
        </ul>
      </header>
    </dp-sticky-element>

    <div class="u-mt-0_5">
      <!--Statement meta data -->
      <statement-meta
        v-if="showInfobox && statement"
        :attachments="filteredAttachments"
        :available-counties="availableCounties"
        :available-municipalities="availableMunicipalities"
        :available-priority-areas="availablePriorityAreas"
        :current-user-id="currentUser.id"
        :editable="editable"
        :is-source-and-coupled-procedure="isSourceAndCoupledProcedure"
        :statement-form-definitions="statementFormDefinitions"
        :procedure="procedure"
        :procedure-statement-priority-area="procedureStatementPriorityArea"
        :statement="statement"
        :submit-type-options="submitTypeOptions"
        @close="showInfobox = false"
        @input="checkStatementClaim"
        @save="(statement) => saveStatement(statement)"
        @updated-voters="getStatement"
      />
      <segments-recommendations
        v-if="currentAction === 'recommendation' && hasPermission('feature_segment_recommendation_edit')"
        :current-user="currentUser"
        :procedure-id="procedure.id"
        :statement-id="statementId"
      />
      <statement-segments-edit
        v-else-if="currentAction === 'details' && statement"
        :current-user="currentUser"
        :editable="editable"
        :has-draft-segments="hasDraftSegments()"
        :statement-id="statementId"
        @statement-text:updated="checkStatementClaim"
        @save-statement="saveStatement"
      />
    </div>
    <dp-button
      class="mt-4"
      color="primary"
      :href="sanitizedReturnLink"
      :text="sourcePageButtonText"
      @click="removeNavigationSourceStorageEntry"
    />
  </div>
</template>

<script>
import {
  dpApi,
  DpButton,
  DpConfirmDialog,
  DpFlyout,
  DpSlidebar,
  DpStickyElement,
} from '@demos-europe/demosplan-ui'
import { mapActions, mapGetters, mapMutations, mapState } from 'vuex'
import { buildDetailedStatementQuery } from '../Shared/utils/statementQueryBuilder'
import DpClaim from '@DpJs/components/statement/DpClaim.vue'
import DpSegmentRecommendationEmail from '@DpJs/components/statement/statement/DpSegmentRecommendationEmail.vue'
import lscache from 'lscache'
import { redirectToStatementListWithGroupResolvedToast } from '../Shared/utils/redirectToStatementListWithGroupResolvedToast'
import { sanitizeUrl } from '@braintree/sanitize-url'
import SegmentCommentsList from './SegmentCommentsList.vue'
import SegmentLocationMap from './SegmentLocationMap.vue'
import SegmentsRecommendations from './SegmentsRecommendations.vue'
import StatementExportModal from '@DpJs/components/statement/statementExportModal/StatementExportModal.vue'
import StatementMeta from './StatementMeta/StatementMeta.vue'
import StatementMetaAttachmentsLink from './StatementMeta/StatementMetaAttachmentsLink.vue'
import StatementMetaTooltip from '@DpJs/components/statement/StatementMetaTooltip.vue'
import StatementSegmentsEdit from './StatementSegmentsEdit.vue'
import StatusBadge from '../Shared/StatusBadge.vue'
import VersionHistory from '@DpJs/components/statement/statement/VersionHistory.vue'

export default {
  name: 'StatementSegmentsList',

  components: {
    DpButton,
    DpClaim,
    DpConfirmDialog,
    DpFlyout,
    DpSegmentRecommendationEmail,
    DpSlidebar,
    DpStickyElement,
    SegmentCommentsList,
    SegmentLocationMap,
    SegmentsRecommendations,
    StatementExportModal,
    StatementMeta,
    StatementMetaAttachmentsLink,
    StatementMetaTooltip,
    StatementSegmentsEdit,
    StatusBadge,
    VersionHistory,
  },

  provide () {
    return {
      procedureId: this.procedure.id,
      recommendationProcedureIds: this.recommendationProcedureIds,
    }
  },

  props: {
    availableCounties: { // TODO: has to be adjusted in the BE
      type: Array,
      required: false,
      default: () => [],
    },

    availableMunicipalities: { // TODO: has to be adjusted in the BE
      type: Array,
      required: false,
      default: () => [],
    },

    availablePriorityAreas: { // TODO: has to be adjusted in the BE
      type: Array,
      required: false,
      default: () => [],
    },

    currentUser: {
      type: Object,
      required: true,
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

    procedure: {
      type: Object,
      required: true,
      validator: (p) => {
        let valid = true

        Object.keys(p).forEach(key => {
          if (!['id', 'name', 'orgaName'].includes(key)) {
            valid = false
          }
        })

        return valid
      },
    },

    procedureStatementPriorityArea: {
      type: Boolean,
      required: false,
      default: false,
    },

    recommendationProcedureIds: {
      type: Array,
      required: false,
      default: () => ([]),
    },

    statementId: {
      type: String,
      required: true,
    },

    statementExternId: {
      type: String,
      required: true,
    },

    statementFormDefinitions: {
      required: true,
      type: Object,
    },

    submitTypeOptions: {
      type: Array,
      required: false,
      default: () => [],
    },
  },

  data () {
    return {
      currentAction: 'recommendation',
      isLoading: false,
      isMapDataLoaded: false,
      isMapDataRequested: false,
      procedureMapSettings: {},
      returnLink: Routing.generate('dplan_segments_list', { procedureId: this.procedure.id }),
      segmentDraftList: '',
      // Add key to meta box to rerender the component in case the save request fails and the data is store in set back to initial values
      showInfobox: false,
      sourcePage: '',
      statementClaimChecked: false,
      submittersList: '',
    }
  },

  computed: {
    ...mapState('AssignableUser', {
      assignableUsersObject: 'items',
    }),

    ...mapState('StatementSegment', {
      segments: 'items',
    }),

    ...mapState('Statement', {
      statements: 'items',
    }),

    ...mapState('SegmentSlidebar', [
      'slidebar',
    ]),

    ...mapGetters('SegmentSlidebar', [
      'commentsList',
    ]),

    ...mapState('Tag', {
      tagsItems: 'items',
    }),

    ...mapState('TagTopic', {
      tagTopicsItems: 'items',
    }),

    additionalAttachments () {
      if (this.statement?.hasRelationship('genericAttachments')) {
        const attachments = this.statement.relationships.genericAttachments.list()

        return Object.values(attachments).map(attachment => {
          const file = attachment?.relationships?.file.get()

          return {
            filename: file.attributes.filename,
            hash: file.attributes.hash,
            id: attachment.id,
          }
        })
      } else {
        return []
      }
    },

    assignableUsers () {
      return Object.keys(this.assignableUsersObject).length ?
        Object.values(this.assignableUsersObject).map(user => ({
          name: user.attributes.firstname + ' ' + user.attributes.lastname,
          id: user.id,
        })) :
        []
    },

    attachmentsAndOriginalPdfCount () {
      // While waiting for the API response, a placeholder string is shown
      if (this.statement === null) {
        return '...'
      }

      const originalPdfCount = this.originalAttachment.hash ? '1' : '-'
      const additionalAttachmentsCount = this.additionalAttachments.length === 0 ? '-' : this.additionalAttachments.length

      return ' (' + originalPdfCount + '/' + additionalAttachmentsCount + ')'
    },

    currentAssignee () {
      let currentAssigneeId = null

      if (this.statement?.relationships?.assignee.data && this.statement.relationships.assignee.data.id !== null) {
        currentAssigneeId = this.statement.relationships.assignee.data.id
      }

      if (currentAssigneeId) {
        const assignee = this.assignableUsersObject[currentAssigneeId] || { attributes: {} }
        const assigneeOrga = assignee.rel ? assignee.rel('orga') : null

        return {
          id: currentAssigneeId,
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
    // TO DO: add check for original statement
    editable () {
      return hasPermission('feature_segment_edit') && this.isCurrentUserAssigned && !this.statement.attributes.synchronized
    },

    filteredAttachments () {
      return {
        additionalAttachments: this.additionalAttachments,
        originalAttachment: this.originalAttachment,
      }
    },

    // The group is identified by the head statement's externId (e.g. "GM7"), reachable via the headStatement relationship
    groupName () {
      return this.statement?.relationships?.headStatement?.data ?
        this.statement.relationships.headStatement.get()?.attributes?.externId || '' :
        ''
    },

    hasSegments () {
      return Object.keys(this.segments).length > 0
    },

    // This statement is the group's head (the cluster statement itself), not one of its members
    isCluster () {
      return Boolean(this.statement?.attributes?.isCluster)
    },

    isCurrentUserAssigned () {
      if (this.statement.relationships && this.statement?.relationships?.assignee?.data !== null) {
        return this.currentUser.id === this.statement.relationships.assignee.data.id
      }

      return false
    },

    isDisabledAttachmentFlyout () {
      // If the statement has not loaded yet, attachments can not be determined, the control is disabled in that case.
      if (!this.statement) {
        return true
      }

      return !this.originalAttachment.hash && this.additionalAttachments.length === 0
    },

    // A statement is a group member when it points to a head statement
    isGroupMember () {
      return Boolean(this.statement?.relationships?.headStatement?.data)
    },

    navigationSource () {
      return lscache.get(`${this.procedure.id}:navigation:source`)
    },

    originalAttachment () {
      const originalAttachment = this.statement.hasRelationship('sourceAttachment') ?
        Object.values(this.statement.relationships.sourceAttachment.list())[0] :
        {}

      const file = originalAttachment?.relationships?.file.get()

      return originalAttachment && file ?
        {
          filename: file.attributes.filename,
          hash: file.attributes.hash,
          id: originalAttachment.id,
        } :
        {}
    },

    sanitizedReturnLink () {
      return sanitizeUrl(this.returnLink)
    },

    sourcePageButtonText () {
      if (this.sourcePage === 'StatementsList') {
        return Translator.trans('back.to.statements.list')
      }

      return Translator.trans('back.to.segments.list')
    },

    statement () {
      return this.statements[this.statementId] || null
    },
  },

  watch: {
    currentAction: {
      handler () {
        this.showInfobox = this.currentAction === 'details'
      },
      deep: false, // Set default for migrating purpose. To know this occurrence is checked
    },

    'slidebar.showTab': {
      handler (tab) {
        if (tab === 'map') {
          this.loadMapData()
        }
      },
      immediate: true,
    },
  },

  methods: {
    async loadMapData () {
      if (this.isMapDataRequested) {
        return
      }

      this.isMapDataRequested = true

      let settings, layers

      try {
        [settings, layers] = await Promise.all([
          this.fetchProcedureMapSettings({ procedureId: this.procedure.id }),
          this.fetchLayers(),
        ])
      } catch (error) {
        console.error('Failed to load map data:', error)
        dplan.notify.error(Translator.trans('error.api.generic'))
        // Opening the map again tries again
        this.isMapDataRequested = false

        return
      }

      this.procedureMapSettings = {
        ...this.procedureMapSettings,
        ...(settings?.attributes ?? {}),
        layers: layers.data.data
          .filter(layer => layer.attributes.isEnabled && layer.attributes.hasDefaultVisibility)
          .map(layer => layer.attributes),
      }
      this.isMapDataLoaded = true
    },

    ...mapActions('AdminProcedure', {
      getAdminProcedureWithFields: 'get',
    }),

    ...mapMutations('SegmentSlidebar', [
      'setContent',
      'setProperty',
    ]),

    ...mapMutations('Statement', {
      setStatement: 'setItem',
    }),

    ...mapActions('AssignableUser', {
      listAssignableUser: 'list',
    }),

    ...mapActions('ProcedureMapSettings', {
      fetchLayers: 'fetchLayers',
      fetchProcedureMapSettings: 'fetchProcedureMapSettings',
    }),

    ...mapActions('Statement', {
      getStatementAction: 'get',
      saveStatementAction: 'save',
      updateStatementAction: 'update',
      restoreStatementAction: 'restoreFromInitial',
    }),

    ...mapActions('SegmentSlidebar', [
      'toggleSlidebarContent',
    ]),

    ...mapActions('Tag', {
      listTags: 'list',
    }),

    ...mapActions('TagTopic', {
      listTagTopics: 'list',
    }),

    checkStatementClaim () {
      if (this.statementClaimChecked === false) {
        this.statementClaimChecked = true
        const isAssignedToCurrentUser = this.statement.hasRelationship('assignee') && this.statement.relationships.assignee.data.id === this.currentUser.id

        if (isAssignedToCurrentUser === false) {
          const isAssignedToOtherUser = this.statement.hasRelationship('assignee') && this.statement.relationships.assignee.data.id !== this.currentUser.id

          if (isAssignedToOtherUser && globalThis.dpconfirm(Translator.trans('warning.statement.needLock.generic')) === false) {
            return false
          }
        }
      }
    },

    /**
     * Returns an error if claiming fails
     * @return {Promise<*>}
     */
    claimStatement () {
      this.isLoading = true
      const payload = {
        data: {
          id: this.statement.id,
          type: 'Statement',
          relationships: {
            assignee: {
              data: {
                type: 'Claim',
                id: this.currentUser.id,
              },
            },
          },
        },
      }

      return dpApi.patch(Routing.generate('api_resource_update', { resourceType: 'Statement', resourceId: this.statement.id }), {}, payload)
        .then(() => {
          const dataToUpdate = this.setDataToUpdate(true)

          this.setStatement({ ...dataToUpdate, id: this.statement.id })
          dplan.notify.notify('confirm', Translator.trans('confirm.statement.assignment.assigned'))
        })
        .catch((err) => {
          // Restore statement in store in case request failed
          this.restoreStatementAction(this.statement.id)

          return err
        })
        .finally(() => {
          this.isLoading = false
        })
    },

    async detachFromGroup () {
      const groupId = this.statement?.relationships?.headStatement?.data?.id

      if (!groupId) {
        return
      }

      try {
        /*
         * Detach this member from its group via the idempotent JSON:API relationship endpoint.
         * Only the removed member is sent (delta); PATCH renames the group and no longer changes membership.
         */
        await dpApi.delete(`${Routing.getBaseUrl()}/api/3.0/StatementGroup/${groupId}/relationships/statements`, {}, {}, {
          data: [{ type: 'Statement', id: this.statement.id }],
        })
        dplan.notify.notify('confirm', Translator.trans('confirm.statement.detach.cluster.element', {
          statementId: this.statementExternId,
          clusterId: this.groupName,
        }))
        // Refetch so the headStatement relationship clears and the button hides
        this.getStatement()
      } catch (error) {
        console.error('Failed to remove statement from group:', error)
        dplan.notify.notify('error', Translator.trans('error.statement.detach.cluster.element', {
          statementId: this.statementExternId,
        }))
      }
    },

    async dissolveGroup () {
      const isConfirmed = await this.$refs.dissolveGroupConfirmDialog.open()

      if (!isConfirmed) {
        return
      }

      try {
        // No body needed: the operation is declared deserialize:false/output:false, backend responds 204.
        await dpApi.delete(`${Routing.getBaseUrl()}/api/3.0/StatementGroup/${this.statement.id}`)

        // This head detail page no longer exists once the group is dissolved — go back to the statement list.
        redirectToStatementListWithGroupResolvedToast(this.procedure.id, this.statementExternId)
      } catch (error) {
        console.error('Failed to dissolve statement group:', error)
        dplan.notify.notify('error', Translator.trans('error.api.generic'))
      }
    },

    getActionFromQueryParams (queryParams) {
      const action = queryParams.get('action')

      return action?.split('?')[0] || null
    },

    getStatement () {
      const params = buildDetailedStatementQuery(this.statementId, {
        isSourceAndCoupledProcedure: this.isSourceAndCoupledProcedure,
      })

      return this.getStatementAction(params)
    },

    handleHashChange () {
      const hash = globalThis.location.hash.slice(1)

      if (this.isAllowedAction(hash)) {
        this.currentAction = hash
      }
    },

    /**
     * The recommendation view needs feature_segment_recommendation_edit, also when reached via link.
     * @param action {string|null}
     */
    isAllowedAction (action) {
      if (action === 'details') {
        return true
      }

      return action === 'recommendation' && hasPermission('feature_segment_recommendation_edit')
    },

    hasDraftSegments () {
      return Boolean(this.statement?.attributes?.segmentDraftList?.data?.attributes?.segments?.length)
    },


    moveActionToHash (queryParams) {
      queryParams.delete('action')

      const search = queryParams.toString()
      const searchPart = search ? `?${search}` : ''
      const newUrl = `${globalThis.location.pathname}${searchPart}#${this.currentAction}`

      globalThis.history.replaceState({}, '', newUrl)
    },

    removeNavigationSourceStorageEntry () {
      lscache.remove(`${this.procedure.id}:navigation:source`)
    },

    resetSlidebar () {
      this.$refs.commentsList.$refs.createForm.resetCurrentComment(!this.commentsList.show)
      if (this.$refs.locationMap) {
        this.$refs.locationMap.resetCurrentMap()
      }

      this.setContent({ prop: 'slidebar', val: { externId: '', isOpen: false, showTab: '', segmentId: '' } })
    },

    saveStatement (changes) {
      // If changes has an 'id', it's a full statement object (from StatementSegmentsEdit)
      if (changes.id) {
        this.saveStatementAction(changes.id)
          .then(() => dplan.notify.notify('confirm', Translator.trans('confirm.saved')))
          .catch(() => dplan.notify.error(Translator.trans('error.api.generic')))

        return
      }

      // Partial update path — create new objects to avoid mutating store/initial references in place
      const current = this.statement
      const mergedAttributes = { ...current.attributes, ...changes.attributes }
      const mergedRelationships = { ...current.relationships, ...changes.relationships }

      this.setStatement({ ...current, attributes: mergedAttributes, relationships: mergedRelationships, id: current.id })
      this.saveStatementAction(current.id)
        .then(() => dplan.notify.notify('confirm', Translator.trans('confirm.saved')))
        .catch(() => dplan.notify.error(Translator.trans('error.api.generic')))
    },

    setDataToUpdate (claimingStatement = false) {
      return {
        ...this.statement,
        ...{
          relationships: {
            ...this.statements[this.statement.id].relationships,
            assignee: {
              data: claimingStatement ?
                { type: 'Claim', id: this.currentUser.id } :
                null,
            },
          },
        },
      }
    },

    setInitialAction () {
      const hash = globalThis.location.hash.slice(1)

      if (this.isAllowedAction(hash)) {
        this.currentAction = hash

        return
      }

      const queryParams = new URLSearchParams(globalThis.location.search)
      const actionFromParams = this.getActionFromQueryParams(queryParams)

      const defaultAction = hasPermission('feature_segment_recommendation_edit') ? 'recommendation' : 'details'
      const selectedAction = this.isAllowedAction(actionFromParams) ? actionFromParams : defaultAction

      this.currentAction = selectedAction

      if (actionFromParams) {
        this.moveActionToHash(queryParams)
      }
    },

    setReturnLink () {
      const currentQueryHash =
        lscache.get(`${this.procedure.id}:segments:currentQueryHash`)

      if (currentQueryHash && (!this.sourcePage || this.sourcePage === 'SegmentsList')) {
        this.returnLink =
          Routing.generate('dplan_segments_list_by_query_hash', {
            procedureId: this.procedure.id,
            queryHash: currentQueryHash,
          })
      } else if (this.sourcePage === 'StatementsList') {
        this.returnLink = Routing.generate('dplan_procedure_statement_list', {
          procedureId: this.procedure.id,
        })
      }
    },

    showHintAndDoExport ({ route, docxHeaders, fileNameTemplate, isObscured, isInstitutionDataCensored, isCitizenDataCensored, uploadedDocxTemplate }) {
      const parameters = {
        procedureId: this.procedure.id,
        statementId: this.statementId,
      }

      if (uploadedDocxTemplate) {
        parameters.uploadedDocxTemplate = uploadedDocxTemplate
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

      isObscured && (parameters.isObscured = isObscured)
      isInstitutionDataCensored && (parameters.isInstitutionDataCensored = isInstitutionDataCensored)
      isCitizenDataCensored && (parameters.isCitizenDataCensored = isCitizenDataCensored)

      const hintKey = uploadedDocxTemplate ? 'export.statements.hint.via_template' : 'export.statements.hint'

      if (window.dpconfirm(Translator.trans(hintKey))) {
        window.location.href = Routing.generate(route, parameters)
      }
    },

    toggleClaimStatement () {
      if (this.statements[this.statementId].relationships?.assignee?.data === null || this.currentUser.id !== this.statements[this.statementId].relationships?.assignee?.data?.id) {
        this.claimStatement()
      } else {
        this.unclaimStatement()
      }
    },

    unclaimStatement () {
      this.isLoading = true
      const payload = {
        data: {
          type: 'Statement',
          id: this.statement.id,
          relationships: {
            assignee: {
              data: null,
            },
          },
        },
      }

      return dpApi.patch(Routing.generate('api_resource_update', { resourceType: 'Statement', resourceId: this.statement.id }), {}, payload)
        .then(() => {
          const dataToUpdate = this.setDataToUpdate()

          this.setStatement({ ...dataToUpdate, id: this.statement.id })
          dplan.notify.notify('confirm', Translator.trans('confirm.statement.assignment.unassigned'))
        })
        .catch((err) => {
          this.restoreStatementAction(this.statement.id)
          console.error(err)
        })
        .finally(() => {
          this.isLoading = false
        })
    },
  },

  created () {
    this.setInitialAction()
  },

  mounted () {
    this.getStatement()

    this.sourcePage = this.navigationSource

    this.setReturnLink()

    this.listAssignableUser({
      include: 'orga',
      fields: {
        AssignableUser: [
          'firstname',
          'lastname',
          'orga',
        ].join(),
        orga: 'name',
      },
      sort: 'lastname',
    })
    this.setContent({ prop: 'commentsList', val: { ...this.commentsList, procedureId: this.procedure.id, statementId: this.statementId } })

    const hasTags = Object.keys(this.tagsItems).length > 0
    const hasTopics = Object.keys(this.tagTopicsItems).length > 0

    if (!hasTopics) {
      this.listTagTopics({ page: { size: 1000 } })
    }

    if (!hasTags) {
      this.listTags({ include: 'topic' })
    }

    globalThis.addEventListener('hashchange', this.handleHashChange)
  },

  beforeUnmount () {
    globalThis.removeEventListener('hashchange', this.handleHashChange)
  },
}
</script>
