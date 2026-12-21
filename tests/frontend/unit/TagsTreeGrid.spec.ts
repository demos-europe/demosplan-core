import { defineComponent, h } from 'vue'
import { enableAutoUnmount } from '@vue/test-utils'
import shallowMountWithGlobalMocks from '@DpJs/VueConfigLocal'
import TagsTreeGrid from '@DpJs/components/tags/TagsTreeGrid.vue'

enableAutoUnmount(afterEach)

// Renders the slots TagsTreeGrid fills, so header and row output can be asserted without the real tree
const DpTreeListStub = defineComponent({
  emits: ['end'],
  setup (_, { slots }) {
    return () => h('div', [
      slots.header?.(),
      slots.branch?.({ nodeElement: { id: 'topic-1' } }),
      slots.leaf?.({ nodeElement: { id: 'tag-1' } }),
    ])
  },
})

const columnDefinitions = [
  { key: 'title', label: 'topic.or.tag' },
  { key: 'addon', width: 0, align: 'center' },
  { key: 'description', label: 'description', width: 9, align: 'center', permission: 'field_tag_description' },
  { key: 'actions', label: 'actions', width: 8, align: 'end' },
] as const

describe('TagsTreeGrid', () => {
  let wrapper
  let rowSlot

  const mountComponent = (slots = {}) => {
    rowSlot = vi.fn(() => h('div'))

    wrapper = shallowMountWithGlobalMocks(TagsTreeGrid, {
      global: {
        stubs: { DpTreeList: DpTreeListStub },
      },
      props: {
        branchIdentifier: () => false,
        columnDefinitions: columnDefinitions.map(column => ({ ...column })),
        treeData: [],
      },
      slots: { row: rowSlot, ...slots },
    })
  }

  const rowProps = (index = 0) => rowSlot.mock.calls[index][0]

  afterEach(() => {
    vi.mocked(hasPermission).mockImplementation(() => true)
  })

  it('renders a header cell with the translated label for each column', () => {
    mountComponent()

    expect(wrapper.find('[data-cy="tagsList:header:description"]').text()).toBe('description')
    expect(wrapper.find('[data-cy="tagsList:header:actions"]').text()).toBe('actions')
  })

  it('replaces the header label with the matching header slot', () => {
    mountComponent({ 'header-addon': () => h('span', { class: 'addon-header' }, 'Addon') })

    expect(wrapper.find('[data-cy="tagsList:header:addon"] .addon-header').text()).toBe('Addon')
  })

  it('omits columns whose permission is missing from header and grid', () => {
    vi.mocked(hasPermission).mockImplementation(permission => permission !== 'field_tag_description')

    mountComponent()

    expect(wrapper.find('[data-cy="tagsList:header:description"]').exists()).toBe(false)
    expect(rowProps().gridStyle.gridTemplateAreas).toBe('"title addon actions"')
  })

  it('builds the column template from spacing steps, with a flexible column for missing widths', () => {
    mountComponent()

    expect(rowProps().gridStyle.gridTemplateColumns).toBe(
      'minmax(0, 1fr) 0px var(--spacing-9, var(--dp-space-9)) var(--spacing-8, var(--dp-space-8))',
    )
  })

  it('applies the column alignment to the header and exposes it for row cells', () => {
    mountComponent()

    const descriptionColumn = rowProps().columns.find(column => column.key === 'description')

    expect(wrapper.find('[data-cy="tagsList:header:description"]').classes()).toContain('text-center')
    expect(descriptionColumn.alignClasses.cell).toBe('justify-center')
  })

  it('marks topic rows and tag rows in the row slot', () => {
    mountComponent()

    const topicRow = rowSlot.mock.calls.find(([props]) => props.nodeElement.id === 'topic-1')[0]
    const tagRow = rowSlot.mock.calls.find(([props]) => props.nodeElement.id === 'tag-1')[0]

    expect(topicRow.isTopic).toBe(true)
    expect(tagRow.isTopic).toBe(false)
  })

  it('re-emits the end event of the tree list with its arguments', () => {
    mountComponent()

    const dragEvent = { oldIndex: 0, newIndex: 2 }
    const item = { id: 'tag-1' }

    wrapper.findComponent(DpTreeListStub).vm.$emit('end', dragEvent, item, 'topic-1')

    expect(wrapper.emitted('end')).toEqual([[dragEvent, item, 'topic-1']])
  })
})
