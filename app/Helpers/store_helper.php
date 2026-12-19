<?php

use App\Models\StoreSettingModel;

if (! function_exists('get_store_settings')) {
    /**
     * Mengambil profil toko global dan URL logo jika tersedia.
     *
     * @return array<string, mixed>
     */
    function get_store_settings(): array
    {
        $model    = new StoreSettingModel();
        $settings = $model->getSettings();

        $logoPath = trim((string) ($settings['store_logo'] ?? ''));
        $logoUrl  = '';
        if ($logoPath !== '' && is_file(FCPATH . ltrim($logoPath, '/'))) {
            $logoUrl = base_url(ltrim($logoPath, '/'));
        }
        $settings['store_logo_url'] = $logoUrl;

        return $settings;
    }
}

if (! function_exists('get_store_contact_line')) {
    /**
     * Format ringkas alamat, telepon, dan email toko untuk header laporan/cetak.
     */
    function get_store_contact_line(?array $settings = null): string
    {
        $s     = $settings ?? get_store_settings();
        $parts = [];
        foreach (['store_address', 'store_phone', 'store_email'] as $key) {
            $val = trim((string) ($s[$key] ?? ''));
            if ($val !== '') {
                $parts[] = $val;
            }
        }
        return implode(' • ', $parts);
    }
}

if (! function_exists('get_subscription_status')) {
    /**
     * Hitung status masa berlaku subscribe toko (untuk pengingat Owner & Superadmin).
     *
     * @return array{
     *   status: 'active'|'expiring_soon'|'expired'|'unset',
     *   days_left: int|null,
     *   expires_at: string|null,
     *   badge_class: string,
     *   alert_class: string,
     *   label: string,
     *   message: string
     * }
     */
    function get_subscription_status(?array $settings = null): array
    {
        $s         = $settings ?? get_store_settings();
        $expiresAt = trim((string) ($s['subscribe_expires_at'] ?? ''));

        if ($expiresAt === '' || ! strtotime($expiresAt)) {
            return [
                'status'      => 'unset',
                'days_left'   => null,
                'expires_at'  => null,
                'badge_class' => 'bg-secondary-subtle text-secondary',
                'alert_class' => 'alert-secondary',
                'label'       => 'Belum Diatur',
                'message'     => 'Masa aktif subscribe belum diatur.',
            ];
        }

        $todayTs  = strtotime(date('Y-m-d'));
        $expireTs = strtotime(date('Y-m-d', strtotime($expiresAt)));
        $daysLeft = (int) round(($expireTs - $todayTs) / 86400);
        $expFmt   = date('d M Y', $expireTs);

        if ($daysLeft < 0) {
            $overdue = abs($daysLeft);
            return [
                'status'      => 'expired',
                'days_left'   => $daysLeft,
                'expires_at'  => $expiresAt,
                'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
                'alert_class' => 'alert-danger',
                'label'       => 'Kadaluarsa',
                'message'     => "Masa subscribe telah berakhir {$overdue} hari lalu ({$expFmt}). Segera lakukan perpanjangan.",
            ];
        }

        if ($daysLeft <= 30) {
            $whenText = $daysLeft === 0 ? 'hari ini' : "{$daysLeft} hari lagi";
            return [
                'status'      => 'expiring_soon',
                'days_left'   => $daysLeft,
                'expires_at'  => $expiresAt,
                'badge_class' => 'bg-warning-subtle text-warning-emphasis border border-warning',
                'alert_class' => 'alert-warning',
                'label'       => 'Segera Berakhir',
                'message'     => "Masa subscribe berakhir {$whenText} ({$expFmt}).",
            ];
        }

        return [
            'status'      => 'active',
            'days_left'   => $daysLeft,
            'expires_at'  => $expiresAt,
            'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
            'alert_class' => 'alert-success',
            'label'       => 'Aktif',
            'message'     => "Aktif hingga {$expFmt} ({$daysLeft} hari tersisa).",
        ];
    }
}

if (! function_exists('get_store_favicon_url')) {
    /**
     * Mengambil URL favicon dari logo toko Setting Toko (atau ikon SVG bawaan jika logo belum diunggah).
     */
    function get_store_favicon_url(?array $settings = null): string
    {
        $s   = $settings ?? get_store_settings();
        $url = trim((string) ($s['store_logo_url'] ?? ''));
        if ($url !== '') {
            return $url;
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#3674b5"/><stop offset="1" stop-color="#1d4ed8"/></linearGradient></defs><rect width="64" height="64" rx="16" fill="url(#g)"/><path fill="#fff" d="M20 14h24a2 2 0 0 1 2 2v34l-5-3-4 3-5-3-5 3-4-3-5 3V16a2 2 0 0 1 2-2Zm5 10v3h14v-3H25Zm0 7v3h14v-3H25Zm0 7v3h9v-3h-9Z"/></svg>';
        return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
    }
}

if (! function_exists('render_store_favicon_links')) {
    /**
     * Menghasilkan tag HTML favicon agar logo tab browser sama dengan logo toko Setting Toko.
     */
    function render_store_favicon_links(?array $settings = null): string
    {
        $url     = get_store_favicon_url($settings);
        $safeUrl = esc($url);
        return '<link rel="icon" href="' . $safeUrl . '">' . "\n"
            . '    <link rel="shortcut icon" href="' . $safeUrl . '">' . "\n"
            . '    <link rel="apple-touch-icon" href="' . $safeUrl . '">';
    }
}

if (! function_exists('render_scrolling_title_script')) {
    /**
     * Script ringan agar title tab website berjalan/bergeser otomatis saat terlalu panjang.
     */
    function render_scrolling_title_script(int $maxStaticLen = 24): string
    {
        $limit = max(12, $maxStaticLen);
        return <<<HTML
<script>
    (function () {
        if (window.__appTitleTickerStarted) return;
        window.__appTitleTickerStarted = true;
        var rawTitle = (document.title || '').replace(/\\s+/g, ' ').trim();
        if (!rawTitle || rawTitle.length <= {$limit}) return;
        var padded = rawTitle + '   •   ';
        var pos = 0;
        window.setInterval(function () {
            pos = (pos + 1) % padded.length;
            document.title = padded.slice(pos) + padded.slice(0, pos);
        }, 320);
    })();
</script>
HTML;
    }
}
