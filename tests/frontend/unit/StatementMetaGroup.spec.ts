/**
 * (c) 2010-present DEMOS plan GmbH.
 *
 * This file is part of the package demosplan,
 * for more information see the license file.
 *
 * All rights reserved
 */
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, shallowMount } from '@vue/test-utils'
import StatementMetaGroup from '@DpJs/components/procedure/StatementSegmentsList/StatementMeta/StatementMetaGroup.vue'

const { mockDpApiGet, mockHasPermission } = vi.hoisted(() => ({
  mockDpApiGet: vi.fn(),
  mockHasPermission: vi.fn(),
}))

vi.mock('@demos-europe/demosplan-ui', async importOriginal => ({
  ...(await importOriginal<Record<string, unknown>>()),
  dpApi: { get: (...args: unknown[]) => mockDpApiGet(...args) },
  hasPermission: (permission: string) => mockHasPermission(permission),
}))

const groupHead = {
  id: 'head-1',
  attributes: { externId: 'G1', isCluster: true },
}

const mountComponent = () => shallowMount(StatementMetaGroup, {
  props: {
    procedureId: 'procedure-1',
    statement: groupHead,
  },
})

describe('StatementMetaGroup', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    Object.assign(globalThis.Routing, { getBaseUrl: () => '' })
    mockDpApiGet.mockResolvedValue({
      data: {
        data: {
          attributes: { groupName: 'Group 1' },
          relationships: { statements: { data: [] } },
        },
        included: [],
      },
    })
  })

  it('loads and shows the group of a group head when the user may use statement groups', async () => {
    mockHasPermission.mockImplementation((permission: string) => permission === 'feature_statement_cluster')

    const wrapper = mountComponent()

    await flushPromises()

    expect(mockDpApiGet).toHaveBeenCalledWith('/api/3.0/StatementGroup/head-1', { include: 'statements' })
    expect(wrapper.find('#groupName').exists()).toBe(true)
  })

  it('neither loads nor shows the group without the statement group permission', async () => {
    mockHasPermission.mockReturnValue(false)

    const wrapper = mountComponent()

    await flushPromises()

    expect(mockDpApiGet).not.toHaveBeenCalled()
    expect(wrapper.find('#groupName').exists()).toBe(false)
  })
})
