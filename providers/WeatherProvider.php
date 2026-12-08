<?php
/**
 * Weather Provider (Provider Layer)
 * Integrates live Open-Meteo Geocoding & Weather Forecast REST APIs (no API key required).
 */
class WeatherProvider {
    /**
     * Fetch live weather for a given city name.
     */
    public function getCityWeather(string $city): array {
        $city = trim($city);
        if ($city === '') {
            $city = 'İstanbul';
        }

        if (!function_exists('curl_init')) {
            return $this->fallback($city, 'cURL uzantısı aktif değil');
        }

        // 1. Geocode city name -> latitude & longitude
        $geoUrl = 'https://geocoding-api.open-meteo.com/v1/search?name=' . urlencode($city) . '&count=1&language=tr&format=json';
        $geoData = $this->httpGetJson($geoUrl);

        $lat = $geoData['results'][0]['latitude'] ?? null;
        $lon = $geoData['results'][0]['longitude'] ?? null;
        $resolvedCity = $geoData['results'][0]['name'] ?? $city;
        $country = $geoData['results'][0]['country'] ?? '';

        if ($lat === null || $lon === null) {
            return $this->fallback($city, 'Şehir koordinatı bulunamadı');
        }

        // 2. Fetch current weather from Open-Meteo Forecast API
        $weatherUrl = sprintf(
            'https://api.open-meteo.com/v1/forecast?latitude=%s&longitude=%s&current=temperature_2m,weather_code,wind_speed_10m&timezone=auto',
            urlencode((string)$lat),
            urlencode((string)$lon)
        );
        $weatherData = $this->httpGetJson($weatherUrl);

        if (!isset($weatherData['current']['temperature_2m'])) {
            return $this->fallback($resolvedCity, 'Hava durumu verisi alınamadı');
        }

        $temp = $weatherData['current']['temperature_2m'];
        $code = (int)($weatherData['current']['weather_code'] ?? 0);
        $wind = $weatherData['current']['wind_speed_10m'] ?? 0;
        [$icon, $desc] = $this->describeWeatherCode($code);

        return [
            'live' => true,
            'provider' => 'Open-Meteo API',
            'city' => $resolvedCity,
            'country' => $country,
            'temperature_c' => $temp,
            'wind_kmh' => $wind,
            'icon' => $icon,
            'description' => $desc,
        ];
    }

    private function httpGetJson(string $url): ?array {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_USERAGENT => 'AlumniSystem/2.0',
        ]);
        $raw = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code >= 200 && $code < 300 && $raw) {
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }

    private function describeWeatherCode(int $code): array {
        return match (true) {
            $code === 0 => ['☀️', 'Açık ve Güneşli'],
            in_array($code, [1, 2, 3], true) => ['⛅', 'Parçalı Bulutlu'],
            in_array($code, [45, 48], true) => ['🌫️', 'Sisli'],
            in_array($code, [51, 53, 55, 61, 63, 65, 80, 81, 82], true) => ['🌧️', 'Yağmurlu'],
            in_array($code, [71, 73, 75, 77, 85, 86], true) => ['❄️', 'Kar Yağışlı'],
            in_array($code, [95, 96, 99], true) => ['⛈️', 'Gök Gürültülü Sağanak'],
            default => ['🌤️', 'Ilıman'],
        };
    }

    private function fallback(string $city, string $reason): array {
        return [
            'live' => false,
            'provider' => 'Open-Meteo (Offline Fallback)',
            'city' => $city,
            'country' => '',
            'temperature_c' => null,
            'wind_kmh' => null,
            'icon' => '📍',
            'description' => $reason,
        ];
    }
}
