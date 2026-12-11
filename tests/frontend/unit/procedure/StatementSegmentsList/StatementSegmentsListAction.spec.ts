/**
 * (c) 2010-present DEMOS plan GmbH.
 *
 * This file is part of the package demosplan,
 * for more information see the license file.
 *
 * All rights reserved
 */

import { afterEach, describe, expect, it, vi } from 'vitest'
import StatementSegmentsList from '@DpJs/components/procedure/StatementSegmentsList/StatementSegmentsList.vue'

vi.mock('@DpJs/components/procedure/StatementSegmentsList/SegmentLocationMap.vue', () => ({ default: {} }))

type Methods = {
  isAllowedAction: (action: string | null) => boolean
}

const { isAllowedAction } = (StatementSegmentsList as unknown as { methods: Methods }).methods

const grantPermissions = (granted: string[]) => {
  globalThis.hasPermission = vi.fn((permission: string) => granted.includes(permission))
}

describe('StatementSegmentsList action from link', () => {
  const originalHasPermission = globalThis.hasPermission

  afterEach(() => {
    globalThis.hasPermission = originalHasPermission
  })

  it('allows the recommendation view with the permission to edit recommendations', () => {
    grantPermissions(['feature_segment_recommendation_edit'])

    expect(isAllowedAction('recommendation')).toBe(true)
    expect(isAllowedAction('details')).toBe(true)
  })

  it('refuses the recommendation view without the permission to edit recommendations', () => {
    grantPermissions([])

    expect(isAllowedAction('recommendation')).toBe(false)
    expect(isAllowedAction('details')).toBe(true)
  })

  it('refuses unknown or missing actions', () => {
    grantPermissions(['feature_segment_recommendation_edit'])

    expect(isAllowedAction('anything')).toBe(false)
    expect(isAllowedAction(null)).toBe(false)
  })
})
