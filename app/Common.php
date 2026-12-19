<?php

/**
 * The goal of this file is to allow developers a location
 * where they can overwrite core procedural functions and
 * replace them with their own. This file is loaded during
 * the bootstrap process and is called during the framework's
 * execution.
 *
 * This can be looked at as a `master helper` file that is
 * loaded early on, and may also contain additional functions
 * that you'd like to use throughout your entire application
 *
 * @see: https://codeigniter.com/user_guide/extending/common.html
 */

if (! function_exists('format_rupiah')) {
    /**
     * Format angka menjadi format mata uang Rupiah Indonesia dengan digit grouping titik (.)
     *
     * Contoh:
     * format_rupiah(150000)       => "Rp 150.000"
     * format_rupiah(150000, false) => "150.000"
     *
     * @param mixed $angka
     * @param bool  $withPrefix
     * @return string
     */
    function format_rupiah($angka, bool $withPrefix = true): string
    {
        if ($angka === null || $angka === '') {
            return $withPrefix ? 'Rp 0' : '0';
        }

        $formatted = number_format((float) $angka, 0, ',', '.');
        return $withPrefix ? 'Rp ' . $formatted : $formatted;
    }
}

if (! function_exists('format_ribuan')) {
    /**
     * Format angka umum / kuantitas (jumlah pertemuan, siswa, dsb.) dengan pemisah ribuan titik (.)
     *
     * Contoh:
     * format_ribuan(1250) => "1.250"
     * format_ribuan(8)    => "8"
     *
     * @param mixed $angka
     * @return string
     */
    function format_ribuan($angka): string
    {
        if ($angka === null || $angka === '') {
            return '0';
        }

        return number_format((float) $angka, 0, ',', '.');
    }
}

if (! function_exists('unformat_ribuan')) {
    /**
     * Mengubah string berformat ribuan (contoh: "150.000" atau "Rp 150.000") menjadi angka murni (float/int)
     * Sangat berguna saat memproses input form berformat mata uang
     *
     * Contoh:
     * unformat_ribuan("150.000")    => 150000.0
     * unformat_ribuan("Rp 1.500.000") => 1500000.0
     *
     * @param mixed $str
     * @return float
     */
    function unformat_ribuan($str): float
    {
        if ($str === null || $str === '') {
            return 0.0;
        }

        // Hapus semua karakter kecuali angka, tanda minus, dan koma (sebagai desimal jika ada)
        $clean = preg_replace('/[^0-9,-]/', '', (string) $str);
        $clean = str_replace(',', '.', $clean);

        return (float) $clean;
    }
}
