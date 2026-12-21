<license>
  (c) 2010-present DEMOS plan GmbH.

  This file is part of the package demosplan,
  for more information see the license file.

  All rights reserved
</license>

<template>
  <div class="u-pb-0_5">
    <dp-loading v-if="isLoading" />
    <div v-else>
      <!-- Pagination above table header -->
      <div
        v-if="pagination && pagination.currentPage"
        class="flex justify-between items-center mb-4"
      >
        <dp-pager
          :key="`segmentsPagerTop_${pagination.currentPage}_${pagination.count || 0}`"
          :class="{ 'invisible': isLoading }"
          :current-page="pagination.currentPage"
          :limits="pagination.limits || defaultPagination.limits"
          :per-page="pagination.perPage || defaultPagination.perPage"
          :total-pages="pagination.totalPages || 1"
          :total-items="pagination.total || 0"
          @page-change="handlePageChange"
          @size-change="handleSizeChange"
        />
      </div>

      <div class="segment-list-row">
        <div />
        <div class="py-2 weight--bold">
          {{ Translator.trans('segment') }}
        </div>
        <div class="py-2 flex items-center justify-center">
          <button
            v-tooltip="Translator.trans(isAllCollapsed ? 'aria.expand.all' : 'aria.collapse.all')"
            class="segment-list-toggle-button btn--blank"
            :class="{'reverse': isAllCollapsed === false}"
            @click="toggleAll"
          >
            <i class="fa fa-arrow-up" />
            <i class="fa fa-arrow-down" />
          </button>
        </div>
        <div class="py-2 weight--bold text-right">
          {{ Translator.trans('segment.recommendation') }}
        </div>
        <div />
      </div>

      <!-- info that statement has not been segmented yet -->
      <div v-if="hasSegments === false">
        <p class="flash flash-info u-mb">
          {{ Translator.trans('statement.not.segmented') }}
        </p>
        <div
          v-if="canSplit || hasPermission('feature_segmentation_role_hint')"
          class="text-right u-mb-2"
        >
          <span
            v-tooltip="canSplit ? '' : Translator.trans('statement.split.missing_role')"
            :tabindex="canSplit ? null : 0"
            class="inline-block"
            data-cy="segmentsRecommendations:splitWrapper"
          >
            <dp-button
              :disabled="!canSplit"
              :text="Translator.trans('split.now')"
              data-cy="segmentsRecommendations:split"
              @click="claimAndRedirect"
            />
          </span>
        </div>
      </div>
      <!--Segments, if there are any-->
      <div v-else>
        <statement-segment
          v-for="segment in segments"
          :key="'segment_' + segment.id"
          ref="segment"
          :segment="segment"
          :statement-id="statementId"
          :current-user-id="currentUser.id"
          :current-user-first-name="currentUser.firstname"
          :current-user-last-name="currentUser.lastname"
          :current-user-orga="currentUser.orgaName"
          @unlock="openUnlockModal"
        />

        <!-- Pagination below segments list -->
        <div
          v-if="pagination && pagination.currentPage"
          class="flex justify-between items-center mt-4"
        >
          <dp-pager
            :key="`segmentsPagerBottom_${pagination.currentPage}_${pagination.count || 0}`"
            :class="{ 'invisible': isLoading }"
            :current-page="pagination.currentPage"
            :limits="pagination.limits || defaultPagination.limits"
            :per-page="pagination.perPage || defaultPagination.perPage"
            :total-pages="pagination.totalPages || 1"
            :total-items="pagination.total || 0"
            @page-change="handlePageChange"
            @size-change="handleSizeChange"
          />
        </div>
      </div>
      <segment-unlock-modal
        v-if="hasPermission('feature_administrate_segment_lock')"
        ref="unlockModal"
        :assignable-users="unlockAssignableUsers"
        :places="places"
        @unlock="payload => unlockSegment(payload, () => fetchSegments(pagination?.currentPage || 1))"
      />
    </div>
  </div>
</template>

<script>
import { dpApi, DpButton, DpLoading, DpPager } from '@demos-europe/demosplan-ui'
import { mapActions, mapMutations, mapState } from 'vuex'
import { handleSegmentNavigation } from '@DpJs/lib/segment/handleSegmentNavigation'
import paginationMixin from '@DpJs/components/shared/mixins/paginationMixin'
import { scrollTo } from 'vue-scrollto'
import SegmentUnlockModal from '@DpJs/components/procedure/StatementSegmentsList/SegmentUnlockModal.vue'
import StatementSegment from './StatementSegment.vue'
import { useSegmentUnlock } from '@DpJs/composables/useSegmentUnlock'

