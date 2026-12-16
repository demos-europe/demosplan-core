/**
 * (c) 2010-present DEMOS plan GmbH.
 *
 * This file is part of the package demosplan,
 * for more information see the license file.
 *
 * All rights reserved
 */

import { afterEach, describe, expect, it, vi } from 'vitest'
import SegmentsRecommendations from '@DpJs/components/procedure/StatementSegmentsList/SegmentsRecommendations.vue'

type Component = {
  computed: { canSplit: () => boolean }
  methods: { claimAndRedirect: () => void }
}

const { computed, methods } = SegmentsRecommendations as unknown as Component

const grantPermissions = (granted: string[]) => {
  globalThis.hasPermission = vi.fn((permission: string) => granted.includes(permission))
}

describe('SegmentsRecommendations split action', () => {
  const originalHasPermission = globalThis.hasPermission

  afterEach(() => {
    globalThis.hasPermission = originalHasPermission
  })

  it('may split with the permission to start the segmentation', () => {
    grantPermissions(['feature_segmentation_start'])

    expect(computed.canSplit()).toBe(true)
  })

  it('may not split with only the role hint', () => {
    grantPermissions(['feature_segmentation_role_hint'])

    expect(computed.canSplit()).toBe(false)
  })

  it('does not claim the statement when the user may not split', () => {
    grantPermissions(['feature_segmentation_role_hint'])
    const claimStatement = vi.fn()
    const goToSplitStatementView = vi.fn()
    const context = { canSplit: false, claimStatement, goToSplitStatementView }

    methods.claimAndRedirect.call(context)

    expect(claimStatement).not.toHaveBeenCalled()
    expect(goToSplitStatementView).not.toHaveBeenCalled()
  })

  it('goes to the split view for a statement already assigned to the user', () => {
    grantPermissions(['feature_segmentation_start'])
    const goToSplitStatementView = vi.fn()
    const context = {
      canSplit: true,
      currentUser: { id: 'user-1' },
      goToSplitStatementView,
      statement: {
        hasRelationship: () => true,
        relationships: { assignee: { data: { id: 'user-1' } } },
      },
    }

    methods.claimAndRedirect.call(context)

    expect(goToSplitStatementView).toHaveBeenCalledOnce()
  })
})
