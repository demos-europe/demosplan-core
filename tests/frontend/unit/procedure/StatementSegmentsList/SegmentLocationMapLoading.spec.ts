/**
 * (c) 2010-present DEMOS plan GmbH.
 *
 * This file is part of the package demosplan,
 * for more information see the license file.
 *
 * All rights reserved
 */

import { describe, expect, it, vi } from 'vitest'
import SegmentLocationMap from '@DpJs/components/procedure/StatementSegmentsList/SegmentLocationMap.vue'
import StatementSegmentsList from '@DpJs/components/procedure/StatementSegmentsList/StatementSegmentsList.vue'

// OpenLayers needs a real DOM
vi.mock('@DpJs/components/map/map/DpOlMap.vue', () => ({ default: {} }))
vi.mock('@DpJs/components/map/map/DpOlMapDrawFeature.vue', () => ({ default: {} }))
vi.mock('@DpJs/components/map/map/DpOlMapEditFeature.vue', () => ({ default: {} }))
vi.mock('ol/extent', () => ({ extend: vi.fn() }))

type Methods = Record<string, (...args: unknown[]) => unknown>

const mapMethods = (SegmentLocationMap as unknown as { methods: Methods }).methods
const listMethods = (StatementSegmentsList as unknown as { methods: Methods }).methods

const createMapContext = (showTab: string) => {
  const context = {
    $nextTick: (callback: () => void) => callback(),
    clearTools: vi.fn(),
    featuresObject: { features: [{}] },
    initMap: vi.fn(),
    isMapReady: false,
    setCenterAndExtent: vi.fn(),
    setInitDrawings: vi.fn(),
    slidebar: { showTab },
  }

  context.initMap.mockImplementation(() => mapMethods.initMap.call(context))

  return context
}

describe('SegmentLocationMap', () => {
  it('shows the drawings only after the map has loaded its options', () => {
    const context = createMapContext('map')

    context.initMap()

    expect(context.setInitDrawings).not.toHaveBeenCalled()

    mapMethods.handleMapReady.call(context)

    expect(context.setInitDrawings).toHaveBeenCalledOnce()
    expect(context.setCenterAndExtent).toHaveBeenCalledOnce()
  })

  it('does nothing if the slidebar was closed in the meantime', () => {
    const context = createMapContext('')

    mapMethods.handleMapReady.call(context)

    expect(context.isMapReady).toBe(true)
    expect(context.setInitDrawings).not.toHaveBeenCalled()
  })

  it('can be reset before the map is there', () => {
    const context = createMapContext('map')

    mapMethods.resetCurrentMap.call(context)

    expect(context.clearTools).not.toHaveBeenCalled()
  })
})

describe('StatementSegmentsList map data', () => {
  const createListContext = () => ({
    fetchLayers: vi.fn(() => Promise.resolve({
      data: {
        data: [
          { attributes: { name: 'visible', isEnabled: true, hasDefaultVisibility: true } },
          { attributes: { name: 'hidden', isEnabled: true, hasDefaultVisibility: false } },
        ],
      },
    })),
    fetchProcedureMapSettings: vi.fn((): Promise<unknown> => Promise.resolve({ attributes: { boundingBox: [1, 2, 3, 4] } })),
    isMapDataLoaded: false,
    isMapDataRequested: false,
    procedure: { id: 'procedure-id' },
    procedureMapSettings: {} as Record<string, unknown>,
  })

  it('is requested once, however often the map is opened', async () => {
    const context = createListContext()

    await Promise.all([listMethods.loadMapData.call(context), listMethods.loadMapData.call(context)])

    expect(context.fetchLayers).toHaveBeenCalledOnce()
    expect(context.fetchProcedureMapSettings).toHaveBeenCalledOnce()
    expect(context.isMapDataLoaded).toBe(true)
    expect(context.procedureMapSettings).toMatchObject({ boundingBox: [1, 2, 3, 4], layers: [{ name: 'visible' }] })
  })

  it('is requested again after an error', async () => {
    vi.spyOn(console, 'error').mockImplementation(() => {})
    const context = createListContext()

    context.fetchProcedureMapSettings.mockRejectedValueOnce(new Error('failed'))
    await listMethods.loadMapData.call(context)

    expect(context.isMapDataLoaded).toBe(false)

    await listMethods.loadMapData.call(context)

    expect(context.isMapDataLoaded).toBe(true)
  })
})
