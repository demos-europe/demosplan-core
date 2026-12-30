<license>
  (c) 2010-present DEMOS plan GmbH.

  This file is part of the package demosplan,
  for more information see the license file.

  All rights reserved
</license>

<template>
  <div>
    <h2
      class="u-mb-0_75"
      v-text="heading"
    />

    <div class="c-slidebar__content overflow-y-auto u-mr">
      <dp-ol-map
        ref="map"
        :layers="mapData.layers"
        :procedure-id="procedureId"
        map-id="segmentLocationMap"
        :map-options="{
          procedureMaxExtent: mapData.mapExtent ?? []
        }"
        :options="{
          autoSuggest: false,
          defaultAttribution: mapData.copyright,
          initialExtent: mapData.boundingBox ?? mapData.mapExtent ?? []
        }"
        @map-ready="handleMapReady"
      >
        <template v-if="hasPermission('feature_segment_polygon_set')">
          <dp-ol-map-draw-feature
            ref="drawPoint"
            v-tooltip="{
              content: Translator.trans('map.relation.set'),
              classes: 'z-ultimate'
            }"
            data-cy="setMapRelation"
            :features="pointData"
            icon
            icon-class="fa-map-marker u-mb-0_25 font-size-h2"
            name="Point"
            :options="{ multiplePoints: true }"
            render-control
            type="Point"
            @layer-features:changed="data => updateDrawings('Point', data)"
          />
          <dp-ol-map-draw-feature
            ref="drawLine"
            v-tooltip="{
              content: Translator.trans('statement.map.draw.mark_line'),
              classes: 'z-ultimate'
            }"
            data-cy="setMapLine"
            :features="lineData"
            icon
            icon-class="fa-minus u-mb-0_25 font-size-h2"
            name="Line"
            render-control
            type="LineString"
            @layer-features:changed="data => updateDrawings('LineString', data)"
          />
          <dp-ol-map-draw-feature
            ref="drawPolygon"
            v-tooltip="{
              content: Translator.trans('statement.map.draw.mark_polygon'),
              classes: 'z-ultimate'
            }"
            data-cy="setMapTerritory"
            :features="polygonData"
            icon
            icon-class="fa-square-o u-mb-0_25 font-size-h2"
            name="Polygon"
            render-control
            type="Polygon"
            @layer-features:changed="data => updateDrawings('Polygon', data)"
          />
          <dp-ol-map-edit-feature
            class="border--left u-ml-0_25"
            :target="['Polygon', 'Line', 'Point']"
          >
            <template v-slot:editButtonDesc>
              <i
                class="fa fa-pencil-square-o u-mb-0_25 font-size-h2"
                aria-hidden="true"
              />
            </template>
            <template v-slot:removeButtonDesc>
              <i
                class="fa fa-eraser u-mb-0_25 font-size-h2"
                aria-hidden="true"
              />
            </template>
            <template v-slot:removeAllButtonDesc>
              <i
                class="fa fa-trash u-mb-0_25 font-size-h2"
                aria-hidden="true"
              />
            </template>
          </dp-ol-map-edit-feature>
        </template>
      </dp-ol-map>
      <dp-button-row
        class="u-mt"
        :disabled="{ primary: !hasChanges }"
        primary
        secondary
        @primary-action="save"
        @secondary-action="closeSlidebar"
      />
    </div>
  </div>
</template>

<script>
import { dpApi, DpButtonRow } from '@demos-europe/demosplan-ui'
import { mapActions, mapMutations, mapState } from 'vuex'
import DpOlMap from '@DpJs/components/map/map/DpOlMap.vue'
import DpOlMapDrawFeature from '@DpJs/components/map/map/DpOlMapDrawFeature.vue'
import DpOlMapEditFeature from '@DpJs/components/map/map/DpOlMapEditFeature.vue'
import { extend } from 'ol/extent'

