/**
 * (c) 2010-present DEMOS E-Partizipation GmbH.
 *
 * This file is part of the package demosplan,
 * for more information see the license file.
 *
 * All rights reserved
 */
import { MockInstance, vi } from 'vitest'
import { dpApi } from '@demos-europe/demosplan-ui'
import SegmentsBulkEdit from '@DpJs/components/procedure/SegmentsBulkEdit/SegmentsBulkEdit.vue'

type Method = (this: object, ...args: never[]) => unknown

interface Segment {
  attributes: { externId: string, recommendation: string, text: string }
  id: string
  relationships: Record<string, unknown>
}

interface IncludedResource {
  attributes: { firstname: string, lastname: string }
  id: string
  type: string
}

interface SegmentOptions {
  assigneeId: string | null
  id: string
  recommendation: string
}

interface TableRow {
  assigneeName: string
  id: string
}

interface RecommendationAction {
  isTextAttached: boolean
  text: string
}

interface Context {
  actions: { addRecommendations: RecommendationAction }
  getAssigneeNames: Method
  getRecommendationEdit: Method
  hasSegmentsWithoutRecommendationError: boolean
  isLoadingSegmentsWithoutRecommendation: boolean
  isLockingPlaceSelected: boolean
  pagination: { currentPage: number }
  procedureId: string
  requestId: number
  segments: string[]
  segmentsWithoutRecommendation: TableRow[]
  toTableRow: Method
}

interface GetParams {
  filter: { idIsOneOf: { condition: { value: string[] } } }
}

// The library types do not know the `get` function that dpApi has at runtime
interface DpApiWithGet {
  get: (url: string, params: GetParams) => Promise<unknown>
}

// The component is written in the Options API, so its methods are called with a plain object as `this`
const { methods } = SegmentsBulkEdit as unknown as { methods: Record<string, Method> }

const createSegment = (overrides: Partial<SegmentOptions> = {}): Segment => {
  const { assigneeId, id, recommendation } = { assigneeId: null, id: 's1', recommendation: '', ...overrides }

  return {
    id,
    attributes: { externId: `M-${id}`, recommendation, text: `Text ${id}` },
    relationships: {
      ...(assigneeId ? { assignee: { data: { id: assigneeId, type: 'AssignableUser' } } } : {}),
      parentStatement: { data: { id: `statement-${id}`, type: 'Statement' } },
    },
  }
}

const createResponse = (segments: Segment[], included: IncludedResource[] = []) => ({ data: { data: segments, included } })

const createDeferred = <T>() => {
  let resolve!: (value: T) => void
  const promise = new Promise<T>(resolvePromise => {
    resolve = resolvePromise
  })

  return { promise, resolve }
}

describe('SegmentsBulkEdit.getRecommendationEdit', () => {
  const getEdit = (text: string, isTextAttached: boolean) => methods.getRecommendationEdit.call({
    actions: { addRecommendations: { isTextAttached, text } },
  })

  it('fills the recommendations when attaching or replacing with a text', () => {
    expect(getEdit('<p>Text</p>', true)).toBe('fills')
    expect(getEdit('<p>Text</p>', false)).toBe('fills')
  })

  it('keeps the recommendations when attaching an empty text', () => {
    expect(getEdit('', true)).toBe('keeps')
    expect(getEdit('<p></p>', true)).toBe('keeps')
  })

  it('empties the recommendations when replacing them with an empty text', () => {
    expect(getEdit('', false)).toBe('empties')
    expect(getEdit('<p></p>', false)).toBe('empties')
  })
})

