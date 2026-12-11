/**
 * (c) 2010-present DEMOS plan GmbH.
 *
 * This file is part of the package demosplan,
 * for more information see the license file.
 *
 * All rights reserved
 */

import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import ListStatements from '@DpJs/components/statement/listStatements/ListStatements.vue'

type Methods = {
  isSplitDisabled: (segmentsCount: number | string) => boolean
  isStatementSegmented: (segmentsCount: number | string) => boolean
  splitMissingRoleHint: (segmentsCount: number | string) => string
}

const methods = (ListStatements as unknown as { methods: Methods }).methods
const context = {
  isStatementSegmented: methods.isStatementSegmented,
}

const grantPermissions = (granted: string[]) => {
  globalThis.hasPermission = vi.fn((permission: string) => granted.includes(permission))
}

describe('ListStatements split action', () => {
  const originalHasPermission = globalThis.hasPermission

  beforeEach(() => {
    globalThis.Translator = { trans: vi.fn((key: string) => key) }
  })

  afterEach(() => {
    globalThis.hasPermission = originalHasPermission
  })

  it('is enabled for unsegmented statements when the user may split', () => {
    grantPermissions(['feature_segmentation_start'])

    expect(methods.isSplitDisabled.call(context, 0)).toBe(false)
    expect(methods.isSplitDisabled.call(context, '-')).toBe(false)
    expect(methods.splitMissingRoleHint.call(context, 0)).toBe('')
  })

  it('is disabled with a role hint when the user may not split', () => {
    grantPermissions(['feature_segmentation_role_hint'])

    expect(methods.isSplitDisabled.call(context, 0)).toBe(true)
    expect(methods.splitMissingRoleHint.call(context, 0)).toBe('statement.split.missing_role')
  })

  it('is disabled without a role hint for already segmented statements', () => {
    grantPermissions(['feature_segmentation_role_hint'])

    expect(methods.isSplitDisabled.call(context, 3)).toBe(true)
    expect(methods.splitMissingRoleHint.call(context, 3)).toBe('')
  })

  it('stays disabled for segmented statements when the user may split', () => {
    grantPermissions(['feature_segmentation_start'])

    expect(methods.isSplitDisabled.call(context, 3)).toBe(true)
    expect(methods.splitMissingRoleHint.call(context, 3)).toBe('')
  })
})
