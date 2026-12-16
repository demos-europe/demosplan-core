/**
 * (c) 2010-present DEMOS plan GmbH.
 *
 * This file is part of the package demosplan,
 * for more information see the license file.
 *
 * All rights reserved
 */

import BoilerplatesStore from '@DpJs/store/procedure/Boilerplates'
import { dpApi } from '@demos-europe/demosplan-ui'
import { vi } from 'vitest'

vi.mock('@demos-europe/demosplan-ui', async (importOriginal) => ({
  ...await importOriginal(),
  dpApi: { get: vi.fn() },
}))

describe('Boilerplates store', () => {
  beforeAll(() => {
    globalThis.Translator = {
      trans: vi.fn(key => key),
    }
    globalThis.Routing = {
      getBaseUrl: vi.fn(() => ''),
    }
  })

  const buildBoilerplate = (id, { verified, groupId = null }) => {
    return {
      id,
      attributes: {
        title: `Title ${id}`,
        text: `Text ${id}`,
        categoriesTitle: [],
        verified,
      },
      relationships: groupId ?
        { group: { data: { id: groupId } } } :
        {},
    }
  }

  describe('getGroupedBoilerplates', () => {
    it('returns an empty list if no boilerplates are present', () => {
      const state = { boilerplates: {}, groups: [] }

      expect(BoilerplatesStore.getters.getGroupedBoilerplates(state)).toEqual([])
    })

    it('maps the verified attribute for grouped and ungrouped boilerplates', () => {
      const state = {
        boilerplates: {
          bp1: buildBoilerplate('bp1', { verified: true, groupId: 'group1' }),
          bp2: buildBoilerplate('bp2', { verified: false, groupId: 'group1' }),
          bp3: buildBoilerplate('bp3', { verified: true }),
        },
        groups: [
          { id: 'group1', attributes: { title: 'Group 1' } },
        ],
      }

      const grouped = BoilerplatesStore.getters.getGroupedBoilerplates(state)

      const group = grouped.find(g => g.id === 'group1')

      expect(group.boilerplates).toEqual([
        expect.objectContaining({ id: 'bp1', verified: true }),
        expect.objectContaining({ id: 'bp2', verified: false }),
      ])

      const noGroup = grouped.find(g => g.id === 'withoutGroupID')

      expect(noGroup.boilerplates).toEqual([
        expect.objectContaining({ id: 'bp3', verified: true }),
      ])
    })
  })

  describe('getBoilerplateEntries', () => {
    it('returns an empty list if no boilerplates are present', () => {
      const state = { boilerplates: {}, groups: [] }

      expect(BoilerplatesStore.getters.getBoilerplateEntries(state)).toEqual([])
    })

    it('sorts groups and ungrouped boilerplates together, and the boilerplates within a group', () => {
      const state = {
        boilerplates: {
          z: buildBoilerplate('z', { verified: false, groupId: 'group1' }),
          y: buildBoilerplate('y', { verified: false, groupId: 'group1' }),
          x: buildBoilerplate('x', { verified: false }),
          a: buildBoilerplate('a', { verified: false }),
        },
        groups: [
          { id: 'group1', attributes: { title: 'Title m' } },
        ],
      }

      const entries = BoilerplatesStore.getters.getBoilerplateEntries(state)

      expect(entries.map(entry => entry.id)).toEqual(['a', 'group1', 'x'])
      expect(entries[1].isGroup).toBe(true)
      expect(entries[1].boilerplates.map(bp => bp.id)).toEqual(['y', 'z'])
    })
  })

  describe('getTagBoilerplateIds', () => {
    const createContext = (requestFired = false) => ({
      commit: vi.fn(),
      state: { getTagBoilerplateIdsRequestFired: requestFired },
    })

    beforeEach(() => {
      dpApi.get.mockReset()
    })

    it('stores only tags which are linked to a boilerplate', async () => {
      const context = createContext()

      dpApi.get.mockResolvedValue({
        data: {
          data: [
            { id: 'tag1', attributes: { boilerplateId: 'bp1' } },
            { id: 'tag2' },
          ],
        },
      })

      const result = await BoilerplatesStore.actions.getTagBoilerplateIds(context)

      expect(result).toBe(true)
      expect(context.commit).toHaveBeenCalledWith('setTagBoilerplateIds', { tag1: 'bp1' })
    })

    it('does not throw but resolves to false if the request fails', async () => {
      const context = createContext()

      dpApi.get.mockRejectedValue(new Error('Forbidden'))

      await expect(BoilerplatesStore.actions.getTagBoilerplateIds(context)).resolves.toBe(false)
      expect(context.commit).not.toHaveBeenCalledWith('setTagBoilerplateIds', expect.anything())
    })

    it('does not fire the request twice', async () => {
      const context = createContext(true)

      await BoilerplatesStore.actions.getTagBoilerplateIds(context)

      expect(dpApi.get).not.toHaveBeenCalled()
    })
  })
})
