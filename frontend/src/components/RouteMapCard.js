import React, { useMemo } from 'react';
import { Linking, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { WebView } from 'react-native-webview';
import { Ionicons } from '@expo/vector-icons';
import { useTheme } from '../theme';

/**
 * Bản đồ chỉ đường theo tuyến đường phố thực tế (Google Maps Tiles + OSRM Routing)
 * Hiển thị lộ trình rẽ theo đường gần nhất từ Quán / Shipper -> Khách hàng ngay trong app
 */
export default function RouteMapCard({
  storeName = 'MilkyWay Café',
  storeLat = 10.7745,
  storeLng = 106.7032,
  shipperLat = null,
  shipperLng = null,
  customerAddress = 'Địa chỉ khách hàng',
  customerLat = 10.7825,
  customerLng = 106.6958,
  height = 195,
}) {
  const { colors } = useTheme();

  const html = useMemo(() => {
    const sLat = Number(storeLat) || 10.7745;
    const sLng = Number(storeLng) || 106.7032;
    const shLat = shipperLat ? Number(shipperLat) : null;
    const shLng = shipperLng ? Number(shipperLng) : null;
    const cLat = Number(customerLat) || 10.7825;
    const cLng = Number(customerLng) || 106.6958;
    const startLat = shLat || sLat;
    const startLng = shLng || sLng;
    const safeStore = String(storeName).replace(/['"<>]/g, '');
    const safeCustomer = String(customerAddress).replace(/['"<>]/g, '');

    return `<!DOCTYPE html>
<html>
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
  <style>
    html, body, #map { margin: 0; padding: 0; width: 100%; height: 100%; background: #FAF3EB; font-family: -apple-system, sans-serif; }
    #eta-pill {
      position: absolute;
      bottom: 8px;
      left: 8px;
      z-index: 999;
      background: rgba(22, 58, 36, 0.92);
      color: #FFFFFF;
      font-size: 11px;
      font-weight: 700;
      padding: 5px 10px;
      border-radius: 12px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }
  </style>
</head>
<body>
  <div id="map"></div>
  <div id="eta-pill">Đang tính tuyến đường gần nhất...</div>
  <script>
    (function() {
      if (typeof L === 'undefined') {
        document.getElementById('eta-pill').innerText = 'Không tải được thư viện bản đồ';
        return;
      }
      var storePt = [${sLat}, ${sLng}];
      var custPt = [${cLat}, ${cLng}];
      var startPt = [${startLat}, ${startLng}];

      var map = L.map('map', { zoomControl: false, attributionControl: false }).setView(startPt, 14);

      // Dùng Google Maps Street Tiles để hiển thị bản đồ đường phố rõ nét, không bị chặn WebView
      var gTiles = L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
        maxZoom: 20,
        subdomains: ['mt0', 'mt1', 'mt2', 'mt3']
      }).addTo(map);

      gTiles.on('tileerror', function() {
        if (!window._fallbackTiles) {
          window._fallbackTiles = true;
          L.tileLayer('https://basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
        }
      });

      L.circleMarker(storePt, { radius: 8, color: '#FFFFFF', weight: 2, fillColor: '#163A24', fillOpacity: 1 })
        .addTo(map).bindPopup('${safeStore}');
      ${shLat && shLng ? `L.circleMarker([${shLat}, ${shLng}], { radius: 9, color: '#FFFFFF', weight: 2.5, fillColor: '#10B981', fillOpacity: 1 }).addTo(map).bindPopup('Vị trí Shipper');` : ''}
      L.circleMarker(custPt, { radius: 8, color: '#FFFFFF', weight: 2, fillColor: '#D97706', fillOpacity: 1 })
        .addTo(map).bindPopup('${safeCustomer}');

      var bounds = L.latLngBounds([startPt, custPt]);
      map.fitBounds(bounds, { padding: [28, 28] });

      var osrmUrl = 'https://router.project-osrm.org/route/v1/driving/' + ${startLng} + ',' + ${startLat} + ';' + ${cLng} + ',' + ${cLat} + '?overview=full&alternatives=true&geometries=geojson';

      fetch(osrmUrl)
        .then(function(res) { return res.json(); })
        .then(function(data) {
          if (data && data.routes && data.routes.length > 0) {
            var shortest = data.routes.slice().sort(function(a, b) { return a.distance - b.distance; })[0];
            var coords = shortest.geometry.coordinates.map(function(c) { return [c[1], c[0]]; });
            L.polyline(coords, { color: '#1E40AF', weight: 7, opacity: 0.85, lineJoin: 'round' }).addTo(map);
            var inner = L.polyline(coords, { color: '#3B82F6', weight: 4, opacity: 1, lineJoin: 'round' }).addTo(map);
            map.fitBounds(inner.getBounds(), { padding: [26, 26] });
            var km = (shortest.distance / 1000).toFixed(1);
            var mins = Math.max(3, Math.round(shortest.duration / 60));
            document.getElementById('eta-pill').innerText = 'Đường gần nhất: ' + km + ' km · ~' + mins + ' phút';
          } else {
            throw new Error('No route');
          }
        })
        .catch(function() {
          var fallback = L.polyline([startPt, custPt], { color: '#3B82F6', weight: 4, dashArray: '6 6' }).addTo(map);
          map.fitBounds(fallback.getBounds(), { padding: [26, 26] });
          document.getElementById('eta-pill').innerText = 'Tuyến đường dự kiến';
        });
    })();
  </script>
</body>
</html>`;
  }, [storeName, storeLat, storeLng, shipperLat, shipperLng, customerAddress, customerLat, customerLng]);

  const openExternalMaps = () => {
    const origin = shipperLat && shipperLng ? `&origin=${shipperLat},${shipperLng}` : '';
    const dest = encodeURIComponent(customerAddress || `${customerLat},${customerLng}`);
    Linking.openURL(`https://www.google.com/maps/dir/?api=1${origin}&destination=${dest}&travelmode=driving`);
  };

  return (
    <View style={[styles.wrap, { backgroundColor: colors.surface, borderColor: colors.border }]}>
      <View style={styles.header}>
        <View style={styles.headerLeft}>
          <Ionicons name="navigate-circle" size={18} color={colors.primary} />
          <Text style={[styles.title, { color: colors.text }]}>Chỉ đường theo tuyến phố</Text>
        </View>
        <TouchableOpacity onPress={openExternalMaps} style={[styles.extBtn, { backgroundColor: colors.primaryLight }]}>
          <Text style={[styles.extText, { color: colors.primary }]}>Google Maps →</Text>
        </TouchableOpacity>
      </View>
      <View style={[styles.mapBox, { height }]}>
        <WebView
          originWhitelist={['*']}
          source={{ html, baseUrl: 'https://localhost' }}
          style={styles.webview}
          javaScriptEnabled
          domStorageEnabled
          mixedContentMode="always"
          scrollEnabled={false}
        />
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  wrap: {
    borderRadius: 22,
    borderWidth: 1,
    padding: 12,
    marginTop: 10,
  },
  header: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 8,
  },
  headerLeft: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  title: { fontSize: 13, fontWeight: '800' },
  extBtn: { paddingHorizontal: 12, paddingVertical: 5, borderRadius: 999 },
  extText: { fontSize: 11, fontWeight: '700' },
  mapBox: { borderRadius: 16, overflow: 'hidden', backgroundColor: '#FAF3EB' },
  webview: { flex: 1, backgroundColor: 'transparent' },
});