export default {
  name: 'SegmentLocationMap',

  components: {
    DpButtonRow,
    DpOlMap,
    DpOlMapDrawFeature,
    DpOlMapEditFeature,
  },

  props: {
    mapData: {
      type: Object,
      required: false,
      default: () => ({}),
    },

    procedureId: {
      type: String,
      required: true,
    },

    segmentId: {
      type: String,
      required: true,
    },

    statementId: {
      type: String,
      required: true,
    },
  },

  data () {
    return {
      currentPolygons: [],
      hasChanges: true,
      initPolygons: [],
      isMapReady: false,
    }
  },

  computed: {
    ...mapState('StatementSegment', {
      segments: 'items',
    }),

    ...mapState('SegmentSlidebar', [
      'slidebar',
    ]),

    pointData () {
      return {
        type: 'FeatureCollection',
        features: this.initPolygons.filter(f => f.geometry.type === 'Point') || [],
      }
    },

    lineData () {
      return {
        type: 'FeatureCollection',
        features: this.initPolygons.filter(f => f.geometry.type === 'LineString') || [],
      }
    },

    polygonData () {
      return {
        type: 'FeatureCollection',
        features: this.initPolygons.filter(f => f.geometry.type === 'Polygon') || [],
      }
    },

    heading () {
      return `${Translator.trans('segment')} ${this.segment?.attributes.externId} - ${Translator.trans('public.participation.relation')}`
    },

    featuresObject () {
      return {
        type: 'FeatureCollection',
        features: this.currentPolygons,
      }
    },

    segment () {
      return this.segments[this.segmentId] || null
    },
  },

  watch: {
    'slidebar.showTab': {
      handler (newTab, oldTab) {
        // Initialize map when it becomes visible
        if (newTab === 'map' && oldTab !== 'map') {
          this.$nextTick(() => {
            this.initMap()
          })
        }
      },
      immediate: true,
    },

    'slidebar.segmentId': {
      handler (newId, oldId) {
        // Reinitialize map when segment changes while map is visible
        if (this.slidebar.showTab === 'map' && newId !== oldId && newId !== '') {
          this.$nextTick(() => {
            this.initMap()
          })
        }
      },
    },
  },

  methods: {
    ...mapMutations('StatementSegment', ['setItem']),

    ...mapMutations('SegmentSlidebar', {
      setSlidebarContent: 'setContent',
    }),

    ...mapActions('StatementSegment', {
      saveSegmentAction: 'save',
    }),

    clearTools () {
      this.$refs.drawPoint.clearAll()
      this.$refs.drawLine.clearAll()
      this.$refs.drawPolygon.clearAll()
    },

    closeSlidebar () {
      this.setSlidebarContent({ prop: 'slidebar', val: { externId: '', isOpen: false, segmentId: '', showTab: '' } })
    },

    handleMapReady () {
      this.isMapReady = true

      if (this.slidebar.showTab === 'map') {
        this.initMap()
      }
    },

    initMap () {
      // The map loads its options first, handleMapReady() calls this again
      if (!this.isMapReady) {
        return
      }

      this.setInitDrawings()
      if (this.featuresObject.features.length > 0) {
        this.$nextTick(() => {
          this.setCenterAndExtent()
        })
      } else if (this.mapData.boundingBox.length > 0) {
        this.$nextTick(() => {
          this.setInitExtent()
        })
      }
    },

    resetCurrentMap () {
      if (!this.isMapReady) {
        return
      }

      this.clearTools()

      this.$nextTick(() => {
        this.$refs.map.updateMapInstance()
      })
    },

    save () {
      const attributes = {
        polygon: JSON.stringify(this.featuresObject),
      }
      const payload = {
        type: 'StatementSegment',
        id: this.segmentId,
        attributes,
      }

      /**
       * Vuex-json-api may include relationships in the PATCH request,
       * and it does not support excluding them from the payload.
       * To avoid unintentionally sending relationship data, use a dpApi method with a manually constructed payload
       * and update the store after a successful response.
       */
      return dpApi.patch(Routing.generate('api_resource_update', {
        resourceType: 'StatementSegment',
        resourceId: this.segmentId,
      }), {}, { data: payload })
        .then(() => {
          this.updateStore(attributes.polygon)
          dplan.notify.confirm(Translator.trans('confirm.saved'))
        })
        .catch(() => {
          dplan.notify.error(Translator.trans('error.changes.not.saved'))
        })
    },

    setInitExtent () {
      this.$refs.map.map.updateSize()
      this.$nextTick(() => {
        this.$refs.map.map.getView().fit(JSON.parse(`[${this.mapData.boundingBox}]`), { size: this.$refs.map.map.getSize() })
      })
    },

    /*
     * Center the map around all drawings and zoom to the combined extent.
     */
    setCenterAndExtent () {
      const extentPolygon = this.$refs.drawPolygon.getExtent()
      const extentPoint = this.$refs.drawPoint.getExtent()
      const extentLine = this.$refs.drawLine.getExtent()

      let completeExtend = extend(extentPolygon, extentPoint)

      completeExtend = extend(completeExtend, extentLine)

      this.$refs.map.map.updateSize()
      this.$nextTick(() => {
        this.$refs.map.map.getView().fit(completeExtend, { size: this.$refs.map.map.getSize() })
      })
    },

    setInitDrawings () {
      if (this.segmentId === '') {
        return
      }

      this.initPolygons = JSON.parse(this.segments[this.segmentId].attributes.polygon || '{ "features": [] }').features
      this.currentPolygons = JSON.parse(JSON.stringify(this.initPolygons))

      this.$nextTick(() => {
        this.$refs.drawPolygon.init()
        this.$refs.drawPoint.init()
        this.$refs.drawLine.init()
      })
    },

    updateDrawings (type, data) {
      this.currentPolygons = this.currentPolygons.filter(f => f.geometry.type !== type)
      this.currentPolygons = [...this.currentPolygons, ...JSON.parse(data).features]
    },

    updateStore (polygon) {
      const storePayload = {
        ...this.segment,
        attributes: {
          ...this.segment.attributes,
          polygon,
        },
        id: this.segment.id,
      }

      this.setItem(storePayload)
    },
  },
}
</script>
