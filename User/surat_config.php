<?php
function getSuratConfig() {
    return [
        // ===============================================
        // ==== KONFIGURASI SURAT KETERANGAN (YANG SUDAH ADA) ====
        // ===============================================

        'SKU' => [
            'nama_lengkap' => 'Surat Keterangan Usaha (SKU)',
            'deskripsi' => 'Lengkapi data diri dan detail usaha Anda untuk keperluan verifikasi.',
            'fields' => [
                'nama_usaha' => ['label' => 'Nama Usaha', 'tipe' => 'text', 'placeholder' => 'Contoh: Warung Berkah Ibu Siti', 'required' => true],
                'jenis_usaha' => ['label' => 'Jenis / Bidang Usaha', 'tipe' => 'text', 'placeholder' => 'Contoh: Toko Kelontong, Jasa Jahit', 'required' => true],
                'alamat_usaha' => ['label' => 'Alamat Lengkap Usaha', 'tipe' => 'textarea', 'placeholder' => 'Masukkan alamat lengkap tempat usaha Anda', 'required' => true],
                'tahun_berdiri' => ['label' => 'Tahun Mulai Usaha', 'tipe' => 'number', 'placeholder' => 'Contoh: 2018', 'required' => true],
            ],
            'dokumen' => [
                'file_ktp' => ['label' => 'Scan KTP (Wajib)', 'required' => true, 'db_column' => 'file_ktp'],
                'file_kk' => ['label' => 'Scan Kartu Keluarga (KK) (Wajib)', 'required' => true, 'db_column' => 'file_kk'],
                'file_pendukung_lain1' => ['label' => 'Foto Tempat Usaha (Opsional)', 'required' => false, 'db_column' => 'file_pendukung_lain1'],
            ],
            'keperluan_label' => 'Jelaskan Keperluan Pembuatan SKU'
        ],

        'SKD' => [
            'nama_lengkap' => 'Surat Keterangan Domisili',
            'deskripsi' => 'Surat ini digunakan untuk menyatakan alamat tinggal Anda saat ini untuk berbagai keperluan administrasi.',
            'fields' => [], 
            'dokumen' => [
                'file_ktp' => ['label' => 'Scan KTP (Wajib)', 'required' => true, 'db_column' => 'file_ktp'],
                'file_kk' => ['label' => 'Scan Kartu Keluarga (KK) (Wajib)', 'required' => true, 'db_column' => 'file_kk'],
            ],
            'keperluan_label' => 'Jelaskan Keperluan Pembuatan Surat Domisili'
        ],

        'SKBM' => [
            'nama_lengkap' => 'Surat Keterangan Belum Menikah',
            'deskripsi' => 'Surat ini digunakan untuk menyatakan status perkawinan Anda untuk berbagai keperluan administrasi.',
            'fields' => [],
            'dokumen' => [
                'file_ktp' => ['label' => 'Scan KTP (Wajib)', 'required' => true, 'db_column' => 'file_ktp'],
                'file_kk' => ['label' => 'Scan Kartu Keluarga (KK) (Wajib)', 'required' => true, 'db_column' => 'file_kk'],
                'file_pendukung_lain1' => ['label' => 'Scan Akta Kematian Pasangan (jika berstatus Duda/Janda)', 'required' => false, 'db_column' => 'file_pendukung_lain1'],
            ],
            'keperluan_label' => 'Jelaskan Keperluan Pembuatan Surat'
        ],

        'SKTM' => [
            'nama_lengkap' => 'Surat Keterangan Tidak Mampu (SKTM)',
            'deskripsi' => 'Lengkapi data dan unggah dokumen yang diperlukan untuk verifikasi.',
            'fields' => [],
            'dokumen' => [
                'file_ktp' => ['label' => 'Scan KTP (Wajib)', 'required' => true, 'db_column' => 'file_ktp'],
                'file_kk' => ['label' => 'Scan Kartu Keluarga (KK) (Wajib)', 'required' => true, 'db_column' => 'file_kk'],
                'file_pendukung_lain1' => ['label' => 'Foto Kondisi Rumah (Opsional)', 'required' => false, 'db_column' => 'file_pendukung_lain1'],
            ],
            'keperluan_label' => 'Jelaskan Keperluan Pengajuan SKTM'
        ],

        // ==================================================
        // ==== KONFIGURASI BARU UNTUK SURAT PENGANTAR ====
        // ==================================================

        'SP_NPWP' => [
            'nama_lengkap' => 'Surat Pengantar NPWP',
            'deskripsi' => 'Lengkapi data dan unggah dokumen yang diperlukan untuk pengantar pembuatan NPWP.',
            'fields' => [], // Tidak ada field tambahan khusus
            'dokumen' => [
                'file_ktp' => ['label' => 'Scan KTP (Wajib)', 'required' => true, 'db_column' => 'file_ktp'],
                'file_kk'  => ['label' => 'Scan Kartu Keluarga (KK) (Wajib)', 'required' => true, 'db_column' => 'file_kk'],
            ],
            'keperluan_label' => 'Isi jika ada keterangan tambahan untuk petugas (opsional)',
        ],

        'SP_SIM' => [
            'nama_lengkap' => 'Surat Pengantar SIM',
            'deskripsi' => 'Surat ini berfungsi sebagai keterangan domisili untuk pengurusan SIM jika alamat tinggal berbeda dengan KTP.',
            'fields' => [],
            'dokumen' => [
                'file_ktp' => ['label' => 'Scan KTP (Wajib)', 'required' => true, 'db_column' => 'file_ktp'],
                'file_kk'  => ['label' => 'Scan Kartu Keluarga (KK) (Wajib)', 'required' => true, 'db_column' => 'file_kk'],
            ],
            'keperluan_label' => 'Tujuan Pengajuan (Contoh: Pembuatan SIM C baru, Perpanjangan SIM A)',
        ],

        'SP_KTP' => [
            'nama_lengkap' => 'Surat Pengantar KTP',
            'deskripsi' => 'Lengkapi data dan unggah dokumen yang diperlukan untuk pembuatan atau perpanjangan KTP.',
            'fields' => [],
            'dokumen' => [
                'file_kk'        => ['label' => 'Scan Kartu Keluarga (KK) (Wajib)', 'required' => true, 'db_column' => 'file_kk'],
                'file_pendukung' => ['label' => 'Dokumen Lain (Akta/Ijazah/Surat Hilang)', 'required' => false, 'db_column' => 'file_pendukung_lain1'],
            ],
            'keperluan_label' => 'Tujuan Pengajuan (Contoh: Buat baru, Perpanjang, Hilang)',
        ],
        
        'SP_KK' => [
            'nama_lengkap' => 'Surat Pengantar KK',
            'deskripsi' => 'Lengkapi data dan unggah dokumen yang diperlukan untuk pembuatan atau pembaruan Kartu Keluarga.',
            'fields' => [],
            'dokumen' => [
                'file_buku_nikah' => ['label' => 'Scan Buku Nikah / Akta Perkawinan (Wajib)', 'required' => true, 'db_column' => 'file_ktp'], // Disimpan di kolom file_ktp
                'file_pendukung'  => ['label' => 'Dokumen Lain (KK Lama/Surat Lahir/Pindah)', 'required' => false, 'db_column' => 'file_pendukung_lain1'],
            ],
            'keperluan_label' => 'Tujuan Pengajuan (Contoh: Membuat KK baru, Penambahan anggota)',
        ],
    ];
}
?>