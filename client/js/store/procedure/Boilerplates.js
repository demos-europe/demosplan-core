/**
 * (c) 2010-present DEMOS plan GmbH.
 *
 * This file is part of the package demosplan,
 * for more information see the license file.
 *
 * All rights reserved
 */

import { dpApi, sortAlphabetically } from '@demos-europe/demosplan-ui'
import { normalize, setItem } from '@DpJs/store/core/utils/storeUtils'
import { apiUrl } from '@DpJs/store/core/VuexApiRoutes'

const BoilerplatesStore = {
  namespaced: true,

  name: 'Boilerplates',

  state: {
    boilerplates: {},
    groups: [],
    getBoilerplatesRequestFired: false,
    // Tag id => boilerplate id, kept apart from the Tag store module
    tagBoilerplateIds: {},
    getTagBoilerplateIdsRequestFired: false,
    // True as soon as the tag request is finished, successful or not
    tagBoilerplateIdsLoaded: false,
  },

  mutations: {
    setBoilerplates: setItem('boilerplates'),
    setGroups: setItem('groups'),
    getBoilerplatesFired: setItem('getBoilerplatesRequestFired'),
    setTagBoilerplateIds: setItem('tagBoilerplateIds'),
    getTagBoilerplateIdsFired: setItem('getTagBoilerplateIdsRequestFired'),
    setTagBoilerplateIdsLoaded: setItem('tagBoilerplateIdsLoaded'),
  },

  actions: {
    getTagBoilerplateIds: ({ commit, state }) => {
      if (state.getTagBoilerplateIdsRequestFired) {
        return Promise.resolve(true)
      }

      commit('getTagBoilerplateIdsFired', true)

      return dpApi.get(apiUrl('Tag'), { fields: { Tag: 'boilerplateId' } })
        .then(response => {
          const map = {}

          response.data.data.forEach(tag => {
            // Tags without a boilerplate come without attributes
            if (tag.attributes?.boilerplateId) {
              map[tag.id] = tag.attributes.boilerplateId
            }
          })
          commit('setTagBoilerplateIds', map)
          commit('setTagBoilerplateIdsLoaded', true)

          return true
        })
        // Without the tags there are no matching boilerplates, the modal still works. No retry, to avoid request floods
        .catch(() => {
          commit('setTagBoilerplateIdsLoaded', true)

          return false
        })
    },

    getBoilerPlates: ({ commit }, procedureId) => {
      commit('getBoilerplatesFired', true)

      return dpApi({
        method: 'GET',
        url: Routing.generate('api_resource_list', {
          resourceType: 'Boilerplate',
          includes: ['groups'],
        }),
      }).then(response => {
        const normalized = normalize(response.data)

        if (normalized.boilerplate) {
          commit('setBoilerplates', normalized.boilerplate)
        }

        if (normalized.boilerplateGroup) {
          commit('setGroups', Object.values(normalized.boilerplateGroup))
        }

        return Promise.resolve(true)
      }).catch(e => Promise.reject(e))
    },
  },

  getters: {
    /**
     * Groups and boilerplates without a group in one list, sorted alphabetically by title.
     * Boilerplates inside a group are sorted alphabetically as well.
     */
    getBoilerplateEntries: (state) => {
      const boilerplates = Object.values(state.boilerplates)

      if (boilerplates.length === 0) {
        return []
      }

      const toOption = bp => ({
        id: bp.id,
        text: bp.attributes.text,
        title: bp.attributes.title,
        category: bp.attributes.categoriesTitle,
        verified: bp.attributes.verified,
      })
      const getGroupId = bp => bp?.relationships?.group?.data?.id
      const groupIds = new Set(state.groups.map(group => group.id))

      const groupEntries = state.groups.map(group => ({
        id: group.id,
        title: group.attributes.title,
        isGroup: true,
        boilerplates: sortAlphabetically(
          boilerplates.filter(bp => getGroupId(bp) === group.id).map(toOption),
          'title',
        ),
      }))
      const ungroupedEntries = boilerplates
        .filter(bp => !groupIds.has(getGroupId(bp)))
        .map(toOption)

      return sortAlphabetically([...groupEntries, ...ungroupedEntries], 'title')
    },

    getGroupedBoilerplates: (state) => {
      if (Object.keys(state.boilerplates).length === 0) {
        return []
      }

      const bpCpy = { ...state.boilerplates }
      const grouped = state.groups.map(group => {
        const boilerplates = Object.values(bpCpy).filter(bp => {
          if (group.id === bp?.relationships?.group?.data?.id) {
            delete bpCpy[bp.id]

            return true
          }

          return false
        })

        return {
          id: group.id,
          groupName: group.attributes.title,
          boilerplates: boilerplates.map(bp => {
            return {
              id: bp.id,
              text: bp.attributes.text,
              title: bp.attributes.title,
              category: bp.attributes.categoriesTitle,
              verified: bp.attributes.verified,
            }
          }),
        }
      })
      const noGroup = {
        id: 'withoutGroupID',
        groupName: Translator.trans('no.group'),
        boilerplates: Object.values(bpCpy).map(bp => {
          return {
            id: bp.id,
            text: bp.attributes.text,
            title: bp.attributes.title,
            category: bp.attributes.categoriesTitle,
            verified: bp.attributes.verified,
          }
        }),
      }

      return [...grouped, noGroup].sort((a, b) => (a.groupName > b.groupName) ? 1 : ((b.groupName > a.groupName) ? -1 : 0))
    },

  },
}

export default BoilerplatesStore
