/**
 * (c) 2010-present DEMOS E-Partizipation GmbH.
 *
 * This file is part of the package demosplan,
 * for more information see the license file.
 *
 * All rights reserved
 */
import DpBoilerPlate from '@DpJs/components/statement/DpBoilerPlate.vue'
import DpBoilerPlateModal from '@DpJs/components/statement/DpBoilerPlateModal.vue'
import shallowMountWithGlobalMocks from '@DpJs/VueConfigLocal'

describe('DpBoilerPlate', () => {
  it('emits the boilerplate text and id when a boilerplate is selected', () => {
    const wrapper = shallowMountWithGlobalMocks(DpBoilerPlate, {
      props: {
        boilerPlates: [],
      },
    })

    wrapper.vm.addToTextArea({ id: 'boilerplate-id', text: '<p>Some text</p>', title: 'Some title' })

    expect(wrapper.emitted('boilerplateText:added')).toEqual([['<p>Some text</p>', 'boilerplate-id']])
  })
})

describe('DpBoilerPlateModal', () => {
  const createContext = () => ({
    boilerplateIdToBeAdded: '',
    textToBeAdded: '',
    $emit: vi.fn(),
    resetAndClose: vi.fn(),
  })

  it('stores text and id of the selected boilerplate', () => {
    const context = createContext()

    DpBoilerPlateModal.methods.addBoilerplateText.call(context, '<p>Some text</p>', 'boilerplate-id')

    expect(context.textToBeAdded).toBe('<p>Some text</p>')
    expect(context.boilerplateIdToBeAdded).toBe('boilerplate-id')
  })

  it('falls back to an empty id when none is given', () => {
    const context = createContext()

    DpBoilerPlateModal.methods.addBoilerplateText.call(context, '<p>Some text</p>', undefined)

    expect(context.boilerplateIdToBeAdded).toBe('')
  })

  it('emits insert with text and id on insert', () => {
    const context = createContext()

    context.textToBeAdded = '<p>Some text</p>'
    context.boilerplateIdToBeAdded = 'boilerplate-id'

    DpBoilerPlateModal.methods.insertBoilerPlate.call(context)

    expect(context.$emit).toHaveBeenCalledWith('insert', '<p>Some text</p>', 'boilerplate-id')
    expect(context.resetAndClose).toHaveBeenCalled()
  })

  describe('displayedBoilerplates', () => {
    const noise = { id: 'noise', title: 'Noise', category: 'Erwiderung' }
    const lawn = { id: 'lawn', title: 'Lawn', category: 'Erwiderung' }
    const emailOnly = { id: 'email', title: 'Email only', category: 'E-Mail' }

    const tag = (id, title = id) => ({ id, attributes: { title } })

    // A context with the real computed properties and methods, so the composition is tested as a whole
    const createModalContext = ({ entries, segmentTags = [], tagBoilerplateIds = {}, tagBoilerplateIdsLoaded = true, boilerPlateType = '' }) => {
      const context = {
        boilerPlateType,
        getBoilerplateEntries: entries,
        segmentTags,
        tagBoilerplateIds,
        tagBoilerplateIdsLoaded,
      }

      Object.entries(DpBoilerPlateModal.methods).forEach(([name, method]) => {
        context[name] = method.bind(context)
      })
      Object.entries(DpBoilerPlateModal.computed).forEach(([name, getter]) => {
        // Store-mapped computeds are given as plain data above
        if (typeof getter === 'function' && !(name in context)) {
          Object.defineProperty(context, name, { get: getter.bind(context) })
        }
      })

      return context
    }

    const getSections = context => context.displayedBoilerplates
    const getTitles = boilerplates => boilerplates.map(bp => bp.title)

    it('lists a boilerplate once if several tags are linked to it', () => {
      const context = createModalContext({
        entries: [noise],
        segmentTags: [tag('tag-1'), tag('tag-2')],
        tagBoilerplateIds: { 'tag-1': 'noise', 'tag-2': 'noise' },
      })

      expect(getSections(context)[0].boilerplates.map(bp => bp.id)).toEqual(['noise'])
    })

    it('excludes matching boilerplates from the more section', () => {
      const context = createModalContext({
        entries: [noise, lawn],
        segmentTags: [tag('tag-1')],
        tagBoilerplateIds: { 'tag-1': 'noise' },
      })
      const [matching, more] = getSections(context)

      expect(matching.groupName).toBe('boilerplates.matching')
      expect(getTitles(matching.boilerplates)).toEqual(['Noise'])
      expect(more.groupName).toBe('boilerplates.more')
      expect(getTitles(more.boilerplates)).toEqual(['Lawn'])
    })

    it('filters matching and more boilerplates by category', () => {
      const context = createModalContext({
        boilerPlateType: 'Erwiderung',
        entries: [noise, emailOnly],
        segmentTags: [tag('tag-1'), tag('tag-2')],
        tagBoilerplateIds: { 'tag-1': 'email', 'tag-2': 'noise' },
      })
      const [matching, ...rest] = getSections(context)

      expect(getTitles(matching.boilerplates)).toEqual(['Noise'])
      expect(rest).toEqual([])
    })

    it('shows a hint if no tag of the segment is linked to a boilerplate', () => {
      const context = createModalContext({
        entries: [noise],
        segmentTags: [tag('tag-1', 'Baulärm')],
      })
      const [matching, more] = getSections(context)

      expect(matching.boilerplates).toHaveLength(1)
      expect(matching.boilerplates[0]).toMatchObject({ isHint: true, $isDisabled: true })
      expect(Translator.trans).toHaveBeenCalledWith('boilerplates.matching.none.single', { tag: 'Baulärm' })
      expect(getTitles(more.boilerplates)).toEqual(['Noise'])
    })

    it('returns one flat list without headings if the segment has no tags', () => {
      const context = createModalContext({
        entries: [noise, lawn],
        tagBoilerplateIds: { 'tag-1': 'noise' },
      })
      const options = getSections(context)

      expect(options.some(option => 'groupName' in option)).toBe(false)
      expect(getTitles(options)).toEqual(['Noise', 'Lawn'])
    })
  })
})