export default {
  name: 'SegmentsRecommendations',

  inject: ['procedureId'],

  components: {
    DpButton,
    DpLoading,
    DpPager,
    SegmentUnlockModal,
    StatementSegment,
  },

  mixins: [paginationMixin],

  props: {
    currentUser: {
      type: Object,
      required: true,
    },

    statementId: {
      type: String,
      required: true,
    },
  },

  setup () {
    const { unlockModal, openUnlockModal, unlockSegment } = useSegmentUnlock()

    return { unlockModal, openUnlockModal, unlockSegment }
  },

  data () {
    return {
      isAllCollapsed: true,
      isLoading: false,
      defaultPagination: {
        currentPage: 1,
        limits: [10, 20, 50],
        perPage: 20,
      },
      pagination: {},
      storageKeyPagination: `segmentsRecommendations_${this.statementId}_pagination`,
      segmentNavigation: null,
    }
  },

  computed: {
    ...mapState('StatementSegment', {
      segments: 'items',
    }),

    ...mapState('Place', {
      placeItems: 'items',
    }),

    ...mapState('AssignableUser', {
      assignableUsersObject: 'items',
    }),

    // Splitting needs the role Fachplanung-Eingangsbearbeitung; claiming without it ends in an access denied page
    canSplit () {
      return hasPermission('feature_segmentation_start')
    },

    hasSegments () {
      return Object.keys(this.segments).length > 0
    },

    places () {
      return Object.values(this.placeItems).map(place => ({
        name: place.attributes.name,
        id: place.id,
        locked: place.attributes.locked,
      }))
    },

    statement () {
      return this.$store.state.Statement.items[this.statementId] || null
    },

    // Assignable users including the "not assigned" option, used as the unlock modal default
    unlockAssignableUsers () {
      const users = Object.values(this.assignableUsersObject).map(user => ({
        name: user.attributes.firstname + ' ' + user.attributes.lastname,
        id: user.id,
      }))

      return [{ name: Translator.trans('not.assigned'), id: 'noAssigneeId' }, ...users]
    },
  },

  methods: {
    ...mapActions('AssignableUser', {
      fetchAssignableUsers: 'list',
    }),

    ...mapActions('Place', {
      fetchPlaces: 'list',
    }),

    ...mapActions('Statement', {
      restoreStatementAction: 'restoreFromInitial',
    }),

    ...mapActions('StatementSegment', {
      listSegments: 'list',
    }),

    ...mapMutations('Statement', {
      setStatement: 'setItem',
    }),

    buildFieldsObject (statementSegmentFields) {
      const placeFields = [
        'description',
        ...(hasPermission('feature_segment_lock_by_workflow_place') ? ['locked'] : []),
        'name',
        'solved',
        'sortIndex',
      ]

      const fields = {
        StatementSegment: statementSegmentFields.join(),
        SegmentComment: ['creationDate', 'text', 'submitter', 'place'].join(),
        Place: placeFields.join(),
        Tag: ['title', 'topic'].join(),
        TagTopic: ['title'].join(),
      }

      if (hasPermission('feature_enable_recommendation_versions')) {
        fields.RecommendationVersion = [
          'versionNumber',
          'recommendationText',
          'createdAt']
          .join()
      }

      return fields
    },

    buildStatementSegmentFields () {
      const fields = [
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
      ]

      if (hasPermission('field_statement_deadline')) {
        fields.push('deadline')
      }

      if (hasPermission('feature_enable_recommendation_versions')) {
        fields.push('recommendationVersions')
      }

      if (hasPermission('field_segments_custom_fields')) {
        fields.push('customFields')
      }

      return fields
    },

    buildStatementSegmentInclude () {
      const include = [
        'assignee',
        'comments',
        'comments.place',
        'comments.submitter',
        'place',
        'tags',
        'tags.topic',
      ]

      if (hasPermission('feature_enable_recommendation_versions')) {
        include.push('recommendationVersions')
      }

      return include
    },

    /**
     * Claim statement if necessary/desired, then go to new view:
     * - if statement has assignee and assignee is not currentUser, ask if statement should be claimed and if so, continue
     * - if statement is claimed by currentUser, continue
     * - if statement has no assignee, assign it to currentUser and continue
     *
     * setTimeout is used to slightly delay the redirect so the success notification is visible
     * and the claimed status is correctly reflected when navigating back in the browser
     */
    claimAndRedirect () {
      if (!this.canSplit) {
        return
      }

      if (this.statement.hasRelationship('assignee')) {
        if (this.statement.relationships.assignee.data.id !== this.currentUser.id) {
          if (globalThis.dpconfirm(Translator.trans('warning.statement.needLock.generic'))) {
            this.claimStatement()
              .then(() => {
                setTimeout(() => {
                  this.goToSplitStatementView()
                }, 1000)
              })
              .catch(() => {
                dplan.notify.notify('error', Translator.trans('error.statement.assignment.assigned'))
              })
          }
        } else {
          this.goToSplitStatementView()
        }
      } else {
        this.claimStatement()
          .then(() => {
            setTimeout(() => {
              this.goToSplitStatementView()
            }, 1000)
          })
          .catch(() => {
            dplan.notify.notify('error', Translator.trans('error.statement.assignment.assigned'))
          })
      }
    },

    /**
     * Returns an error if claiming fails
     * @return {Promise<*>}
     */
    claimStatement () {
      const dataToUpdate = { ...this.statement, ...{ relationships: { ...this.statement.relationships, ...{ assignee: { data: { type: 'Claim', id: this.currentUser.id } } } } } }

      this.setStatement({ ...dataToUpdate, id: this.statementId })

      const payload = {
        data: {
          id: this.statementId,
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

      return dpApi.patch(Routing.generate('api_resource_update', { resourceType: 'Statement', resourceId: this.statementId }),
        {},
        payload,
        {
          messages: {
            200: {
              text: Translator.trans('confirm.statement.assignment.assigned'),
              type: 'confirm',
            },
            204: {
              text: Translator.trans('confirm.statement.assignment.assigned'),
              type: 'confirm',
            },
          },
        },
      )
        .catch((err) => {
          // Restore statement in store in case request failed
          this.restoreStatementAction(this.statementId)
          throw err
        })
    },

    async calculateSegmentPage (page) {
      const { calculatedPage, perPage } = await this.segmentNavigation.calculatePageForSegment()

      if (!calculatedPage) {
        return { page, shouldRemoveParam: false }
      }

      this.pagination.currentPage = calculatedPage

      if (perPage) {
        this.pagination.perPage = perPage
      }

      return { page: calculatedPage, shouldRemoveParam: true }
    },

    async fetchSegments (page = 1) {
      const statementSegmentFields = this.buildStatementSegmentFields()
      const statementSegmentInclude = this.buildStatementSegmentInclude()

      this.isLoading = true

      const { page: targetPage, shouldRemoveParam } = await this.calculateSegmentPage(page)

      await this.fetchPlaces({
        fields: {
          Place: [
            'description',
            ...(hasPermission('feature_segment_lock_by_workflow_place') ? ['locked'] : []),
            'name',
            'solved',
            'sortIndex',
          ].join(),
        },
        sort: 'sortIndex',
      })

      await this.fetchAssignableUsers({
        fields: {
          AssignableUser: [
            'firstname',
            'lastname',
            'orga',
          ].join(),
          orga: ['name'].join(),
        },
        include: 'orga',
        sort: 'lastname',
      })

      const fields = this.buildFieldsObject(statementSegmentFields)

      const response = await this.listSegments({
        include: statementSegmentInclude.join(),
        fields,
        page: {
          number: targetPage,
          size: this.pagination?.perPage || this.defaultPagination.perPage,
        },
        sort: 'orderInProcedure',
        filter: {
          parentStatementOfSegment: {
            condition: {
              path: 'parentStatement.id',
              value: this.statementId,
            },
          },
          sameProcedure: {
            condition: {
              path: 'parentStatement.procedure.id',
              value: this.procedureId,
            },
          },
        },
      })

      if (response?.meta?.pagination) {
        this.setLocalStorage(response.meta.pagination)
        this.updatePagination(response.meta.pagination)
      }

      this.isLoading = false

      await this.$nextTick()
      this.handleSegmentScroll(shouldRemoveParam)
    },

    goToSplitStatementView () {
      globalThis.location.href = Routing.generate('dplan_drafts_list_edit', { statementId: this.statementId, procedureId: this.procedureId })
    },

    handleSegmentScroll (shouldRemoveParam) {
      const queryParams = new URLSearchParams(globalThis.location.search)
      const segmentId = queryParams.get('segment')

      if (!segmentId) {
        return
      }

      scrollTo('#segment_' + segmentId, { offset: -110 })

      const segmentComponent = this.$refs.segment.find(el => el.segment.id === segmentId)

      if (segmentComponent) {
        segmentComponent.isCollapsed = false
      }

      if (shouldRemoveParam) {
        this.segmentNavigation.removeSegmentParameter()
      }
    },

    toggleAll () {
      this.isAllCollapsed = this.isAllCollapsed === false

      this.$refs.segment.forEach(segment => {
        if (segment) {
          segment.isCollapsed = this.isAllCollapsed
        }
      })
    },

    handlePageChange (page) {
      this.fetchSegments(page)
    },

    handleSizeChange (newSize) {
      if (newSize <= 0) {
        // Prevent division by zero or negative page size
        return
      }

      // Compute new page with current page for changed number of items per page
      const page = Math.floor((this.pagination?.perPage * (this.pagination?.currentPage - 1) / newSize) + 1)

      this.pagination.perPage = newSize
      this.fetchSegments(page)
    },
  },

  created () {
    this.segmentNavigation = handleSegmentNavigation({
      statementId: this.statementId,
      storageKey: this.storageKeyPagination,
      currentPerPage: this.pagination?.perPage,
      defaultPagination: this.defaultPagination,
    })
  },

  mounted () {
    /**
     * Check if the user navigated here from a specific segment in the segments list; if so, navigate to the page on which
     * that segment is found (i.e., override pagination)
     */
    const paginationOverride = this.segmentNavigation.initializeSegmentPagination(() => this.initPagination())

    if (paginationOverride) {
      this.pagination = paginationOverride
    }

    /**
     * Fetch segments for current page from pagination (either based on the segment the user navigated from or on localStorage),
     * default to 1st page
     */
    this.fetchSegments(this.pagination?.currentPage || 1)
  },
}
</script>
