# Vendored front-end libraries

These are pinned, pre-built UMD/browser files committed so the Navix customer
dashboard works **fully offline**. There is no `package.json`, no `node_modules`,
no npm and no build step. Load them with plain relative `<link>` / `<script src>`
tags only.

Do not regenerate or update these files from a build. If a version bump is
needed, download the pinned files again and update this README (version, source
URL and SHA-256) in the same change.

## Leaflet 1.9.4

Source: https://unpkg.com/leaflet@1.9.4/dist/

| File | Source URL | SHA-256 |
| --- | --- | --- |
| `leaflet/leaflet.css` | https://unpkg.com/leaflet@1.9.4/dist/leaflet.css | `a7837102824184820dfa198d1ebcd109ff6d0ff9a2672a074b9a1b4d147d04c6` |
| `leaflet/leaflet.js` | https://unpkg.com/leaflet@1.9.4/dist/leaflet.js | `db49d009c841f5ca34a888c96511ae936fd9f5533e90d8b2c4d57596f4e5641a` |
| `leaflet/images/marker-icon.png` | https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png | `574c3a5cca85f4114085b6841596d62f00d7c892c7b03f28cbfa301deb1dc437` |
| `leaflet/images/marker-icon-2x.png` | https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png | `00179c4c1ee830d3a108412ae0d294f55776cfeb085c60129a39aa6fc4ae2528` |
| `leaflet/images/marker-shadow.png` | https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png | `264f5c640339f042dd729062cfc04c17f8ea0f29882b538e3848ed8f10edb4da` |
| `leaflet/images/layers.png` | https://unpkg.com/leaflet@1.9.4/dist/images/layers.png | `1dbbe9d028e292f36fcba8f8b3a28d5e8932754fc2215b9ac69e4cdecf5107c6` |
| `leaflet/images/layers-2x.png` | https://unpkg.com/leaflet@1.9.4/dist/images/layers-2x.png | `066daca850d8ffbef007af00b06eac0015728dee279c51f3cb6c716df7c42edf` |

The Leaflet CSS references the marker images with relative `images/...` URLs,
so keep the `leaflet/images/` folder next to `leaflet.css`.

Map tiles still come from OpenStreetMap over the network and require the
standard attribution. The dashboard itself, its markers, popups and polyline
work without any network connection. No geocoding, road-distance or routing
service is used.

## Chart.js 4.4.7 (UMD)

Source: https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js

| File | Source URL | SHA-256 |
| --- | --- | --- |
| `chartjs/chart.umd.min.js` | https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js | `206b6e8bb00fc7bba2c7ee80ca41db3e9e05ba7be0aa35abeba9cfd5357f5d0e` |

The UMD build exposes the global `Chart` constructor. No ESM `import`, no
bundler and no runtime CDN request is involved.
