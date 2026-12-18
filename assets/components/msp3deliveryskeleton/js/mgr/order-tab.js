import { defineComponent, h, ref } from 'vue'

function getCfg() {
  return window.msp3DeliverySkeletonConfig || {}
}

function t(key, fallback) {
  const value = (getCfg().lexicon || {})[key]
  return typeof value === 'string' && value.trim() !== '' ? value : fallback
}

function authToken() {
  if (window.ms3 && window.ms3.config && window.ms3.config.token) {
    return window.ms3.config.token
  }
  if (window.MODx && window.MODx.siteId) {
    return window.MODx.siteId
  }
  return ''
}

function request(suffix, method) {
  const cfg = getCfg()
  const route = (cfg.routePrefix || '') + suffix
  const params = new URLSearchParams()
  params.set('action', 'MiniShop3\\Processors\\Api\\Router')
  params.set('route', route)
  const token = authToken()
  if (token) {
    params.set('HTTP_MODAUTH', token)
  }
  const connector = cfg.connectorUrl || ''
  const url = connector + (connector.indexOf('?') === -1 ? '?' : '&') + params.toString()
  return fetch(url, {
    method,
    credentials: 'same-origin',
    headers: { Accept: 'application/json' },
  }).then(function (res) {
    return res.json()
  })
}

function unwrap(json) {
  if (!json || typeof json !== 'object') {
    return json
  }
  // MODX processor envelope: { success, message, total, errors, object }
  if (json.object !== undefined) {
    return json.object
  }
  if (json.data !== undefined) {
    return json.data
  }
  return json
}

// The Vue build from the VueTools import map is runtime-only: no template compiler.
// Keep this component as a render function, never a `template` string.
const SkeletonShipmentTab = defineComponent({
  name: 'SkeletonShipmentTab',
  props: {
    orderId: { type: [Number, String], default: 0 },
    order: { type: Object, default: null },
    isCreateMode: { type: Boolean, default: false },
  },
  setup() {
    const loading = ref(false)
    const error = ref('')
    const shipment = ref(null)

    function apply(json) {
      if (!json || json.success === false) {
        error.value = (json && json.message) || t('err_generic', 'Request failed')
        return
      }
      const payload = unwrap(json)
      shipment.value = payload && typeof payload === 'object' && Object.keys(payload).length ? payload : null
    }

    function send(suffix, method) {
      loading.value = true
      error.value = ''
      return request(suffix, method)
        .then(apply)
        .catch(function () {
          error.value = t('err_generic', 'Request failed')
        })
        .finally(function () {
          loading.value = false
        })
    }

    function run(suffix) {
      return send(suffix, 'POST')
    }

    function row(labelKey, fallback, value) {
      return h('div', { class: 'msp3-skeleton-tab__row' }, [
        h('dt', { class: 'msp3-skeleton-tab__label' }, t(labelKey, fallback)),
        h('dd', { class: 'msp3-skeleton-tab__value' }, value),
      ])
    }

    function renderList(current) {
      return h('dl', { class: 'msp3-skeleton-tab__list' }, [
        row('provider', 'Provider', 'Delivery Skeleton'),
        row('external_id', 'External ID', current.external_id || '—'),
        row('tracking', 'Tracking', current.tracking_number || '—'),
        row('status', 'Status', current.status || '—'),
        row(
          'label',
          'Label',
          current.label_url
            ? h(
                'a',
                {
                  class: 'msp3-skeleton-tab__link',
                  href: current.label_url,
                  target: '_blank',
                  rel: 'noopener',
                },
                current.label_url
              )
            : '—'
        ),
      ])
    }

    function renderActions() {
      const disabled = loading.value
      return h('div', { class: 'msp3-skeleton-tab__actions' }, [
        h(
          'button',
          {
            type: 'button',
            class: 'msp3-skeleton-tab__btn msp3-skeleton-tab__btn--primary',
            disabled,
            onClick: function () {
              run('/create')
            },
          },
          t('create', 'Create')
        ),
        h(
          'button',
          {
            type: 'button',
            class: 'msp3-skeleton-tab__btn',
            disabled: disabled || !shipment.value,
            onClick: function () {
              run('/sync')
            },
          },
          t('sync', 'Sync')
        ),
        h(
          'button',
          {
            type: 'button',
            class: 'msp3-skeleton-tab__btn msp3-skeleton-tab__btn--danger',
            disabled: disabled || !shipment.value,
            onClick: function () {
              run('/cancel')
            },
          },
          t('cancel', 'Cancel')
        ),
      ])
    }

    if (getCfg().routePrefix) {
      send('', 'GET')
    }

    return function render() {
      const children = []
      if (loading.value) {
        children.push(h('p', { class: 'msp3-skeleton-tab__status' }, t('loading', 'Loading…')))
      } else if (error.value) {
        children.push(h('p', { class: 'msp3-skeleton-tab__error' }, error.value))
      } else if (!shipment.value) {
        children.push(h('p', { class: 'msp3-skeleton-tab__empty' }, t('empty', 'No shipment yet.')))
      } else {
        children.push(renderList(shipment.value))
      }
      children.push(renderActions())

      return h('section', { class: 'msp3-skeleton-tab' }, children)
    }
  },
})

const tabConfig = {
  key: 'msp3deliveryskeleton',
  title: t('tab_title', 'Carrier shipment'),
  type: 'vue',
  component: SkeletonShipmentTab,
  position: 10,
  hideOnCreate: true,
}

// The MiniShop3 order bundle can load after this module. It reads pendingTabs
// when it replaces window.MS3OrderTabsRegistry, so pre-registration must use
// that shim instead of a private global.
if (!window.MS3OrderTabsRegistry) {
  window.MS3OrderTabsRegistry = {
    pendingTabs: [],
    register: function (tab) {
      this.pendingTabs.push(tab)
      return true
    },
  }
}
if (!window.__msp3DeliverySkeletonTabRegistered) {
  window.__msp3DeliverySkeletonTabRegistered = true
  window.MS3OrderTabsRegistry.register(tabConfig)
}

export default SkeletonShipmentTab
