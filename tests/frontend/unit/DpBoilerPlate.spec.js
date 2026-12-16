/**
 * (c) 2010-present DEMOS plan GmbH.
 *
 * This file is part of the package demosplan,
 * for more information see the license file.
 *
 * All rights reserved
 */

import DpBoilerPlate from '@DpJs/components/statement/DpBoilerPlate.vue'
import shallowMountWithGlobalMocks from '@DpJs/VueConfigLocal'
import { vi } from 'vitest'

describe('DpBoilerPlate', () => {
  const boilerPlates = [
    {
      id: 'verified-boilerplate',
      title: 'Verified boilerplate',
      text: '<p>Some text</p>',
      verified: true,
    },
    {
      id: 'unverified-boilerplate',
      title: 'Unverified boilerplate',
      text: '<p>Other text</p>',
      verified: false,
    },
  ]

  const mountComponent = () => {
    return shallowMountWithGlobalMocks(DpBoilerPlate, {
      props: {
        boilerPlates,
      },
    })
  }

  describe('showVerifiedBadge', () => {
    it('returns true for a verified boilerplate when the permission is granted', () => {
      const wrapper = mountComponent()

      expect(wrapper.vm.showVerifiedBadge(boilerPlates[0])).toBe(true)
    })

    it('returns false for an unverified boilerplate', () => {
      const wrapper = mountComponent()

      expect(wrapper.vm.showVerifiedBadge(boilerPlates[1])).toBe(false)
    })

    it('returns false if the verified attribute is missing', () => {
      const wrapper = mountComponent()

      expect(wrapper.vm.showVerifiedBadge({ id: 'no-flag', title: 'No flag' })).toBe(false)
    })

    it('returns false for a verified boilerplate when the permission is missing', () => {
      const originalHasPermission = globalThis.hasPermission

      globalThis.hasPermission = vi.fn(() => false)

      try {
        const wrapper = mountComponent()

        expect(wrapper.vm.showVerifiedBadge(boilerPlates[0])).toBe(false)
        expect(globalThis.hasPermission).toHaveBeenCalledWith('feature_boilerplate_verified_marker')
      } finally {
        globalThis.hasPermission = originalHasPermission
      }
    })
  })

  describe('addToTextArea', () => {
    it('sets the preview value and emits the boilerplate text', () => {
      const wrapper = mountComponent()

      wrapper.vm.addToTextArea(boilerPlates[0])

      expect(wrapper.vm.previewValue).toBe('<p>Some text</p>')
      expect(wrapper.emitted('boilerplateText:added')).toEqual([['<p>Some text</p>', 'verified-boilerplate']])
    })
  })

  describe('resetBoilerPlateMultiSelect', () => {
    it('clears the selection and the preview', () => {
      const wrapper = mountComponent()

      wrapper.vm.addToTextArea(boilerPlates[0])
      wrapper.vm.resetBoilerPlateMultiSelect()

      expect(wrapper.vm.selectedBoilerPlate).toBe('')
      expect(wrapper.vm.previewValue).toBe('')
    })

    it('expands all groups and clears the search term', () => {
      const wrapper = mountComponent()

      wrapper.vm.toggleGroup('group-1')
      wrapper.vm.searchTerm = 'text'
      wrapper.vm.resetBoilerPlateMultiSelect()

      expect(wrapper.vm.collapsedGroupIds).toEqual([])
      expect(wrapper.vm.searchTerm).toBe('')
    })
  })

  describe('groups', () => {
    const groupedOptions = [
      { id: 'group-1', title: 'Group', isGroupRow: true, groupId: 'group-1' },
      { id: 'child-1', title: 'Child one', isGroupChild: true, groupId: 'group-1' },
      { id: 'child-2', title: 'Child two', isGroupChild: true, groupId: 'group-1', searchText: 'Searchable' },
      { id: 'ungrouped', title: 'Ungrouped' },
    ]

    const mountGrouped = () => {
      return shallowMountWithGlobalMocks(DpBoilerPlate, {
        props: {
          boilerPlates: groupedOptions,
        },
      })
    }

    const getIds = wrapper => wrapper.vm.filteredBoilerPlates.map(option => option.id)

    it('shows all options if no group is collapsed', () => {
      expect(getIds(mountGrouped())).toEqual(['group-1', 'child-1', 'child-2', 'ungrouped'])
    })

    it('toggles a group between collapsed and expanded', () => {
      const wrapper = mountGrouped()

      wrapper.vm.toggleGroup('group-1')
      expect(wrapper.vm.isGroupCollapsed('group-1')).toBe(true)

      wrapper.vm.toggleGroup('group-1')
      expect(wrapper.vm.isGroupCollapsed('group-1')).toBe(false)
    })

    it('hides the boilerplates of a collapsed group but keeps the group row', () => {
      const wrapper = mountGrouped()

      wrapper.vm.toggleGroup('group-1')

      expect(getIds(wrapper)).toEqual(['group-1', 'ungrouped'])
    })

    it('shows matches of a collapsed group while searching', () => {
      const wrapper = mountGrouped()

      wrapper.vm.toggleGroup('group-1')
      wrapper.vm.searchTerm = 'child one'

      expect(getIds(wrapper)).toEqual(['child-1'])
    })

    // Mimics the markup of the multiselect: the search input points to the option of its keyboard pointer
    const renderMultiselect = (wrapper, { activeOptionId, isOpen = true }) => {
      const activeAttribute = activeOptionId ? `aria-activedescendant="${activeOptionId}"` : ''

      // The key handler sits on the container around the multiselect
      wrapper.element.querySelector('.flex-shrink-0').insertAdjacentHTML('beforeend', `
        <div class="${isOpen ? 'multiselect multiselect--active' : 'multiselect'}">
          <input id="boilerplateSelect" class="multiselect__input" ${activeAttribute}>
          <ul>
            <li id="boilerplateSelect-0"><span data-group-id="group-1"></span></li>
            <li id="boilerplateSelect-1"><span></span></li>
          </ul>
        </div>
      `)
    }

    const pressEnter = wrapper => {
      const event = new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true })

      wrapper.element.querySelector('.multiselect__input').dispatchEvent(event)

      return event
    }

    it('toggles the group of the keyboard pointer on enter', () => {
      const wrapper = mountGrouped()

      renderMultiselect(wrapper, { activeOptionId: 'boilerplateSelect-0' })
      const inputListener = vi.fn()

      wrapper.element.querySelector('.multiselect__input').addEventListener('keydown', inputListener)
      const event = pressEnter(wrapper)

      expect(wrapper.vm.isGroupCollapsed('group-1')).toBe(true)
      expect(event.defaultPrevented).toBe(true)
      // The search input must not see the event, it would reset its pointer
      expect(inputListener).not.toHaveBeenCalled()
    })

    it('uses the first option as long as the pointer did not move', () => {
      const wrapper = mountGrouped()

      renderMultiselect(wrapper, {})
      pressEnter(wrapper)

      expect(wrapper.vm.isGroupCollapsed('group-1')).toBe(true)
    })

    it('does nothing on enter if the pointer is not on a group row', () => {
      const wrapper = mountGrouped()

      renderMultiselect(wrapper, { activeOptionId: 'boilerplateSelect-1' })
      const event = pressEnter(wrapper)

      expect(wrapper.vm.isGroupCollapsed('group-1')).toBe(false)
      expect(event.defaultPrevented).toBe(false)
    })

    it('does nothing on enter if the list is closed', () => {
      const wrapper = mountGrouped()

      renderMultiselect(wrapper, { activeOptionId: 'boilerplateSelect-0', isOpen: false })
      pressEnter(wrapper)

      expect(wrapper.vm.isGroupCollapsed('group-1')).toBe(false)
    })

    it('searches in searchText if given, otherwise in the title', () => {
      const wrapper = mountGrouped()

      wrapper.vm.searchTerm = 'searchable'
      expect(getIds(wrapper)).toEqual(['child-2'])

      wrapper.vm.searchTerm = 'child two'
      expect(getIds(wrapper)).toEqual([])
    })
  })
})