describe('SegmentsBulkEdit.loadSegmentsWithoutRecommendation', () => {
  let getSpy: MockInstance<DpApiWithGet['get']>

  const createContext = (overrides: Partial<Context> = {}): Context => ({
    actions: { addRecommendations: { isTextAttached: true, text: '' } },
    getAssigneeNames: methods.getAssigneeNames,
    getRecommendationEdit: methods.getRecommendationEdit,
    hasSegmentsWithoutRecommendationError: false,
    isLoadingSegmentsWithoutRecommendation: false,
    isLockingPlaceSelected: true,
    pagination: { currentPage: 3 },
    procedureId: 'procedure-id',
    requestId: 0,
    segments: ['s1', 's2'],
    segmentsWithoutRecommendation: [],
    toTableRow: methods.toTableRow,
    ...overrides,
  })

  const load = (context: Context) => methods.loadSegmentsWithoutRecommendation.call(context) as Promise<void>

  const getRequestedIds = (callIndex: number) => getSpy.mock.calls[callIndex][1].filter.idIsOneOf.condition.value

  beforeEach(() => {
    getSpy = vi.spyOn(dpApi as unknown as DpApiWithGet, 'get')
    Object.assign(globalThis, {
      Routing: {
        generate: vi.fn((route: string, params: { statementId: string, segment: string }) => `${route}/${params.statementId}/${params.segment}`),
        getBaseUrl: () => '',
      },
      dplan: { notify: { notify: vi.fn() } },
    })
  })

  afterEach(() => {
    vi.restoreAllMocks()
  })

  it('loads nothing when the chosen place is not locked', async () => {
    const context = createContext({ isLockingPlaceSelected: false })

    await load(context)

    expect(getSpy).not.toHaveBeenCalled()
    expect(context.segmentsWithoutRecommendation).toEqual([])
    expect(context.isLoadingSegmentsWithoutRecommendation).toBe(false)
  })

  it('lists only segments with an empty recommendation, including empty editor content', async () => {
    getSpy.mockResolvedValue(createResponse([
      createSegment({ id: 's1' }),
      createSegment({ id: 's2', recommendation: '<p></p>' }),
      createSegment({ id: 's3', recommendation: '<p>Antwort</p>' }),
    ]))
    const context = createContext({ segments: ['s1', 's2', 's3'] })

    await load(context)

    expect(context.segmentsWithoutRecommendation.map(row => row.id)).toEqual(['s1', 's2'])
    expect(context.pagination.currentPage).toBe(1)
    expect(context.isLoadingSegmentsWithoutRecommendation).toBe(false)
  })

  it('combines the results of several chunks of ids', async () => {
    const ids = Array.from({ length: 201 }, (_unused, index) => `s${index}`)

    const respondWithChunk = (url: string, { filter }: GetParams) => Promise.resolve(createResponse(
      filter.idIsOneOf.condition.value.map((id, index) => createSegment({ id, recommendation: index % 2 === 0 ? '' : '<p>Antwort</p>' })),
    ))

    getSpy.mockImplementation(respondWithChunk)
    const context = createContext({ segments: ids })

    await load(context)

    expect(getSpy).toHaveBeenCalledTimes(2)
    expect(getRequestedIds(0)).toHaveLength(200)
    expect(getRequestedIds(1)).toEqual(['s200'])
    // Chunk 1 has 100 empty segments (even positions), chunk 2 has its single one at position 0
    expect(context.segmentsWithoutRecommendation).toHaveLength(101)
  })

  it('does not warn when the same bulk edit fills every recommendation', async () => {
    const context = createContext({ actions: { addRecommendations: { isTextAttached: false, text: '<p>Neu</p>' } } })

    await load(context)

    expect(getSpy).not.toHaveBeenCalled()
    expect(context.segmentsWithoutRecommendation).toEqual([])
    expect(context.isLoadingSegmentsWithoutRecommendation).toBe(false)
  })

  it('lists every segment when the same bulk edit replaces the recommendations with an empty text', async () => {
    getSpy.mockResolvedValue(createResponse([
      createSegment({ id: 's1', recommendation: '<p>Antwort</p>' }),
      createSegment({ id: 's2', recommendation: '<p>Antwort</p>' }),
    ]))
    const context = createContext({ actions: { addRecommendations: { isTextAttached: false, text: '' } } })

    await load(context)

    expect(context.segmentsWithoutRecommendation.map(row => row.id)).toEqual(['s1', 's2'])
  })

  it('resolves the assignee name from the included resources', async () => {
    getSpy.mockResolvedValue(createResponse(
      [createSegment({ id: 's1', assigneeId: 'user-1' }), createSegment({ id: 's2' })],
      [{ id: 'user-1', type: 'AssignableUser', attributes: { firstname: 'Motoko', lastname: 'Kusanagi' } }],
    ))
    const context = createContext()

    await load(context)

    expect(context.segmentsWithoutRecommendation.map(row => row.assigneeName)).toEqual(['Motoko Kusanagi', '—'])
  })

  it('ignores the response of an older request after a newer one was started', async () => {
    const older = createDeferred<ReturnType<typeof createResponse>>()
    const newer = createDeferred<ReturnType<typeof createResponse>>()

    getSpy.mockReturnValueOnce(older.promise).mockReturnValueOnce(newer.promise)
    const context = createContext()

    const olderLoad = load(context)
    const newerLoad = load(context)

    newer.resolve(createResponse([createSegment({ id: 'new' })]))
    await newerLoad
    older.resolve(createResponse([createSegment({ id: 'old' })]))
    await olderLoad

    expect(context.segmentsWithoutRecommendation.map(row => row.id)).toEqual(['new'])
    expect(context.isLoadingSegmentsWithoutRecommendation).toBe(false)
  })
})
